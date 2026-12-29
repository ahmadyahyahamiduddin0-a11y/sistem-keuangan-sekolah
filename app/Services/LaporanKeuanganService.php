<?php

namespace App\Services;

use App\Models\KasUmum;
use App\Models\Kelas;
use App\Models\Pembayaran;
use App\Models\Setting;
use App\Models\Siswa;
use App\Models\TagihanSiswa;
use App\Models\TahunAjaran;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class LaporanKeuanganService
{
    /**
     * Ambil saldo kas keseluruhan (Pembayaran Siswa aktif + Kas Masuk non-siswa - Kas Keluar).
     */
    public function getSaldoKas(): float
    {
        $pemasukanSiswa = (float) Pembayaran::query()
            ->where('status_pembatalan', '!=', 'dibatalkan')
            ->sum('nominal_bayar');

        $kasMasuk = (float) KasUmum::query()
            ->where('tipe', 'masuk')
            ->sum('nominal');

        $kasKeluar = (float) KasUmum::query()
            ->where('tipe', 'keluar')
            ->sum('nominal');

        return round($pemasukanSiswa + $kasMasuk - $kasKeluar, 2);
    }

    /**
     * Hitung seluruh metrik & data grafik untuk Dasbor Analitik.
     */
    public function getDashboardAnalytics(): array
    {
        $now = now();
        $today = $now->toDateString();
        $startOfMonth = $now->copy()->startOfMonth()->toDateString();
        $endOfMonth = $now->copy()->endOfMonth()->toDateString();

        $pemasukanSiswaHariIni = (float) Pembayaran::query()
            ->where('status_pembatalan', '!=', 'dibatalkan')
            ->whereDate('tanggal_bayar', $today)
            ->sum('nominal_bayar');

        $kasMasukHariIni = (float) KasUmum::query()
            ->where('tipe', 'masuk')
            ->whereDate('tanggal', $today)
            ->sum('nominal');

        $pemasukanSiswaBulanIni = (float) Pembayaran::query()
            ->where('status_pembatalan', '!=', 'dibatalkan')
            ->whereDate('tanggal_bayar', '>=', $startOfMonth)
            ->whereDate('tanggal_bayar', '<=', $endOfMonth)
            ->sum('nominal_bayar');

        $kasMasukBulanIni = (float) KasUmum::query()
            ->where('tipe', 'masuk')
            ->whereDate('tanggal', '>=', $startOfMonth)
            ->whereDate('tanggal', '<=', $endOfMonth)
            ->sum('nominal');

        $pengeluaranBulanIni = (float) KasUmum::query()
            ->where('tipe', 'keluar')
            ->whereDate('tanggal', '>=', $startOfMonth)
            ->whereDate('tanggal', '<=', $endOfMonth)
            ->sum('nominal');

        $totalTunggakan = (float) TagihanSiswa::query()
            ->whereIn('status', ['belum', 'cicil'])
            ->selectRaw('COALESCE(SUM(nominal_tagihan - total_terbayar), 0) as sisa')
            ->value('sisa');

        $totalTagihanBelumLunas = TagihanSiswa::query()
            ->whereIn('status', ['belum', 'cicil'])
            ->count();

        // Grafik perbandingan Pemasukan vs Pengeluaran 6 bulan terakhir (kronologis)
        $chartStart = $now->copy()->subMonths(5)->startOfMonth();
        $chartEnd = $now->copy()->endOfMonth();

        $buckets = [];
        for ($i = 5; $i >= 0; $i--) {
            $bulan = $now->copy()->subMonths($i)->startOfMonth();
            $key = $bulan->format('Y-m');
            $buckets[$key] = [
                'label' => $bulan->translatedFormat('M Y'),
                'pemasukan_siswa' => 0.0,
                'pemasukan_kas_umum' => 0.0,
                'pemasukan' => 0.0,
                'pengeluaran' => 0.0,
            ];
        }

        $pembayaran6Bulan = Pembayaran::query()
            ->where('status_pembatalan', '!=', 'dibatalkan')
            ->whereDate('tanggal_bayar', '>=', $chartStart->toDateString())
            ->whereDate('tanggal_bayar', '<=', $chartEnd->toDateString())
            ->get(['tanggal_bayar', 'nominal_bayar']);

        foreach ($pembayaran6Bulan as $row) {
            $key = Carbon::parse($row->tanggal_bayar)->format('Y-m');
            if (isset($buckets[$key])) {
                $nominal = (float) $row->nominal_bayar;
                $buckets[$key]['pemasukan_siswa'] += $nominal;
                $buckets[$key]['pemasukan'] += $nominal;
            }
        }

        $kasUmum6Bulan = KasUmum::query()
            ->whereDate('tanggal', '>=', $chartStart->toDateString())
            ->whereDate('tanggal', '<=', $chartEnd->toDateString())
            ->get(['tanggal', 'tipe', 'nominal']);

        foreach ($kasUmum6Bulan as $row) {
            $key = Carbon::parse($row->tanggal)->format('Y-m');
            if (! isset($buckets[$key])) {
                continue;
            }
            $nominal = (float) $row->nominal;
            if ($row->tipe === 'masuk') {
                $buckets[$key]['pemasukan_kas_umum'] += $nominal;
                $buckets[$key]['pemasukan'] += $nominal;
            } else {
                $buckets[$key]['pengeluaran'] += $nominal;
            }
        }

        return [
            'pemasukan_hari_ini' => round($pemasukanSiswaHariIni + $kasMasukHariIni, 2),
            'pemasukan_siswa_hari_ini' => round($pemasukanSiswaHariIni, 2),
            'kas_masuk_hari_ini' => round($kasMasukHariIni, 2),
            'pemasukan_bulan_ini' => round($pemasukanSiswaBulanIni + $kasMasukBulanIni, 2),
            'pemasukan_siswa_bulan_ini' => round($pemasukanSiswaBulanIni, 2),
            'kas_masuk_bulan_ini' => round($kasMasukBulanIni, 2),
            'pengeluaran_bulan_ini' => round($pengeluaranBulanIni, 2),
            'saldo_kas' => $this->getSaldoKas(),
            'total_tunggakan_siswa' => round(max(0, $totalTunggakan), 2),
            'total_tagihan_belum_lunas' => $totalTagihanBelumLunas,
            'grafik_6_bulan' => [
                'labels' => array_column($buckets, 'label'),
                'pemasukan' => array_map(fn ($v) => round($v, 2), array_column($buckets, 'pemasukan')),
                'pengeluaran' => array_map(fn ($v) => round($v, 2), array_column($buckets, 'pengeluaran')),
                'pemasukan_siswa' => array_map(fn ($v) => round($v, 2), array_column($buckets, 'pemasukan_siswa')),
                'pemasukan_kas_umum' => array_map(fn ($v) => round($v, 2), array_column($buckets, 'pemasukan_kas_umum')),
            ],
            'transaksi_terbaru' => $this->getTransaksiTerbaru(5),
        ];
    }

    /**
     * Ambil N kuitansi pembayaran siswa terbaru (dikelompokkan per kode_kuitansi).
     */
    public function getTransaksiTerbaru(int $limit = 5): Collection
    {
        $rows = Pembayaran::query()
            ->selectRaw('kode_kuitansi, MAX(id) as latest_id, MIN(tanggal_bayar) as tanggal_bayar, MIN(siswa_id) as siswa_id, MIN(user_id) as user_id, MIN(metode) as metode, MIN(status_pembatalan) as status_pembatalan, COUNT(*) as jumlah_item, SUM(nominal_bayar) as total_nominal')
            ->groupBy('kode_kuitansi')
            ->orderByDesc('latest_id')
            ->limit($limit)
            ->get();

        $siswaMap = Siswa::with('kelas')
            ->whereIn('id', $rows->pluck('siswa_id')->filter()->unique())
            ->get()
            ->keyBy('id');

        return $rows->map(function ($row) use ($siswaMap) {
            $siswa = $siswaMap->get($row->siswa_id);

            return [
                'kode_kuitansi' => $row->kode_kuitansi,
                'kode_url' => str_replace('/', '-', $row->kode_kuitansi),
                'tanggal_bayar' => Carbon::parse($row->tanggal_bayar),
                'siswa_nama' => $siswa?->nama_lengkap ?? '-',
                'siswa_nis' => $siswa?->nis ?? '-',
                'kelas' => $siswa?->kelas?->nama_kelas ?? '-',
                'metode' => $row->metode,
                'jumlah_item' => (int) $row->jumlah_item,
                'total_nominal' => (float) $row->total_nominal,
                'status_pembatalan' => $row->status_pembatalan,
            ];
        });
    }

    /**
     * Laporan Arus Kas Harian & Bulanan (Pembayaran Siswa + Kas Umum).
     */
    public function getArusKas(
        ?string $tanggalDari = null,
        ?string $tanggalSampai = null,
        ?int $kelasId = null,
        ?string $statusFilter = null,
        string $mode = 'harian',
    ): array {
        $statusFilter = in_array($statusFilter, ['aktif', 'pengajuan_batal', 'dibatalkan', 'semua'], true)
            ? $statusFilter
            : 'aktif';

        // Saldo awal sebelum tanggalDari (tidak dihitung jika filter kelas aktif atau hanya menampilkan dibatalkan)
        $saldoAwal = 0.0;
        if ($tanggalDari && ! $kelasId && $statusFilter !== 'dibatalkan') {
            $awalSiswa = (float) Pembayaran::query()
                ->where('status_pembatalan', '!=', 'dibatalkan')
                ->whereDate('tanggal_bayar', '<', $tanggalDari)
                ->sum('nominal_bayar');
            $awalMasuk = (float) KasUmum::query()
                ->where('tipe', 'masuk')
                ->whereDate('tanggal', '<', $tanggalDari)
                ->sum('nominal');
            $awalKeluar = (float) KasUmum::query()
                ->where('tipe', 'keluar')
                ->whereDate('tanggal', '<', $tanggalDari)
                ->sum('nominal');
            $saldoAwal = round($awalSiswa + $awalMasuk - $awalKeluar, 2);
        }

        $entries = collect();

        // 1. Pembayaran Siswa (dikelompokkan per kode_kuitansi)
        $pembayaranRows = Pembayaran::with(['siswa.kelas', 'user'])
            ->when($tanggalDari, fn ($q) => $q->whereDate('tanggal_bayar', '>=', $tanggalDari))
            ->when($tanggalSampai, fn ($q) => $q->whereDate('tanggal_bayar', '<=', $tanggalSampai))
            ->when($kelasId, fn ($q) => $q->whereHas('siswa', fn ($s) => $s->where('kelas_id', $kelasId)))
            ->when($statusFilter !== 'semua', function ($q) use ($statusFilter) {
                if ($statusFilter === 'aktif') {
                    $q->where('status_pembatalan', '!=', 'dibatalkan');
                } else {
                    $q->where('status_pembatalan', $statusFilter);
                }
            })
            ->orderBy('tanggal_bayar')
            ->orderBy('id')
            ->get()
            ->groupBy('kode_kuitansi');

        foreach ($pembayaranRows as $kode => $group) {
            $first = $group->first();
            $totalNominal = (float) $group->sum('nominal_bayar');
            $isDibatalkan = $first->status_pembatalan === 'dibatalkan';
            $siswa = $first->siswa;

            $entries->push([
                'tanggal' => Carbon::parse($first->tanggal_bayar),
                'tanggal_key' => Carbon::parse($first->tanggal_bayar)->toDateString(),
                'bulan_key' => Carbon::parse($first->tanggal_bayar)->format('Y-m'),
                'bulan_label' => Carbon::parse($first->tanggal_bayar)->translatedFormat('F Y'),
                'kode' => $kode,
                'kode_url' => str_replace('/', '-', $kode),
                'sumber' => 'Pembayaran Siswa',
                'kategori' => 'Pembayaran (' . strtoupper($first->metode) . ')',
                'uraian' => ($siswa?->nama_lengkap ?? '-') . ' — ' . ($siswa?->kelas?->nama_kelas ?? '-') . ' (' . $group->count() . ' item)',
                'petugas' => $first->user?->name ?? '-',
                'status' => $first->status_pembatalan,
                'masuk' => $isDibatalkan ? 0.0 : $totalNominal,
                'keluar' => 0.0,
                'nominal_asli' => $totalNominal,
                'dihitung_saldo' => ! $isDibatalkan,
                'sort_ts' => Carbon::parse($first->tanggal_bayar)->timestamp . '-' . str_pad((string) $first->id, 10, '0', STR_PAD_LEFT),
            ]);
        }

        // 2. Kas Umum Non-Siswa (hanya disertakan jika filter kelas tidak dipilih dan status bukan pengajuan_batal/dibatalkan)
        if (! $kelasId && in_array($statusFilter, ['aktif', 'semua'], true)) {
            $kasRows = KasUmum::with('user')
                ->when($tanggalDari, fn ($q) => $q->whereDate('tanggal', '>=', $tanggalDari))
                ->when($tanggalSampai, fn ($q) => $q->whereDate('tanggal', '<=', $tanggalSampai))
                ->orderBy('tanggal')
                ->orderBy('id')
                ->get();

            foreach ($kasRows as $kas) {
                $nominal = (float) $kas->nominal;
                $isMasuk = $kas->tipe === 'masuk';

                $entries->push([
                    'tanggal' => Carbon::parse($kas->tanggal),
                    'tanggal_key' => Carbon::parse($kas->tanggal)->toDateString(),
                    'bulan_key' => Carbon::parse($kas->tanggal)->format('Y-m'),
                    'bulan_label' => Carbon::parse($kas->tanggal)->translatedFormat('F Y'),
                    'kode' => $kas->kode_transaksi,
                    'kode_url' => null,
                    'sumber' => $isMasuk ? 'Kas Umum (Masuk)' : 'Kas Umum (Keluar)',
                    'kategori' => $kas->kategori,
                    'uraian' => $kas->keterangan ?: ($isMasuk ? 'Kas Masuk Non-Siswa' : 'Pengeluaran Kas Umum'),
                    'petugas' => $kas->user?->name ?? '-',
                    'status' => 'aktif',
                    'masuk' => $isMasuk ? $nominal : 0.0,
                    'keluar' => $isMasuk ? 0.0 : $nominal,
                    'nominal_asli' => $nominal,
                    'dihitung_saldo' => true,
                    'sort_ts' => Carbon::parse($kas->tanggal)->timestamp . '-' . str_pad((string) ($kas->id + 1000000), 10, '0', STR_PAD_LEFT),
                ]);
            }
        }

        // Urutkan kronologis dan hitung running saldo
        $runningSaldo = $saldoAwal;
        $totalMasuk = 0.0;
        $totalKeluar = 0.0;

        $transactions = $entries
            ->sortBy('sort_ts')
            ->values()
            ->map(function (array $row) use (&$runningSaldo, &$totalMasuk, &$totalKeluar) {
                $totalMasuk += $row['masuk'];
                $totalKeluar += $row['keluar'];
                $runningSaldo += ($row['masuk'] - $row['keluar']);
                $row['saldo_berjalan'] = round($runningSaldo, 2);

                return $row;
            });

        // Rekap per bulan (untuk mode bulanan)
        $rekapBulanan = $transactions
            ->groupBy('bulan_key')
            ->sortKeys()
            ->map(function (Collection $items, string $bulanKey) {
                $masuk = (float) $items->sum('masuk');
                $keluar = (float) $items->sum('keluar');

                return [
                    'bulan_key' => $bulanKey,
                    'bulan_label' => $items->first()['bulan_label'],
                    'jumlah_transaksi' => $items->count(),
                    'masuk' => round($masuk, 2),
                    'keluar' => round($keluar, 2),
                    'selisih' => round($masuk - $keluar, 2),
                    'saldo_akhir' => round((float) $items->last()['saldo_berjalan'], 2),
                ];
            })
            ->values();

        // Rekap per hari (ringkas)
        $rekapHarian = $transactions
            ->groupBy('tanggal_key')
            ->sortKeys()
            ->map(function (Collection $items, string $tglKey) {
                $masuk = (float) $items->sum('masuk');
                $keluar = (float) $items->sum('keluar');

                return [
                    'tanggal' => Carbon::parse($tglKey),
                    'tanggal_key' => $tglKey,
                    'jumlah_transaksi' => $items->count(),
                    'masuk' => round($masuk, 2),
                    'keluar' => round($keluar, 2),
                    'selisih' => round($masuk - $keluar, 2),
                    'saldo_akhir' => round((float) $items->last()['saldo_berjalan'], 2),
                ];
            })
            ->values();

        return [
            'mode' => $mode === 'bulanan' ? 'bulanan' : 'harian',
            'saldo_awal' => round($saldoAwal, 2),
            'total_masuk' => round($totalMasuk, 2),
            'total_keluar' => round($totalKeluar, 2),
            'selisih' => round($totalMasuk - $totalKeluar, 2),
            'saldo_akhir' => round($saldoAwal + $totalMasuk - $totalKeluar, 2),
            'transactions' => $transactions,
            'rekap_bulanan' => $rekapBulanan,
            'rekap_harian' => $rekapHarian,
            'kas_umum_disertakan' => ! $kelasId && in_array($statusFilter, ['aktif', 'semua'], true),
        ];
    }

    /**
     * Rekap Pembayaran & Tunggakan per Kelas.
     */
    public function getRekapPerKelas(
        ?string $tanggalDari = null,
        ?string $tanggalSampai = null,
        ?int $kelasId = null,
        ?string $statusTagihan = null,
    ): array {
        $statusTagihan = in_array($statusTagihan, ['belum', 'cicil', 'lunas', 'menunggak'], true)
            ? $statusTagihan
            : 'semua';

        $kelasList = Kelas::with('tahunAjaran')
            ->when($kelasId, fn ($q) => $q->whereKey($kelasId))
            ->orderBy('nama_kelas')
            ->get();

        $siswaByKelas = Siswa::query()
            ->where('status', 'aktif')
            ->when($kelasId, fn ($q) => $q->where('kelas_id', $kelasId))
            ->get(['id', 'kelas_id'])
            ->groupBy('kelas_id');

        $allSiswaIds = $siswaByKelas->flatten()->pluck('id');

        $tagihanQuery = TagihanSiswa::query()
            ->whereIn('siswa_id', $allSiswaIds)
            ->when($statusTagihan !== 'semua', function ($q) use ($statusTagihan) {
                if ($statusTagihan === 'menunggak') {
                    $q->whereIn('status', ['belum', 'cicil']);
                } else {
                    $q->where('status', $statusTagihan);
                }
            })
            ->get(['id', 'siswa_id', 'nominal_tagihan', 'total_terbayar', 'status']);

        $siswaKelasMap = $siswaByKelas->flatten()->pluck('kelas_id', 'id');
        $tagihanByKelas = $tagihanQuery->groupBy(fn ($t) => $siswaKelasMap->get($t->siswa_id));

        $pembayaranPeriodeQuery = Pembayaran::query()
            ->whereIn('siswa_id', $allSiswaIds)
            ->where('status_pembatalan', '!=', 'dibatalkan')
            ->when($tanggalDari, fn ($q) => $q->whereDate('tanggal_bayar', '>=', $tanggalDari))
            ->when($tanggalSampai, fn ($q) => $q->whereDate('tanggal_bayar', '<=', $tanggalSampai))
            ->get(['siswa_id', 'nominal_bayar']);

        $pembayaranPeriodeByKelas = $pembayaranPeriodeQuery->groupBy(fn ($p) => $siswaKelasMap->get($p->siswa_id));

        $rows = $kelasList->map(function (Kelas $kelas) use ($siswaByKelas, $tagihanByKelas, $pembayaranPeriodeByKelas) {
            $jumlahSiswa = ($siswaByKelas->get($kelas->id) ?? collect())->count();
            $tagihanItems = $tagihanByKelas->get($kelas->id) ?? collect();
            $bayarPeriodeItems = $pembayaranPeriodeByKelas->get($kelas->id) ?? collect();

            $totalTagihan = (float) $tagihanItems->sum('nominal_tagihan');
            $totalTerbayar = (float) $tagihanItems->sum('total_terbayar');
            $totalTunggakan = max(0, round($totalTagihan - $totalTerbayar, 2));
            $pembayaranPeriode = (float) $bayarPeriodeItems->sum('nominal_bayar');
            $persenLunas = $totalTagihan > 0 ? round(($totalTerbayar / $totalTagihan) * 100, 1) : 0.0;

            return [
                'kelas_id' => $kelas->id,
                'nama_kelas' => $kelas->nama_kelas,
                'jurusan' => $kelas->jurusan ?? '-',
                'tahun_ajaran' => $kelas->tahunAjaran?->nama_tahun ?? '-',
                'jumlah_siswa' => $jumlahSiswa,
                'tagihan_lunas' => $tagihanItems->where('status', 'lunas')->count(),
                'tagihan_cicil' => $tagihanItems->where('status', 'cicil')->count(),
                'tagihan_belum' => $tagihanItems->where('status', 'belum')->count(),
                'total_tagihan' => round($totalTagihan, 2),
                'total_terbayar' => round($totalTerbayar, 2),
                'pembayaran_periode' => round($pembayaranPeriode, 2),
                'total_tunggakan' => $totalTunggakan,
                'persen_lunas' => min(100.0, $persenLunas),
            ];
        });

        $totals = [
            'jumlah_siswa' => (int) $rows->sum('jumlah_siswa'),
            'tagihan_lunas' => (int) $rows->sum('tagihan_lunas'),
            'tagihan_cicil' => (int) $rows->sum('tagihan_cicil'),
            'tagihan_belum' => (int) $rows->sum('tagihan_belum'),
            'total_tagihan' => round((float) $rows->sum('total_tagihan'), 2),
            'total_terbayar' => round((float) $rows->sum('total_terbayar'), 2),
            'pembayaran_periode' => round((float) $rows->sum('pembayaran_periode'), 2),
            'total_tunggakan' => round((float) $rows->sum('total_tunggakan'), 2),
        ];
        $totals['persen_lunas'] = $totals['total_tagihan'] > 0
            ? min(100.0, round(($totals['total_terbayar'] / $totals['total_tagihan']) * 100, 1))
            : 0.0;

        return [
            'rows' => $rows,
            'totals' => $totals,
        ];
    }

    /**
     * Data profil sekolah & logo base64 untuk cetak PDF laporan resmi.
     */
    public function getProfilSekolahPdf(): array
    {
        return [
            'nama_sekolah' => Setting::getValue('nama_sekolah', config('app.name')),
            'npsn' => Setting::getValue('npsn', ''),
            'alamat_sekolah' => Setting::getValue('alamat_sekolah', ''),
            'telepon_sekolah' => Setting::getValue('telepon_sekolah', ''),
            'email_sekolah' => Setting::getValue('email_sekolah', ''),
            'website_sekolah' => Setting::getValue('website_sekolah', ''),
            'nama_kepala_sekolah' => Setting::getValue('nama_kepala_sekolah', ''),
            'nip_kepala_sekolah' => Setting::getValue('nip_kepala_sekolah', ''),
            'nama_bendahara' => Setting::getValue('nama_bendahara', ''),
            'nip_bendahara' => Setting::getValue('nip_bendahara', ''),
            'tahun_ajaran_aktif' => TahunAjaran::active()->value('nama_tahun') ?? '-',
            'logo_data_uri' => $this->resolveLogoDataUri(Setting::getValue('logo_sekolah')),
        ];
    }

    /**
     * Sanitasi sel CSV untuk mencegah formula injection di spreadsheet.
     */
    public static function safeCsvCell(mixed $value): string
    {
        $str = (string) ($value ?? '');
        if ($str !== '' && ! is_numeric($str) && in_array($str[0], ['=', '+', '@', "\t", "\r"], true)) {
            return "'" . $str;
        }

        return $str;
    }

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
