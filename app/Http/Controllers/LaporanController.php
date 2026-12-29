<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Services\LaporanKeuanganService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function arusKas(Request $request, LaporanKeuanganService $service): View
    {
        $filters = $this->extractFilters($request, defaultStatus: 'aktif', defaultMode: 'harian');

        $laporan = $service->getArusKas(
            tanggalDari: $filters['tanggal_dari'],
            tanggalSampai: $filters['tanggal_sampai'],
            kelasId: $filters['kelas_id'],
            statusFilter: $filters['status'],
            mode: $filters['mode'],
        );

        $kelasList = Kelas::with('tahunAjaran')->orderBy('nama_kelas')->get();

        return view('keuangan.laporan.arus-kas', compact('laporan', 'filters', 'kelasList'));
    }

    public function arusKasPdf(Request $request, LaporanKeuanganService $service): Response
    {
        $filters = $this->extractFilters($request, defaultStatus: 'aktif', defaultMode: 'harian');

        $laporan = $service->getArusKas(
            tanggalDari: $filters['tanggal_dari'],
            tanggalSampai: $filters['tanggal_sampai'],
            kelasId: $filters['kelas_id'],
            statusFilter: $filters['status'],
            mode: $filters['mode'],
        );

        $profilSekolah = $service->getProfilSekolahPdf();
        $kelasTerpilih = $filters['kelas_id'] ? Kelas::find($filters['kelas_id'])?->nama_kelas : null;

        $pdf = Pdf::loadView('keuangan.laporan.pdf-arus-kas', [
            'laporan' => $laporan,
            'filters' => $filters,
            'profilSekolah' => $profilSekolah,
            'kelasTerpilih' => $kelasTerpilih,
        ])
            ->setPaper('a4', 'landscape')
            ->setOption('isRemoteEnabled', false)
            ->setOption('defaultFont', 'DejaVu Sans');

        $filename = 'Laporan-Arus-Kas-' . ($filters['mode']) . '-' . now()->format('Ymd-His') . '.pdf';

        return $pdf->stream($filename);
    }

    public function arusKasCsv(Request $request, LaporanKeuanganService $service): StreamedResponse
    {
        $filters = $this->extractFilters($request, defaultStatus: 'aktif', defaultMode: 'harian');

        $laporan = $service->getArusKas(
            tanggalDari: $filters['tanggal_dari'],
            tanggalSampai: $filters['tanggal_sampai'],
            kelasId: $filters['kelas_id'],
            statusFilter: $filters['status'],
            mode: $filters['mode'],
        );

        $filename = 'Laporan-Arus-Kas-' . $filters['mode'] . '-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($laporan) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM agar Microsoft Excel menampilkan huruf & karakter dengan benar
            fwrite($out, "\xEF\xBB\xBF");

            if ($laporan['mode'] === 'bulanan') {
                fputcsv($out, ['Bulan', 'Jumlah Transaksi', 'Total Masuk (Rp)', 'Total Keluar (Rp)', 'Selisih (Rp)', 'Saldo Akhir (Rp)']);
                foreach ($laporan['rekap_bulanan'] as $row) {
                    fputcsv($out, [
                        LaporanKeuanganService::safeCsvCell($row['bulan_label']),
                        $row['jumlah_transaksi'],
                        $row['masuk'],
                        $row['keluar'],
                        $row['selisih'],
                        $row['saldo_akhir'],
                    ]);
                }
                fputcsv($out, ['TOTAL', $laporan['transactions']->count(), $laporan['total_masuk'], $laporan['total_keluar'], $laporan['selisih'], $laporan['saldo_akhir']]);
            } else {
                fputcsv($out, ['Tanggal', 'Kode Transaksi', 'Sumber', 'Kategori', 'Uraian', 'Petugas', 'Status', 'Masuk (Rp)', 'Keluar (Rp)', 'Saldo Berjalan (Rp)']);
                fputcsv($out, [$laporan['saldo_awal'] != 0 ? 'Saldo Awal' : 'Saldo Awal Periode', '', '', '', '', '', '', '', '', $laporan['saldo_awal']]);
                foreach ($laporan['transactions'] as $row) {
                    fputcsv($out, [
                        $row['tanggal']->format('Y-m-d'),
                        LaporanKeuanganService::safeCsvCell($row['kode']),
                        LaporanKeuanganService::safeCsvCell($row['sumber']),
                        LaporanKeuanganService::safeCsvCell($row['kategori']),
                        LaporanKeuanganService::safeCsvCell($row['uraian']),
                        LaporanKeuanganService::safeCsvCell($row['petugas']),
                        $row['status'],
                        $row['masuk'],
                        $row['keluar'],
                        $row['saldo_berjalan'],
                    ]);
                }
                fputcsv($out, ['', '', '', '', 'TOTAL PERIODE', '', '', $laporan['total_masuk'], $laporan['total_keluar'], $laporan['saldo_akhir']]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function rekapKelas(Request $request, LaporanKeuanganService $service): View
    {
        $filters = $this->extractFilters($request, defaultStatus: 'semua', defaultMode: 'harian');

        $laporan = $service->getRekapPerKelas(
            tanggalDari: $filters['tanggal_dari'],
            tanggalSampai: $filters['tanggal_sampai'],
            kelasId: $filters['kelas_id'],
            statusTagihan: $filters['status'],
        );

        $kelasList = Kelas::with('tahunAjaran')->orderBy('nama_kelas')->get();

        return view('keuangan.laporan.rekap-kelas', compact('laporan', 'filters', 'kelasList'));
    }

    public function rekapKelasPdf(Request $request, LaporanKeuanganService $service): Response
    {
        $filters = $this->extractFilters($request, defaultStatus: 'semua', defaultMode: 'harian');

        $laporan = $service->getRekapPerKelas(
            tanggalDari: $filters['tanggal_dari'],
            tanggalSampai: $filters['tanggal_sampai'],
            kelasId: $filters['kelas_id'],
            statusTagihan: $filters['status'],
        );

        $profilSekolah = $service->getProfilSekolahPdf();
        $kelasTerpilih = $filters['kelas_id'] ? Kelas::find($filters['kelas_id'])?->nama_kelas : null;

        $pdf = Pdf::loadView('keuangan.laporan.pdf-rekap-kelas', [
            'laporan' => $laporan,
            'filters' => $filters,
            'profilSekolah' => $profilSekolah,
            'kelasTerpilih' => $kelasTerpilih,
        ])
            ->setPaper('a4', 'landscape')
            ->setOption('isRemoteEnabled', false)
            ->setOption('defaultFont', 'DejaVu Sans');

        $filename = 'Rekap-Pembayaran-Tunggakan-Kelas-' . now()->format('Ymd-His') . '.pdf';

        return $pdf->stream($filename);
    }

    public function rekapKelasCsv(Request $request, LaporanKeuanganService $service): StreamedResponse
    {
        $filters = $this->extractFilters($request, defaultStatus: 'semua', defaultMode: 'harian');

        $laporan = $service->getRekapPerKelas(
            tanggalDari: $filters['tanggal_dari'],
            tanggalSampai: $filters['tanggal_sampai'],
            kelasId: $filters['kelas_id'],
            statusTagihan: $filters['status'],
        );

        $filename = 'Rekap-Pembayaran-Tunggakan-Kelas-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($laporan) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Kelas',
                'Jurusan',
                'Tahun Ajaran',
                'Siswa Aktif',
                'Tagihan Lunas',
                'Tagihan Cicil',
                'Tagihan Belum',
                'Total Tagihan (Rp)',
                'Total Terbayar (Rp)',
                'Pembayaran Periode (Rp)',
                'Total Tunggakan (Rp)',
                'Persentase Lunas (%)',
            ]);

            foreach ($laporan['rows'] as $row) {
                fputcsv($out, [
                    LaporanKeuanganService::safeCsvCell($row['nama_kelas']),
                    LaporanKeuanganService::safeCsvCell($row['jurusan']),
                    LaporanKeuanganService::safeCsvCell($row['tahun_ajaran']),
                    $row['jumlah_siswa'],
                    $row['tagihan_lunas'],
                    $row['tagihan_cicil'],
                    $row['tagihan_belum'],
                    $row['total_tagihan'],
                    $row['total_terbayar'],
                    $row['pembayaran_periode'],
                    $row['total_tunggakan'],
                    $row['persen_lunas'],
                ]);
            }

            $t = $laporan['totals'];
            fputcsv($out, [
                'TOTAL KESELURUHAN',
                '',
                '',
                $t['jumlah_siswa'],
                $t['tagihan_lunas'],
                $t['tagihan_cicil'],
                $t['tagihan_belum'],
                $t['total_tagihan'],
                $t['total_terbayar'],
                $t['pembayaran_periode'],
                $t['total_tunggakan'],
                $t['persen_lunas'],
            ]);

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function extractFilters(Request $request, string $defaultStatus, string $defaultMode): array
    {
        $tanggalDari = $request->query('tanggal_dari');
        $tanggalSampai = $request->query('tanggal_sampai');
        $kelasId = $request->filled('kelas_id') ? (int) $request->query('kelas_id') : null;
        $status = (string) $request->query('status', $defaultStatus);
        $mode = (string) $request->query('mode', $defaultMode);

        return [
            'tanggal_dari' => filled($tanggalDari) ? $tanggalDari : now()->startOfMonth()->toDateString(),
            'tanggal_sampai' => filled($tanggalSampai) ? $tanggalSampai : now()->toDateString(),
            'kelas_id' => $kelasId > 0 ? $kelasId : null,
            'status' => $status,
            'mode' => $mode === 'bulanan' ? 'bulanan' : 'harian',
        ];
    }
}
