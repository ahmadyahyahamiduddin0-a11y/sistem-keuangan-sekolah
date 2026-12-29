<?php

namespace App\Services;

use App\Jobs\SendWhatsappNotification;
use App\Models\Setting;
use App\Models\Siswa;
use App\Models\TagihanSiswa;
use App\Models\WaLog;
use App\Support\FormatHelper;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

class WhatsappService
{
    public static function defaultTemplateKuitansi(): string
    {
        return implode("\n", [
            '*BUKTI PEMBAYARAN — {nama_sekolah}*',
            'Assalamu\'alaikum / Yth. Orang Tua/Wali dari *{nama_siswa}* ({kelas})',
            '',
            'Terima kasih, pembayaran telah kami terima dengan rincian:',
            '• No. Kuitansi: *{kode_kuitansi}*',
            '• Tanggal: {tanggal}',
            '• Metode: {metode}',
            '• Rincian:',
            '{rincian}',
            '• Total Bayar: *{nominal}*',
            '• Sisa Tunggakan: *{sisa_tunggakan}*',
            '',
            'Pesan ini dikirim otomatis oleh sistem keuangan sekolah.',
        ]);
    }

    public static function defaultTemplatePengingat(): string
    {
        return implode("\n", [
            '*PENGINGAT PEMBAYARAN SPP — {nama_sekolah}*',
            'Assalamu\'alaikum / Yth. Orang Tua/Wali dari *{nama_siswa}* ({kelas})',
            '',
            'Menginformasikan terdapat tagihan SPP bulanan yang belum lunas per {tanggal}:',
            '{daftar_tunggakan}',
            '',
            'Total Sisa Tunggakan: *{sisa_tunggakan}*',
            '',
            'Mohon kesediaannya melakukan pembayaran melalui bagian Tata Usaha/Bendahara sekolah. Abaikan pesan ini jika sudah melunasi.',
        ]);
    }

    public static function placeholdersKuitansi(): array
    {
        return [
            '{nama_sekolah}' => 'Nama sekolah dari pengaturan',
            '{nama_siswa}' => 'Nama lengkap siswa',
            '{nis}' => 'Nomor Induk Siswa',
            '{kelas}' => 'Nama kelas siswa',
            '{kode_kuitansi}' => 'Nomor kuitansi (KWT/YYYY/MM/XXXX)',
            '{nominal}' => 'Total nominal dibayar',
            '{tanggal}' => 'Tanggal pembayaran',
            '{metode}' => 'Metode pembayaran (Tunai/Transfer)',
            '{rincian}' => 'Daftar item yang dibayar',
            '{sisa_tunggakan}' => 'Total sisa tunggakan siswa',
        ];
    }

    public static function placeholdersPengingat(): array
    {
        return [
            '{nama_sekolah}' => 'Nama sekolah dari pengaturan',
            '{nama_siswa}' => 'Nama lengkap siswa',
            '{nis}' => 'Nomor Induk Siswa',
            '{kelas}' => 'Nama kelas siswa',
            '{tanggal}' => 'Tanggal pengiriman pengingat',
            '{daftar_tunggakan}' => 'Daftar bulan SPP yang belum lunas',
            '{sisa_tunggakan}' => 'Total nominal sisa tunggakan',
        ];
    }

    public function isEnabled(): bool
    {
        return Setting::getValue('wa_gateway_enabled', '0') === '1';
    }

    public function isNotifKuitansiEnabled(): bool
    {
        return Setting::getValue('wa_notif_kuitansi_enabled', '1') === '1';
    }

    public function isNotifPengingatEnabled(): bool
    {
        return Setting::getValue('wa_notif_pengingat_enabled', '1') === '1';
    }

    public function getProvider(): string
    {
        return strtolower(trim((string) Setting::getValue('wa_gateway_provider', 'fonnte'))) ?: 'fonnte';
    }

    public function getUrl(): string
    {
        return trim((string) Setting::getValue('wa_gateway_url', 'https://api.fonnte.com/send'));
    }

    public function getApiKey(): string
    {
        return trim((string) Setting::getValue('wa_gateway_api_key', ''));
    }

    public function getSender(): string
    {
        return trim((string) Setting::getValue('wa_gateway_sender', ''));
    }

    public function getTemplateKuitansi(): string
    {
        $saved = Setting::getValue('wa_template_kuitansi');

        return ($saved !== null && trim($saved) !== '') ? $saved : self::defaultTemplateKuitansi();
    }

    public function getTemplatePengingat(): string
    {
        $saved = Setting::getValue('wa_template_pengingat');

        return ($saved !== null && trim($saved) !== '') ? $saved : self::defaultTemplatePengingat();
    }

    /**
     * Normalisasi nomor HP Indonesia menjadi format internasional (62xxxxxxxxxx).
     */
    public function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', (string) $phone);

