<?php

namespace App\Services;

use App\Models\Pembayaran;
use App\Models\Setting;
use App\Models\TagihanSiswa;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class KuitansiService
{
    /**
     * Generate nomor kuitansi unik berformat PREFIX/YYYY/MM/XXXX (default: KWT/YYYY/MM/XXXX).
     * Harus dipanggil di dalam DB::transaction agar penguncian baris bekerja optimal.
     */
    public function generateKode(?CarbonInterface $tanggal = null): string
    {
        $tanggal = $tanggal ?? now();

        $rawPrefix = (string) Setting::getValue('prefix_kuitansi', 'KWT');
        $prefix = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $rawPrefix) ?: 'KWT');

        $year = $tanggal->format('Y');
        $month = $tanggal->format('m');
        $base = "{$prefix}/{$year}/{$month}/";

        $existingCodes = Pembayaran::withTrashed()
            ->where('kode_kuitansi', 'like', $base . '%')
            ->lockForUpdate()
            ->pluck('kode_kuitansi')
            ->unique();

        $maxSequence = 0;
        foreach ($existingCodes as $code) {
            if (str_starts_with($code, $base)) {
                $suffix = substr($code, strlen($base));
                if (ctype_digit($suffix)) {
                    $num = (int) $suffix;
                    if ($num > $maxSequence) {
                        $maxSequence = $num;
                    }
                }
            }
        }

        $nextSequence = $maxSequence + 1;

        return $base . str_pad((string) $nextSequence, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Hitung ulang total_terbayar dan status pada tabel tagihan_siswa
     * berdasarkan seluruh pembayaran aktif/pengajuan_batal yang tidak dibatalkan.
     */
    public function recalculateTagihan(TagihanSiswa $tagihan): TagihanSiswa
    {
        $locked = TagihanSiswa::whereKey($tagihan->id)->lockForUpdate()->firstOrFail();

        $totalTerbayar = (float) Pembayaran::query()
            ->where('tagihan_siswa_id', $locked->id)
            ->where('status_pembatalan', '!=', 'dibatalkan')
            ->sum('nominal_bayar');

        $nominalTagihan = (float) $locked->nominal_tagihan;

        if ($totalTerbayar <= 0.0) {
            $status = 'belum';
            $totalTerbayar = 0.0;
        } elseif ($totalTerbayar + 0.009 >= $nominalTagihan) {
            $status = 'lunas';
        } else {
            $status = 'cicil';
        }

        $locked->update([
            'total_terbayar' => round($totalTerbayar, 2),
            'status' => $status,
        ]);

        return $locked->fresh();
    }

    /**
     * Ambil ringkasan kuitansi dari sekumpulan baris pembayaran yang berbagi kode_kuitansi.
     */
    public function summarizeKuitansi(string $kodeKuitansi): ?array
    {
        $items = Pembayaran::with([
            'siswa.kelas.tahunAjaran',
            'tagihanSiswa.posPembayaran',
            'user',
            'pengajuBatal',
            'penyetujuBatal',
        ])
            ->where('kode_kuitansi', $kodeKuitansi)
            ->orderBy('id')
            ->get();

        if ($items->isEmpty()) {
            return null;
        }

        $first = $items->first();

        return [
            'kode_kuitansi' => $kodeKuitansi,
            'kode_url' => $first->kode_url,
            'items' => $items,
            'first' => $first,
            'siswa' => $first->siswa,
            'petugas' => $first->user,
            'tanggal_bayar' => $first->tanggal_bayar,
            'metode' => $first->metode,
            'keterangan' => $first->keterangan,
            'total_nominal' => (float) $items->sum('nominal_bayar'),
            'status_pembatalan' => $first->status_pembatalan,
            'alasan_pembatalan' => $first->alasan_pembatalan,
            'pengaju_batal' => $first->pengajuBatal,
            'diajukan_at' => $first->diajukan_at,
            'penyetuju_batal' => $first->penyetujuBatal,
            'disetujui_at' => $first->disetujui_at,
        ];
    }

    /**
     * Helper untuk memastikan kode_kuitansi aman dicari dan tidak kosong.
     */
    public function resolveKodeFromUrl(string $kodeUrl): string
    {
        return Pembayaran::decodeKodeUrl(trim($kodeUrl));
    }

    /**
     * Eksekusi pengecekan konsistensi dalam transaksi saat menyimpan pembayaran.
     */
    public function executeTransaction(callable $callback): mixed
    {
        return DB::transaction($callback);
    }
}
