<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\PosPembayaran;
use App\Models\Siswa;
use App\Models\TagihanSiswa;
use App\Models\TahunAjaran;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $tahunAktif = TahunAjaran::active()->first();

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

        return view('dashboard', compact(
            'tahunAktif',
            'totalSiswaAktif',
            'totalKelas',
            'totalPosPembayaran',
            'totalTagihanBelumLunas',
            'nominalPiutang',
            'kelasSummary',
        ));
    }
}
