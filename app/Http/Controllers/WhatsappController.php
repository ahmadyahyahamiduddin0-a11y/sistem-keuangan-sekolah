<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\WaLog;
use App\Services\WhatsappService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WhatsappController extends Controller
{
    public function settings(WhatsappService $whatsappService): View
    {
        $config = [
            'wa_gateway_enabled' => Setting::getValue('wa_gateway_enabled', '0') === '1',
            'wa_gateway_provider' => Setting::getValue('wa_gateway_provider', 'fonnte'),
            'wa_gateway_url' => Setting::getValue('wa_gateway_url', 'https://api.fonnte.com/send'),
            'wa_gateway_api_key' => Setting::getValue('wa_gateway_api_key', ''),
            'wa_gateway_sender' => Setting::getValue('wa_gateway_sender', ''),
            'wa_notif_kuitansi_enabled' => Setting::getValue('wa_notif_kuitansi_enabled', '1') === '1',
            'wa_notif_pengingat_enabled' => Setting::getValue('wa_notif_pengingat_enabled', '1') === '1',
            'wa_template_kuitansi' => $whatsappService->getTemplateKuitansi(),
            'wa_template_pengingat' => $whatsappService->getTemplatePengingat(),
        ];

        $placeholdersKuitansi = WhatsappService::placeholdersKuitansi();
        $placeholdersPengingat = WhatsappService::placeholdersPengingat();

        $sampleData = [
            'nama_sekolah' => Setting::getValue('nama_sekolah', config('app.name')),
            'nama_siswa' => 'Ahmad Fauzi',
            'nis' => '2026001',
            'kelas' => 'X RPL 1',
            'kode_kuitansi' => 'KWT/' . date('Y/m') . '/0001',
            'nominal' => 'Rp 750.000',
            'tanggal' => now()->translatedFormat('d F Y'),
            'metode' => 'Tunai',
            'rincian' => "  - SPP Bulanan (Juli 2026): Rp 250.000\n  - Uang Gedung (2026): Rp 500.000",
            'daftar_tunggakan' => "• SPP Bulanan — Agustus 2026: Rp 250.000\n• SPP Bulanan — September 2026: Rp 250.000",
            'sisa_tunggakan' => 'Rp 500.000',
        ];

        $logStats = [
            'pending' => WaLog::where('status', 'pending')->count(),
            'terkirim' => WaLog::where('status', 'terkirim')->count(),
            'gagal' => WaLog::where('status', 'gagal')->count(),
        ];

        return view('admin.whatsapp.settings', compact(
            'config',
            'placeholdersKuitansi',
            'placeholdersPengingat',
            'sampleData',
            'logStats',
        ));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'wa_gateway_provider' => ['required', Rule::in(['fonnte', 'generic'])],
            'wa_gateway_url' => ['required', 'url', 'max:255'],
            'wa_gateway_api_key' => ['nullable', 'string', 'max:500'],
            'wa_gateway_sender' => ['nullable', 'string', 'max:30'],
            'wa_template_kuitansi' => ['required', 'string', 'min:10', 'max:2000'],
            'wa_template_pengingat' => ['required', 'string', 'min:10', 'max:2000'],
        ], [
            'wa_gateway_url.required' => 'URL endpoint WA Gateway wajib diisi.',
            'wa_gateway_url.url' => 'URL endpoint WA Gateway tidak valid.',
            'wa_template_kuitansi.required' => 'Template pesan kuitansi wajib diisi.',
            'wa_template_pengingat.required' => 'Template pesan pengingat wajib diisi.',
        ]);

        Setting::setValue('wa_gateway_enabled', $request->boolean('wa_gateway_enabled') ? '1' : '0');
        Setting::setValue('wa_gateway_provider', $validated['wa_gateway_provider']);
        Setting::setValue('wa_gateway_url', trim($validated['wa_gateway_url']));
        Setting::setValue('wa_gateway_sender', trim((string) ($validated['wa_gateway_sender'] ?? '')));
        Setting::setValue('wa_notif_kuitansi_enabled', $request->boolean('wa_notif_kuitansi_enabled') ? '1' : '0');
        Setting::setValue('wa_notif_pengingat_enabled', $request->boolean('wa_notif_pengingat_enabled') ? '1' : '0');
        Setting::setValue('wa_template_kuitansi', trim($validated['wa_template_kuitansi']));
        Setting::setValue('wa_template_pengingat', trim($validated['wa_template_pengingat']));

        // API key hanya ditimpa jika diisi (agar tidak terhapus tak sengaja) atau jika user meminta clear
        $apiKeyStatus = 'unchanged';
        if ($request->filled('wa_gateway_api_key')) {
            Setting::setValue('wa_gateway_api_key', trim((string) $validated['wa_gateway_api_key']));
            $apiKeyStatus = 'updated';
        } elseif ($request->boolean('clear_api_key')) {
            Setting::setValue('wa_gateway_api_key', '');
            $apiKeyStatus = 'cleared';
        }

        activity('pengaturan_wa')
            ->causedBy($request->user())
            ->event('updated')
            ->withProperties([
                'wa_gateway_enabled' => $request->boolean('wa_gateway_enabled'),
                'wa_gateway_provider' => $validated['wa_gateway_provider'],
                'wa_gateway_url' => trim($validated['wa_gateway_url']),
                'wa_gateway_sender' => trim((string) ($validated['wa_gateway_sender'] ?? '')),
                'api_key_action' => $apiKeyStatus,
                'wa_notif_kuitansi_enabled' => $request->boolean('wa_notif_kuitansi_enabled'),
                'wa_notif_pengingat_enabled' => $request->boolean('wa_notif_pengingat_enabled'),
            ])
            ->log('Memperbarui pengaturan WhatsApp Gateway & template pesan.');

        return redirect()
            ->route('whatsapp.settings')
            ->with('success', 'Pengaturan WhatsApp Gateway dan template pesan berhasil disimpan.');
    }

    public function sendTest(Request $request, WhatsappService $whatsappService): RedirectResponse
    {
        $validated = $request->validate([
            'no_tujuan_test' => ['required', 'string', 'min:8', 'max:30'],
            'isi_pesan_test' => ['nullable', 'string', 'max:1000'],
        ], [
            'no_tujuan_test.required' => 'Masukkan nomor WhatsApp tujuan uji coba.',
        ]);

        if (! $whatsappService->isEnabled()) {
            return redirect()
                ->route('whatsapp.settings')
                ->with('warning', 'Aktifkan toggle WhatsApp Gateway (ON) dan simpan pengaturan terlebih dahulu sebelum mengirim uji coba.');
        }

        $namaSekolah = Setting::getValue('nama_sekolah', config('app.name'));
        $pesan = trim((string) ($validated['isi_pesan_test'] ?? ''))
            ?: "Uji coba koneksi WhatsApp Gateway dari *{$namaSekolah}* pada " . now()->format('d/m/Y H:i:s') . '.';

        $log = $whatsappService->queueNotification(
            siswaId: null,
            noTujuan: $validated['no_tujuan_test'],
            jenisPesan: 'lainnya',
            isiPesan: $pesan,
            dikirimOleh: $request->user()->id,
        );

        return redirect()
            ->route('whatsapp.logs')
            ->with('success', "Pesan uji coba (#{$log->id}) telah dimasukkan ke antrean pengiriman WhatsApp.");
    }

    public function logs(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $jenis = $request->query('jenis_pesan');
        $status = $request->query('status');

        $logs = WaLog::with(['siswa.kelas', 'pengirim'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('no_tujuan', 'like', "%{$search}%")
                        ->orWhere('isi_pesan', 'like', "%{$search}%")
                        ->orWhereHas('siswa', fn ($s) => $s
                            ->where('nama_lengkap', 'like', "%{$search}%")
                            ->orWhere('nis', 'like', "%{$search}%"));
                });
            })
            ->when(in_array($jenis, ['kuitansi', 'pengingat', 'rekap_harian', 'lainnya'], true), fn ($q) => $q->where('jenis_pesan', $jenis))
            ->when(in_array($status, ['pending', 'terkirim', 'gagal'], true), fn ($q) => $q->where('status', $status))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $summary = [
            'total' => WaLog::count(),
            'pending' => WaLog::where('status', 'pending')->count(),
            'terkirim' => WaLog::where('status', 'terkirim')->count(),
            'gagal' => WaLog::where('status', 'gagal')->count(),
        ];

        return view('admin.whatsapp.logs', compact('logs', 'search', 'jenis', 'status', 'summary'));
    }

    public function resend(Request $request, WaLog $waLog, WhatsappService $whatsappService): RedirectResponse
    {
        if ($waLog->status !== 'gagal') {
            return redirect()
                ->back()
                ->with('warning', 'Hanya pesan berstatus gagal yang dapat dikirim ulang.');
        }

        $whatsappService->queueNotification(
            siswaId: $waLog->siswa_id,
            noTujuan: $waLog->no_tujuan,
            jenisPesan: $waLog->jenis_pesan,
            isiPesan: $waLog->isi_pesan,
            dikirimOleh: $request->user()->id,
            existingLog: $waLog,
        );

        activity('pengaturan_wa')
            ->causedBy($request->user())
            ->event('resend_wa')
            ->withProperties([
                'wa_log_id' => $waLog->id,
                'no_tujuan' => $waLog->no_tujuan,
                'jenis_pesan' => $waLog->jenis_pesan,
            ])
            ->log("Menjadwalkan kirim ulang log WA #{$waLog->id} ke {$waLog->no_tujuan}.");

        return redirect()
            ->back()
            ->with('success', "Pesan WA (#{$waLog->id}) ke {$waLog->no_tujuan} dijadwalkan untuk dikirim ulang melalui antrean.");
    }
}