        if ($digits === '' || $digits === null) {
            return '';
        }

        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62' . $digits;
        }

        return $digits;
    }

    /**
     * Replace placeholder {key} dalam template pesan secara aman.
     */
    public function renderTemplate(string $template, array $data): string
    {
        $replacements = [];
        foreach ($data as $key => $value) {
            $token = str_starts_with($key, '{') ? $key : '{' . $key . '}';
            $replacements[$token] = (string) $value;
        }

        return strtr($template, $replacements);
    }

    /**
     * Kirim pesan WhatsApp melalui HTTP REST API sesuai konfigurasi di tabel settings.
     *
     * @return array{success: bool, status: string, http_status: int|null, response: array, response_json: string, error: string|null}
     */
    public function send(string $target, string $message): array
    {
        $normalizedTarget = $this->normalizePhone($target);

        if (! $this->isEnabled()) {
            $payload = ['status' => false, 'reason' => 'WhatsApp Gateway sedang dinonaktifkan (OFF) di pengaturan.'];

            return $this->failureResult($payload, null, $payload['reason']);
        }

        $url = $this->getUrl();
        $apiKey = $this->getApiKey();
        $sender = $this->getSender();
        $provider = $this->getProvider();

        if ($url === '') {
            $payload = ['status' => false, 'reason' => 'URL endpoint WA Gateway belum dikonfigurasi.'];

            return $this->failureResult($payload, null, $payload['reason']);
        }

        if ($apiKey === '') {
            $payload = ['status' => false, 'reason' => 'API Token WA Gateway belum diisi di pengaturan.'];

            return $this->failureResult($payload, null, $payload['reason']);
        }

        if ($normalizedTarget === '' || strlen($normalizedTarget) < 9) {
            $payload = ['status' => false, 'reason' => "Nomor tujuan tidak valid: {$target}"];

            return $this->failureResult($payload, null, $payload['reason']);
        }

        try {
            if ($provider === 'fonnte') {
                $body = [
                    'target' => $normalizedTarget,
                    'message' => $message,
                    'countryCode' => '62',
                ];
                if ($sender !== '') {
                    $body['sender'] = $this->normalizePhone($sender);
                }

                $response = Http::timeout(15)
                    ->withHeaders(['Authorization' => $apiKey])
                    ->asForm()
                    ->post($url, $body);
            } else {
                $body = [
                    'target' => $normalizedTarget,
                    'phone' => $normalizedTarget,
                    'message' => $message,
                ];
                if ($sender !== '') {
                    $body['sender'] = $this->normalizePhone($sender);
                }

                $response = Http::timeout(15)
                    ->withToken($apiKey)
                    ->acceptJson()
                    ->post($url, $body);
            }

            $decoded = $response->json();
            if (! is_array($decoded)) {
                $decoded = [
                    'http_status' => $response->status(),
                    'body' => mb_substr($response->body(), 0, 1000),
                ];
            }

            // Fonnte dapat mengembalikan HTTP 200 dengan {"status": false, "reason": "..."}
            $apiFlag = $decoded['status'] ?? null;
            $isSuccess = $response->successful() && $apiFlag !== false && $apiFlag !== 'false' && $apiFlag !== 0;

            $jsonString = json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';

            if ($isSuccess) {
                return [
                    'success' => true,
                    'status' => 'terkirim',
                    'http_status' => $response->status(),
                    'response' => $decoded,
                    'response_json' => $jsonString,
                    'error' => null,
                ];
            }

            $errorMessage = (string) ($decoded['reason'] ?? $decoded['message'] ?? "HTTP {$response->status()}");

            return [
                'success' => false,
                'status' => 'gagal',
                'http_status' => $response->status(),
                'response' => $decoded,
                'response_json' => $jsonString,
                'error' => $errorMessage,
            ];
        } catch (\Throwable $e) {
            $payload = [
                'status' => false,
                'reason' => $e->getMessage(),
                'exception' => class_basename($e),
            ];

            return $this->failureResult($payload, null, $e->getMessage());
        }
    }

    /**
     * Susun pesan kuitansi dari kode_kuitansi yang tersimpan.
     */
    public function buildKuitansiMessage(string $kodeKuitansi, ?KuitansiService $kuitansiService = null): ?string
    {
        $kuitansiService = $kuitansiService ?? app(KuitansiService::class);
        $kuitansi = $kuitansiService->summarizeKuitansi($kodeKuitansi);

        if ($kuitansi === null || ! $kuitansi['siswa']) {
            return null;
        }

        /** @var Siswa $siswa */
        $siswa = $kuitansi['siswa'];

        $rincianLines = $kuitansi['items']->map(function ($item) {
            $tagihan = $item->tagihanSiswa;
            $pos = $tagihan?->posPembayaran?->nama_pos ?? 'Tagihan';
            $periode = $tagihan?->bulan
                ? FormatHelper::namaBulan($tagihan->bulan) . ' ' . $tagihan->tahun
                : ($tagihan?->tahun ?? '-');

            return "  - {$pos} ({$periode}): " . FormatHelper::rupiah($item->nominal_bayar);
        })->implode("\n");

        $sisaTunggakan = (float) TagihanSiswa::query()
            ->where('siswa_id', $siswa->id)
            ->whereIn('status', ['belum', 'cicil'])
            ->selectRaw('COALESCE(SUM(nominal_tagihan - total_terbayar), 0) as sisa')
            ->value('sisa');

        return $this->renderTemplate($this->getTemplateKuitansi(), [
            'nama_sekolah' => Setting::getValue('nama_sekolah', config('app.name')),
            'nama_siswa' => $siswa->nama_lengkap,
            'nis' => $siswa->nis,
            'kelas' => $siswa->kelas?->nama_kelas ?? '-',
            'kode_kuitansi' => $kuitansi['kode_kuitansi'],
            'nominal' => FormatHelper::rupiah($kuitansi['total_nominal']),
            'tanggal' => $kuitansi['tanggal_bayar']->translatedFormat('d F Y'),
            'metode' => ucfirst($kuitansi['metode']),
            'rincian' => $rincianLines,
            'sisa_tunggakan' => FormatHelper::rupiah($sisaTunggakan),
        ]);
    }

    /**
     * Susun pesan pengingat SPP bulanan untuk seorang siswa beserta daftar tunggakannya.
     *
     * @param  Collection<int, TagihanSiswa>  $tagihanTunggakan
     */
    public function buildPengingatMessage(Siswa $siswa, Collection $tagihanTunggakan): string
    {
        $daftarLines = $tagihanTunggakan->map(function (TagihanSiswa $tagihan) {
            $pos = $tagihan->posPembayaran?->nama_pos ?? 'SPP';
            $periode = $tagihan->bulan
                ? FormatHelper::namaBulan($tagihan->bulan) . ' ' . $tagihan->tahun
                : 'Tahun ' . $tagihan->tahun;
            $sisa = FormatHelper::rupiah($tagihan->sisa_tagihan);

            return "• {$pos} — {$periode}: {$sisa}";
        })->implode("\n");

        $totalSisa = (float) $tagihanTunggakan->sum(fn (TagihanSiswa $t) => $t->sisa_tagihan);

        return $this->renderTemplate($this->getTemplatePengingat(), [
            'nama_sekolah' => Setting::getValue('nama_sekolah', config('app.name')),
            'nama_siswa' => $siswa->nama_lengkap,
            'nis' => $siswa->nis,
            'kelas' => $siswa->kelas?->nama_kelas ?? '-',
            'tanggal' => now()->translatedFormat('d F Y'),
            'daftar_tunggakan' => $daftarLines,
            'sisa_tunggakan' => FormatHelper::rupiah($totalSisa),
        ]);
    }

    /**
     * Simpan log berstatus pending lalu dispatch job SendWhatsappNotification ke queue database.
     */
    public function queueNotification(
        ?int $siswaId,
        string $noTujuan,
        string $jenisPesan,
        string $isiPesan,
        ?int $dikirimOleh = null,
        int $delaySeconds = 0,
        ?WaLog $existingLog = null,
    ): WaLog {
        $normalized = $this->normalizePhone($noTujuan) ?: trim($noTujuan);

        if ($existingLog) {
            $existingLog->update([
                'no_tujuan' => $normalized,
                'status' => 'pending',
                'response_api' => null,
                'dikirim_oleh' => $dikirimOleh ?? $existingLog->dikirim_oleh,
            ]);
            $log = $existingLog->fresh();
        } else {
            $log = WaLog::create([
                'siswa_id' => $siswaId,
                'no_tujuan' => $normalized,
                'jenis_pesan' => $jenisPesan,
                'isi_pesan' => $isiPesan,
                'status' => 'pending',
                'response_api' => null,
                'dikirim_oleh' => $dikirimOleh,
            ]);
        }

        $pendingDispatch = SendWhatsappNotification::dispatch($log->id);
        if ($delaySeconds > 0) {
            $pendingDispatch->delay(now()->addSeconds($delaySeconds));
        }

        return $log;
    }

    /**
     * @return array{success: bool, status: string, http_status: int|null, response: array, response_json: string, error: string|null}
     */
    private function failureResult(array $payload, ?int $httpStatus, string $error): array
    {
        return [
            'success' => false,
            'status' => 'gagal',
            'http_status' => $httpStatus,
            'response' => $payload,
            'response_json' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}',
            'error' => $error,
        ];
    }
}
