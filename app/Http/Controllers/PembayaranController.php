<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\Setting;
use App\Models\Siswa;
use App\Models\TagihanSiswa;
use App\Services\KuitansiService;
use App\Services\WhatsappService;
use App\Support\FormatHelper;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PembayaranController extends Controller
{
    /**
     * Halaman Kasir Utama: Pencarian cepat siswa berdasarkan NIS atau Nama Lengkap.
     */
    public function index(Request $request): View|RedirectResponse
    {
        if ($request->filled('siswa_id')) {
            $siswa = Siswa::find($request->query('siswa_id'));
            if ($siswa) {
                return redirect()->route('kasir.siswa', $siswa);
            }
        }

        $search = trim((string) $request->query('q', ''));

        $siswaList = Siswa::with(['kelas.tahunAjaran'])
            ->withCount(['tagihanSiswa as tagihan_aktif_count' => fn ($q) => $q->whereIn('status', ['belum', 'cicil'])])
            ->withSum(['tagihanSiswa as total_tagihan_sum' => fn ($q) => $q->whereIn('status', ['belum', 'cicil'])], 'nominal_tagihan')
            ->withSum(['tagihanSiswa as total_terbayar_sum' => fn ($q) => $q->whereIn('status', ['belum', 'cicil'])], 'total_terbayar')
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nis', 'like', "%{$search}%")
                        ->orWhere('nama_lengkap', 'like', "%{$search}%");
                });
            })
            ->orderByRaw("CASE WHEN status = 'aktif' THEN 0 ELSE 1 END")
            ->orderBy('nama_lengkap')
            ->paginate(12)
            ->withQueryString();

        $today = now()->toDateString();

        $stats = [
            'kuitansi_hari_ini' => Pembayaran::whereDate('tanggal_bayar', $today)
                ->where('status_pembatalan', '!=', 'dibatalkan')
                ->distinct('kode_kuitansi')
                ->count('kode_kuitansi'),
            'nominal_hari_ini' => (float) Pembayaran::whereDate('tanggal_bayar', $today)
                ->where('status_pembatalan', '!=', 'dibatalkan')
                ->sum('nominal_bayar'),
            'pengajuan_batal_count' => Pembayaran::where('status_pembatalan', 'pengajuan_batal')
                ->distinct('kode_kuitansi')
                ->count('kode_kuitansi'),
        ];

        return view('keuangan.kasir.index', compact('siswaList', 'search', 'stats'));
    }

    /**
     * Endpoint JSON untuk pencarian siswa cepat (live autocomplete di Halaman Kasir).
     */
    public function cariSiswa(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        if ($q === '') {
            return response()->json(['data' => []]);
        }

        $results = Siswa::with(['kelas.tahunAjaran'])
            ->withCount(['tagihanSiswa as tagihan_aktif_count' => fn ($query) => $query->whereIn('status', ['belum', 'cicil'])])
            ->withSum(['tagihanSiswa as total_tagihan_sum' => fn ($query) => $query->whereIn('status', ['belum', 'cicil'])], 'nominal_tagihan')
            ->withSum(['tagihanSiswa as total_terbayar_sum' => fn ($query) => $query->whereIn('status', ['belum', 'cicil'])], 'total_terbayar')
            ->where(function ($sub) use ($q) {
                $sub->where('nis', 'like', "%{$q}%")
                    ->orWhere('nama_lengkap', 'like', "%{$q}%");
            })
            ->orderByRaw("CASE WHEN status = 'aktif' THEN 0 ELSE 1 END")
            ->orderBy('nama_lengkap')
            ->limit(15)
            ->get()
            ->map(function (Siswa $siswa) {
                $sisa = max(0, (float) ($siswa->total_tagihan_sum ?? 0) - (float) ($siswa->total_terbayar_sum ?? 0));

                return [
                    'id' => $siswa->id,
                    'nis' => $siswa->nis,
                    'nama_lengkap' => $siswa->nama_lengkap,
                    'kelas' => $siswa->kelas?->nama_kelas ?? '-',
                    'tahun_ajaran' => $siswa->kelas?->tahunAjaran?->nama_tahun ?? '-',
                    'status' => $siswa->status,
                    'tagihan_aktif_count' => (int) $siswa->tagihan_aktif_count,
                    'sisa_tagihan' => $sisa,
                    'sisa_tagihan_formatted' => FormatHelper::rupiah($sisa),
                    'url' => route('kasir.siswa', $siswa),
                ];
            });

        return response()->json(['data' => $results]);
    }

    /**
     * Halaman Kasir Siswa Terpilih: Profil singkat + tagihan Bulanan & Bebas + Keranjang Alpine.js.
     */
    public function kasir(Siswa $siswa): View
    {
        $siswa->load(['kelas.tahunAjaran']);

        $semuaTagihan = TagihanSiswa::with('posPembayaran')
            ->where('siswa_id', $siswa->id)
            ->get();

        $urutanBulan = array_flip(FormatHelper::URUTAN_TAHUN_AJARAN);

        $tagihanBulanan = $semuaTagihan
            ->filter(fn (TagihanSiswa $t) => ($t->posPembayaran?->tipe ?? ($t->bulan !== null ? 'bulanan' : 'bebas')) === 'bulanan')
            ->sortBy(function (TagihanSiswa $t) use ($urutanBulan) {
                $tahunAkademik = ($t->bulan !== null && $t->bulan >= 7) ? $t->tahun : $t->tahun - 1;
                $rankBulan = $t->bulan !== null ? ($urutanBulan[$t->bulan] ?? 99) : 99;

                return sprintf('%04d-%02d-%04d-%02d', $t->pos_pembayaran_id, $tahunAkademik, $t->tahun, $rankBulan);
            })
            ->values();

        $tagihanBebas = $semuaTagihan
            ->filter(fn (TagihanSiswa $t) => ($t->posPembayaran?->tipe ?? ($t->bulan !== null ? 'bulanan' : 'bebas')) === 'bebas')
            ->sortBy(fn (TagihanSiswa $t) => sprintf('%04d-%08d', $t->tahun, $t->id))
            ->values();

        $ringkasan = [
            'total_tagihan' => (float) $semuaTagihan->sum('nominal_tagihan'),
            'total_terbayar' => (float) $semuaTagihan->sum('total_terbayar'),
            'total_sisa' => (float) $semuaTagihan->sum(fn (TagihanSiswa $t) => $t->sisa_tagihan),
            'bulanan_aktif' => $tagihanBulanan->whereIn('status', ['belum', 'cicil'])->count(),
            'bebas_aktif' => $tagihanBebas->whereIn('status', ['belum', 'cicil'])->count(),
        ];

        $riwayatKuitansi = Pembayaran::with(['user', 'tagihanSiswa.posPembayaran'])
            ->where('siswa_id', $siswa->id)
            ->orderByDesc('tanggal_bayar')
            ->orderByDesc('id')
            ->get()
            ->groupBy('kode_kuitansi')
            ->map(function ($rows, $kode) {
                $first = $rows->first();

                return [
                    'kode_kuitansi' => $kode,
                    'kode_url' => $first->kode_url,
                    'tanggal_bayar' => $first->tanggal_bayar,
                    'metode' => $first->metode,
                    'jumlah_item' => $rows->count(),
                    'total_nominal' => (float) $rows->sum('nominal_bayar'),
                    'petugas' => $first->user?->name ?? '-',
                    'status_pembatalan' => $first->status_pembatalan,
                ];
            })
            ->take(10)
            ->values();

        $bulananAktifPayload = $tagihanBulanan
            ->whereIn('status', ['belum', 'cicil'])
            ->map(fn (TagihanSiswa $t) => [
                'id' => $t->id,
                'tipe' => 'bulanan',
                'pos_nama' => $t->posPembayaran?->nama_pos ?? 'SPP',
                'label' => ($t->posPembayaran?->nama_pos ?? 'SPP') . ' — ' . FormatHelper::namaBulan($t->bulan) . ' ' . $t->tahun,
                'periode' => FormatHelper::namaBulan($t->bulan) . ' ' . $t->tahun,
                'bulan' => $t->bulan,
                'tahun' => $t->tahun,
                'nominal_tagihan' => (float) $t->nominal_tagihan,
                'total_terbayar' => (float) $t->total_terbayar,
                'sisa_tagihan' => (float) $t->sisa_tagihan,
                'status' => $t->status,
            ])
            ->values();

        $bebasAktifPayload = $tagihanBebas
            ->whereIn('status', ['belum', 'cicil'])
            ->map(fn (TagihanSiswa $t) => [
                'id' => $t->id,
                'tipe' => 'bebas',
                'pos_nama' => $t->posPembayaran?->nama_pos ?? 'Tagihan Bebas',
                'label' => ($t->posPembayaran?->nama_pos ?? 'Tagihan Bebas') . ' (' . $t->tahun . ')',
                'periode' => 'Tahun ' . $t->tahun,
                'bulan' => null,
                'tahun' => $t->tahun,
                'nominal_tagihan' => (float) $t->nominal_tagihan,
                'total_terbayar' => (float) $t->total_terbayar,
                'sisa_tagihan' => (float) $t->sisa_tagihan,
                'status' => $t->status,
            ])
            ->values();

        return view('keuangan.kasir.siswa', compact(
            'siswa',
            'tagihanBulanan',
            'tagihanBebas',
            'ringkasan',
            'riwayatKuitansi',
            'bulananAktifPayload',
            'bebasAktifPayload',
        ));
    }

    /**
     * Simpan transaksi pembayaran dari keranjang kasir.
     */
    public function store(
        Request $request,
        Siswa $siswa,
        KuitansiService $kuitansiService,
        WhatsappService $whatsappService,
    ): RedirectResponse {
        $validated = $request->validate([
            'tanggal_bayar' => ['required', 'date'],
            'metode' => ['required', Rule::in(['tunai', 'transfer'])],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.tagihan_siswa_id' => ['required', 'integer', 'exists:tagihan_siswa,id'],
            'items.*.nominal_bayar' => ['required', 'numeric', 'gt:0', 'max:9999999999999.99'],
        ], [
            'tanggal_bayar.required' => 'Tanggal pembayaran wajib diisi.',
            'metode.required' => 'Metode pembayaran wajib dipilih.',
            'items.required' => 'Pilih minimal satu tagihan yang akan dibayar.',
            'items.min' => 'Pilih minimal satu tagihan yang akan dibayar.',
            'items.*.nominal_bayar.gt' => 'Nominal pembayaran setiap item harus lebih dari Rp 0.',
        ]);

        // Pastikan tidak ada duplikasi tagihan_siswa_id dalam satu pengiriman
        $submittedIds = collect($validated['items'])->pluck('tagihan_siswa_id')->map(fn ($id) => (int) $id);
        if ($submittedIds->count() !== $submittedIds->unique()->count()) {
            throw ValidationException::withMessages([
                'items' => 'Terdapat duplikasi item tagihan di keranjang pembayaran.',
            ]);
        }

        $tanggalBayar = Carbon::parse($validated['tanggal_bayar']);
        $userId = (int) $request->user()->id;

        $kodeKuitansi = DB::transaction(function () use ($validated, $siswa, $tanggalBayar, $userId, $kuitansiService) {
            $kodeKuitansi = $kuitansiService->generateKode($tanggalBayar);

            foreach ($validated['items'] as $index => $item) {
                $tagihan = TagihanSiswa::with('posPembayaran')
                    ->whereKey($item['tagihan_siswa_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if ((int) $tagihan->siswa_id !== (int) $siswa->id) {
                    throw ValidationException::withMessages([
                        "items.{$index}.tagihan_siswa_id" => 'Tagihan tidak sesuai dengan siswa yang dipilih.',
                    ]);
                }

                if ($tagihan->status === 'lunas') {
                    $namaItem = $tagihan->posPembayaran?->nama_pos ?? 'Tagihan';
                    throw ValidationException::withMessages([
                        "items.{$index}.tagihan_siswa_id" => "{$namaItem} sudah berstatus lunas.",
                    ]);
                }

                $sisa = round(max(0, (float) $tagihan->nominal_tagihan - (float) $tagihan->total_terbayar), 2);
                $nominalBayar = round((float) $item['nominal_bayar'], 2);

                if ($nominalBayar <= 0) {
                    throw ValidationException::withMessages([
                        "items.{$index}.nominal_bayar" => 'Nominal bayar harus lebih besar dari Rp 0.',
                    ]);
                }

                if ($nominalBayar > $sisa + 0.009) {
                    $namaItem = $tagihan->posPembayaran?->nama_pos ?? 'Tagihan';
                    throw ValidationException::withMessages([
                        "items.{$index}.nominal_bayar" => "Nominal bayar untuk {$namaItem} melebihi sisa tagihan (" . FormatHelper::rupiah($sisa) . ').',
                    ]);
                }

                // Hindari selisih pembulatan kecil
                if ($nominalBayar > $sisa) {
                    $nominalBayar = $sisa;
                }

                Pembayaran::create([
                    'kode_kuitansi' => $kodeKuitansi,
                    'user_id' => $userId,
                    'siswa_id' => $siswa->id,
                    'tagihan_siswa_id' => $tagihan->id,
                    'nominal_bayar' => $nominalBayar,
                    'tanggal_bayar' => $tanggalBayar->toDateString(),
                    'metode' => $validated['metode'],
                    'keterangan' => $validated['keterangan'] ?? null,
                    'status_pembatalan' => 'aktif',
                ]);

                $kuitansiService->recalculateTagihan($tagihan);
            }

            return $kodeKuitansi;
        });

        $kodeUrl = str_replace('/', '-', $kodeKuitansi);
        $flashMessage = "Transaksi {$kodeKuitansi} berhasil disimpan.";

        $totalNominal = collect($validated['items'])->sum(fn ($i) => (float) $i['nominal_bayar']);
        activity('pembayaran')
            ->causedBy($request->user())
            ->event('input_pembayaran')
            ->withProperties([
                'kode_kuitansi' => $kodeKuitansi,
                'siswa_id' => $siswa->id,
                'siswa_nama' => $siswa->nama_lengkap,
                'metode' => $validated['metode'],
                'tanggal_bayar' => $tanggalBayar->toDateString(),
                'jumlah_item' => count($validated['items']),
                'total_nominal' => round($totalNominal, 2),
            ])
            ->log("Input pembayaran {$kodeKuitansi} a.n. {$siswa->nama_lengkap} sebesar " . FormatHelper::rupiah($totalNominal) . '.');

        // Kirim notifikasi kuitansi WA otomatis melalui Laravel Queue (tidak menghambat kasir)
        if ($whatsappService->isEnabled() && $whatsappService->isNotifKuitansiEnabled() && filled($siswa->no_hp_wali)) {
            try {
                $pesanWa = $whatsappService->buildKuitansiMessage($kodeKuitansi, $kuitansiService);
                if ($pesanWa !== null) {
                    $whatsappService->queueNotification(
                        siswaId: $siswa->id,
                        noTujuan: $siswa->no_hp_wali,
                        jenisPesan: 'kuitansi',
                        isiPesan: $pesanWa,
                        dikirimOleh: $userId,
                    );
                    $flashMessage .= ' Notifikasi kuitansi WhatsApp dimasukkan ke antrean pengiriman.';
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return redirect()
            ->route('pembayaran.show', $kodeUrl)
            ->with('success', $flashMessage);
    }

    /**
     * Kirim manual kuitansi pembayaran ke WhatsApp wali siswa via antrean (Queue).
     */
    public function kirimWa(
        Request $request,
        string $kodeUrl,
        KuitansiService $kuitansiService,
        WhatsappService $whatsappService,
    ): RedirectResponse {
        $kodeKuitansi = $kuitansiService->resolveKodeFromUrl($kodeUrl);
        $kuitansi = $kuitansiService->summarizeKuitansi($kodeKuitansi);

        abort_if($kuitansi === null, 404, 'Transaksi kuitansi tidak ditemukan.');

        if ($kuitansi['status_pembatalan'] === 'dibatalkan') {
            return redirect()
                ->back()
                ->with('warning', 'Tidak dapat mengirim kuitansi WA untuk transaksi yang sudah dibatalkan.');
        }

        $siswa = $kuitansi['siswa'];
        if (! $siswa || blank($siswa->no_hp_wali)) {
            return redirect()
                ->back()
                ->with('warning', 'Nomor HP/WhatsApp wali siswa belum diisi pada Data Siswa.');
        }

        $pesan = $whatsappService->buildKuitansiMessage($kodeKuitansi, $kuitansiService);
        if ($pesan === null) {
            return redirect()
                ->back()
                ->with('error', 'Gagal menyusun pesan kuitansi WhatsApp.');
        }

        $whatsappService->queueNotification(
            siswaId: $siswa->id,
            noTujuan: $siswa->no_hp_wali,
            jenisPesan: 'kuitansi',
            isiPesan: $pesan,
            dikirimOleh: $request->user()->id,
        );

        activity('pembayaran')
            ->causedBy($request->user())
            ->event('kirim_wa_manual')
            ->withProperties([
                'kode_kuitansi' => $kodeKuitansi,
                'no_tujuan' => $siswa->no_hp_wali,
            ])
            ->log("Mengirim manual kuitansi WA {$kodeKuitansi} ke {$siswa->no_hp_wali}.");

        return redirect()
            ->back()
            ->with('success', "Kuitansi {$kodeKuitansi} dijadwalkan untuk dikirim ke WhatsApp wali ({$siswa->no_hp_wali}).");
    }

    /**
     * Daftar Riwayat Transaksi Pembayaran & Antrean Persetujuan Pembatalan.
     */
    public function riwayat(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $tanggalDari = $request->query('tanggal_dari');
        $tanggalSampai = $request->query('tanggal_sampai');
        $metode = $request->query('metode');
        $statusBatal = $request->query('status_pembatalan');

        $baseQuery = Pembayaran::query()
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('kode_kuitansi', 'like', "%{$search}%")
                        ->orWhereHas('siswa', fn ($s) => $s
                            ->where('nama_lengkap', 'like', "%{$search}%")
                            ->orWhere('nis', 'like', "%{$search}%"));
                });
            })
            ->when($tanggalDari, fn ($q) => $q->whereDate('tanggal_bayar', '>=', $tanggalDari))
            ->when($tanggalSampai, fn ($q) => $q->whereDate('tanggal_bayar', '<=', $tanggalSampai))
            ->when(in_array($metode, ['tunai', 'transfer'], true), fn ($q) => $q->where('metode', $metode))
            ->when(in_array($statusBatal, ['aktif', 'pengajuan_batal', 'dibatalkan'], true), fn ($q) => $q->where('status_pembatalan', $statusBatal));

        $kuitansiPaginator = (clone $baseQuery)
            ->selectRaw('kode_kuitansi, MAX(id) as latest_id, MIN(tanggal_bayar) as tanggal_bayar, MIN(siswa_id) as siswa_id, MIN(user_id) as user_id, MIN(metode) as metode, MIN(status_pembatalan) as status_pembatalan, COUNT(*) as jumlah_item, SUM(nominal_bayar) as total_nominal')
            ->groupBy('kode_kuitansi')
            ->orderByDesc('latest_id')
            ->paginate(15)
            ->withQueryString();

        $siswaMap = Siswa::with('kelas')
            ->whereIn('id', $kuitansiPaginator->pluck('siswa_id')->filter()->unique())
            ->get()
            ->keyBy('id');

        $userMap = \App\Models\User::whereIn('id', $kuitansiPaginator->pluck('user_id')->filter()->unique())
            ->get()
            ->keyBy('id');

        $pengajuanBatalCount = Pembayaran::where('status_pembatalan', 'pengajuan_batal')
            ->distinct('kode_kuitansi')
            ->count('kode_kuitansi');

        $totalNominalAktif = (float) (clone $baseQuery)
            ->where('status_pembatalan', '!=', 'dibatalkan')
            ->sum('nominal_bayar');

        return view('keuangan.pembayaran.index', compact(
            'kuitansiPaginator',
            'siswaMap',
            'userMap',
            'search',
            'tanggalDari',
            'tanggalSampai',
            'metode',
            'statusBatal',
            'pengajuanBatalCount',
            'totalNominalAktif',
        ));
    }

    /**
     * Detail Kuitansi Transaksi.
     */
    public function show(string $kodeUrl, KuitansiService $kuitansiService): View
    {
        $kodeKuitansi = $kuitansiService->resolveKodeFromUrl($kodeUrl);
        $kuitansi = $kuitansiService->summarizeKuitansi($kodeKuitansi);

        abort_if($kuitansi === null, 404, 'Transaksi kuitansi tidak ditemukan.');

        return view('keuangan.pembayaran.show', compact('kuitansi'));
    }

    /**
     * Cetak Kuitansi PDF ukuran A5 (landscape — setengah A4) menggunakan barryvdh/laravel-dompdf.
     */
    public function cetakPdf(Request $request, string $kodeUrl, KuitansiService $kuitansiService): Response
    {
        $kodeKuitansi = $kuitansiService->resolveKodeFromUrl($kodeUrl);
        $kuitansi = $kuitansiService->summarizeKuitansi($kodeKuitansi);

        abort_if($kuitansi === null, 404, 'Transaksi kuitansi tidak ditemukan.');

        $profilSekolah = [
            'nama_sekolah' => Setting::getValue('nama_sekolah', config('app.name')),
            'npsn' => Setting::getValue('npsn', ''),
            'alamat_sekolah' => Setting::getValue('alamat_sekolah', ''),
            'telepon_sekolah' => Setting::getValue('telepon_sekolah', ''),
            'email_sekolah' => Setting::getValue('email_sekolah', ''),
            'website_sekolah' => Setting::getValue('website_sekolah', ''),
            'nama_bendahara' => Setting::getValue('nama_bendahara', ''),
            'nip_bendahara' => Setting::getValue('nip_bendahara', ''),
        ];

        $logoDataUri = $this->resolveLogoDataUri(Setting::getValue('logo_sekolah'));
        $terbilang = FormatHelper::terbilang($kuitansi['total_nominal']);

        $pdf = Pdf::loadView('keuangan.pembayaran.pdf', [
            'kuitansi' => $kuitansi,
            'profilSekolah' => $profilSekolah,
            'logoDataUri' => $logoDataUri,
            'terbilang' => $terbilang,
        ])
            ->setPaper('a5', 'landscape')
            ->setOption('isRemoteEnabled', false)
            ->setOption('defaultFont', 'DejaVu Sans');

        $filename = str_replace('/', '-', $kodeKuitansi) . '.pdf';

        if ($request->boolean('download')) {
            return $pdf->download($filename);
        }

        return $pdf->stream($filename);
    }

    /**
     * Ajukan pembatalan transaksi (Tata Usaha / Bendahara / Super Admin).
     */
    public function ajukanPembatalan(Request $request, string $kodeUrl, KuitansiService $kuitansiService): RedirectResponse
    {
        $validated = $request->validate([
            'alasan_pembatalan' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'alasan_pembatalan.required' => 'Alasan pembatalan wajib diisi.',
            'alasan_pembatalan.min' => 'Alasan pembatalan minimal 5 karakter.',
        ]);

        $kodeKuitansi = $kuitansiService->resolveKodeFromUrl($kodeUrl);

        DB::transaction(function () use ($kodeKuitansi, $validated, $request) {
            $rows = Pembayaran::where('kode_kuitansi', $kodeKuitansi)->lockForUpdate()->get();

            abort_if($rows->isEmpty(), 404, 'Transaksi kuitansi tidak ditemukan.');

            $currentStatus = $rows->first()->status_pembatalan;
            if ($currentStatus !== 'aktif') {
                throw ValidationException::withMessages([
                    'alasan_pembatalan' => $currentStatus === 'pengajuan_batal'
                        ? 'Transaksi ini sudah memiliki pengajuan pembatalan yang menunggu persetujuan Bendahara.'
                        : 'Transaksi ini sudah dibatalkan.',
                ]);
            }

            Pembayaran::where('kode_kuitansi', $kodeKuitansi)->update([
                'status_pembatalan' => 'pengajuan_batal',
                'alasan_pembatalan' => trim($validated['alasan_pembatalan']),
                'diajukan_oleh' => $request->user()->id,
                'diajukan_at' => now(),
            ]);
        });

        activity('pembayaran')
            ->causedBy($request->user())
            ->event('pengajuan_batal')
            ->withProperties([
                'kode_kuitansi' => $kodeKuitansi,
                'alasan' => trim($validated['alasan_pembatalan']),
            ])
            ->log("Mengajukan pembatalan kuitansi {$kodeKuitansi}. Alasan: " . trim($validated['alasan_pembatalan']));

        return redirect()
            ->back()
            ->with('success', "Pengajuan pembatalan untuk kuitansi {$kodeKuitansi} berhasil dikirim. Menunggu persetujuan Bendahara.");
    }

    /**
     * Setujui pembatalan transaksi — HANYA boleh dilakukan oleh role bendahara.
     */
    public function setujuiPembatalan(Request $request, string $kodeUrl, KuitansiService $kuitansiService): RedirectResponse
    {
        abort_unless($request->user()->hasRole('bendahara'), 403, 'Hanya Bendahara yang berwenang menyetujui pembatalan transaksi.');

        $kodeKuitansi = $kuitansiService->resolveKodeFromUrl($kodeUrl);

        DB::transaction(function () use ($kodeKuitansi, $request, $kuitansiService) {
            $rows = Pembayaran::with('tagihanSiswa')
                ->where('kode_kuitansi', $kodeKuitansi)
                ->lockForUpdate()
                ->get();

            abort_if($rows->isEmpty(), 404, 'Transaksi kuitansi tidak ditemukan.');

            $currentStatus = $rows->first()->status_pembatalan;
            if ($currentStatus !== 'pengajuan_batal') {
                throw ValidationException::withMessages([
                    'status' => $currentStatus === 'dibatalkan'
                        ? 'Transaksi ini sudah berstatus dibatalkan.'
                        : 'Hanya transaksi dengan status pengajuan pembatalan yang dapat disetujui.',
                ]);
            }

            Pembayaran::where('kode_kuitansi', $kodeKuitansi)->update([
                'status_pembatalan' => 'dibatalkan',
                'disetujui_oleh' => $request->user()->id,
                'disetujui_at' => now(),
            ]);

            foreach ($rows->pluck('tagihan_siswa_id')->unique() as $tagihanId) {
                $tagihan = TagihanSiswa::find($tagihanId);
                if ($tagihan) {
                    $kuitansiService->recalculateTagihan($tagihan);
                }
            }
        });

        activity('pembayaran')
            ->causedBy($request->user())
            ->event('setujui_batal')
            ->withProperties([
                'kode_kuitansi' => $kodeKuitansi,
            ])
            ->log("Menyetujui pembatalan kuitansi {$kodeKuitansi} dan memulihkan saldo tagihan.");

        return redirect()
            ->back()
            ->with('success', "Pembatalan kuitansi {$kodeKuitansi} telah disetujui dan saldo tagihan siswa telah diperbarui.");
    }

    /**
     * Tolak pengajuan pembatalan transaksi — HANYA boleh dilakukan oleh role bendahara.
     */
    public function tolakPembatalan(Request $request, string $kodeUrl, KuitansiService $kuitansiService): RedirectResponse
    {
        abort_unless($request->user()->hasRole('bendahara'), 403, 'Hanya Bendahara yang berwenang menolak pengajuan pembatalan transaksi.');

        $kodeKuitansi = $kuitansiService->resolveKodeFromUrl($kodeUrl);

        DB::transaction(function () use ($kodeKuitansi) {
            $rows = Pembayaran::where('kode_kuitansi', $kodeKuitansi)->lockForUpdate()->get();

            abort_if($rows->isEmpty(), 404, 'Transaksi kuitansi tidak ditemukan.');

            if ($rows->first()->status_pembatalan !== 'pengajuan_batal') {
                throw ValidationException::withMessages([
                    'status' => 'Transaksi ini tidak dalam status pengajuan pembatalan.',
                ]);
            }

            Pembayaran::where('kode_kuitansi', $kodeKuitansi)->update([
                'status_pembatalan' => 'aktif',
                'alasan_pembatalan' => null,
                'diajukan_oleh' => null,
                'diajukan_at' => null,
            ]);
        });

        activity('pembayaran')
            ->causedBy($request->user())
            ->event('tolak_batal')
            ->withProperties([
                'kode_kuitansi' => $kodeKuitansi,
            ])
            ->log("Menolak pengajuan pembatalan kuitansi {$kodeKuitansi}.");

        return redirect()
            ->back()
            ->with('info', "Pengajuan pembatalan kuitansi {$kodeKuitansi} ditolak. Transaksi tetap aktif.");
    }

    /**
     * Larang penghapusan permanen transaksi demi integritas audit keuangan.
     */
    public function destroy(Request $request, string $kodeUrl): RedirectResponse
    {
        if ($request->user()->hasRole('tata_usaha')) {
            abort(403, 'Role Tata Usaha dilarang menghapus transaksi. Silakan gunakan tombol Ajukan Pembatalan.');
        }

        abort(403, 'Penghapusan permanen transaksi dinonaktifkan demi jejak audit. Gunakan mekanisme Ajukan Pembatalan & Persetujuan Bendahara.');
    }

    /**
     * Konversi file logo lokal ke data URI agar aman dirender DomPDF tanpa akses HTTP eksternal.
     */
    private function resolveLogoDataUri(?string $logoPath): ?string
    {
        if (! $logoPath) {
            return null;
        }

        $candidates = [
            storage_path('app/private/' . ltrim($logoPath, '/')),
            storage_path('app/' . ltrim($logoPath, '/')),
            storage_path('app/public/' . ltrim($logoPath, '/')),
            public_path('storage/' . ltrim($logoPath, '/')),
            public_path(ltrim($logoPath, '/')),
        ];

        foreach ($candidates as $fullPath) {
            if (is_file($fullPath) && is_readable($fullPath)) {
                $mime = mime_content_type($fullPath) ?: 'image/png';
                $content = file_get_contents($fullPath);
                if ($content !== false) {
                    return 'data:' . $mime . ';base64,' . base64_encode($content);
                }
            }
        }

        return null;
    }
}
