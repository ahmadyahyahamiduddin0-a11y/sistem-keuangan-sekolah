<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Models\Siswa;
use App\Models\TagihanSiswa;
use App\Services\KuitansiService;
use App\Services\LaporanKeuanganService;
use App\Support\FormatHelper;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PortalSiswaController extends Controller
{
    public function index(Request $request): View
    {
        /** @var Siswa|null $siswa */
        $siswa = Siswa::with(['kelas.tahunAjaran'])
            ->where('user_id', $request->user()->id)
            ->first();

        if (! $siswa) {
            return view('portal-siswa.unlinked');
        }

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
            'jumlah_lunas' => $semuaTagihan->where('status', 'lunas')->count(),
            'jumlah_belum_lunas' => $semuaTagihan->whereIn('status', ['belum', 'cicil'])->count(),
        ];

        $riwayatKuitansi = Pembayaran::with(['tagihanSiswa.posPembayaran'])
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
                    'status_pembatalan' => $first->status_pembatalan,
                ];
            })
            ->values();

        return view('portal-siswa.index', compact(
            'siswa',
            'tagihanBulanan',
            'tagihanBebas',
            'ringkasan',
            'riwayatKuitansi',
        ));
    }

    public function show(Request $request, string $kodeUrl, KuitansiService $kuitansiService): View
    {
        $siswa = Siswa::where('user_id', $request->user()->id)->first();
        abort_if($siswa === null, 403, 'Akun Anda belum terhubung ke data siswa.');

        $kodeKuitansi = $kuitansiService->resolveKodeFromUrl($kodeUrl);
        $kuitansi = $kuitansiService->summarizeKuitansi($kodeKuitansi);

        abort_if($kuitansi === null, 404, 'Kuitansi tidak ditemukan.');
        abort_unless((int) $kuitansi['siswa']?->id === (int) $siswa->id, 403, 'Anda tidak berhak melihat kuitansi siswa lain.');

        return view('portal-siswa.show', compact('kuitansi', 'siswa'));
    }

    public function cetakPdf(
        Request $request,
        string $kodeUrl,
        KuitansiService $kuitansiService,
        LaporanKeuanganService $laporanService,
    ): Response {
        $siswa = Siswa::where('user_id', $request->user()->id)->first();
        abort_if($siswa === null, 403, 'Akun Anda belum terhubung ke data siswa.');

        $kodeKuitansi = $kuitansiService->resolveKodeFromUrl($kodeUrl);
        $kuitansi = $kuitansiService->summarizeKuitansi($kodeKuitansi);

        abort_if($kuitansi === null, 404, 'Kuitansi tidak ditemukan.');
        abort_unless((int) $kuitansi['siswa']?->id === (int) $siswa->id, 403, 'Anda tidak berhak mengunduh kuitansi siswa lain.');

        $profil = $laporanService->getProfilSekolahPdf();
        $terbilang = FormatHelper::terbilang($kuitansi['total_nominal']);

        $pdf = Pdf::loadView('keuangan.pembayaran.pdf', [
            'kuitansi' => $kuitansi,
            'profilSekolah' => $profil,
            'logoDataUri' => $profil['logo_data_uri'],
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
}
