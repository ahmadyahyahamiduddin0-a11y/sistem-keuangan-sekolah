<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Pembayaran;
use App\Models\PosPembayaran;
use App\Models\Siswa;
use App\Models\TagihanSiswa;
use App\Models\TahunAjaran;
use App\Services\LaporanKeuanganService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, LaporanKeuanganService $laporanService): View|RedirectResponse
    {
        if ($request->user()->hasRole('siswa')) {
            return redirect()->route('portal.siswa.index');
        }

        $tahunAktif = TahunAjaran::active()->first();
        $isExecutive = $request->user()->hasAnyRole(['super_admin', 'bendahara', 'kepala_sekolah']);

        $totalSiswaAktif = Siswa::aktif()->count();
        $totalKelas = $tahunAktif
            ? Kelas::where('tahun_ajaran_id', $tahunAktif->id)->count()
            : Kelas::count();
        $totalPosPembayaran = PosPembayaran::count();
        $totalTagihanBelumLunas = TagihanSiswa::whereIn('status', ['belum', 'cicil'])->count();
        $nominalPiutang = (float) TagihanSiswa::selectRaw('COALESCE(SUM(nominal_tagihan - total_terbayar), 0) as sisa')
            ->whereIn('status', ['belum', 'cicil'])
            ->value('sisa');

        $kelasSummary = Kelas::with('tahunAjaran')
            ->withCount(['siswa' => fn ($q) => $q->where('status', 'aktif')])
            ->when($tahunAktif, fn ($q) => $q->where('tahun_ajaran_id', $tahunAktif->id))
            ->orderBy('nama_kelas')
            ->take(6)
            ->get();

        $analytics = $isExecutive
            ? $laporanService->getDashboardAnalytics()
            : null;

        $transaksiTerbaru = $isExecutive
            ? $analytics['transaksi_terbaru']
            : $laporanService->getTransaksiTerbaru(5);

        $pembayaranHariIniTu = ! $isExecutive
            ? (float) Pembayaran::where('status_pembatalan', '!=', 'dibatalkan')
                ->whereDate('tanggal_bayar', now()->toDateString())
                ->sum('nominal_bayar')
            : 0.0;

        return view('dashboard', compact(
            'tahunAktif',
            'isExecutive',
            'totalSiswaAktif',
            'totalKelas',
            'totalPosPembayaran',
            'totalTagihanBelumLunas',
            'nominalPiutang',
            'kelasSummary',
            'analytics',
            'transaksiTerbaru',
            'pembayaranHariIniTu',
        ));
    }
}
