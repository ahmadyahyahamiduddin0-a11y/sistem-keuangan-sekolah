<?php

namespace App\Support;

class FormatHelper
{
    public const NAMA_BULAN = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    /**
     * Urutan 12 bulan standar tahun ajaran Indonesia (Juli -> Juni).
     */
    public const URUTAN_TAHUN_AJARAN = [7, 8, 9, 10, 11, 12, 1, 2, 3, 4, 5, 6];

    public static function rupiah(float|int|string|null $nominal): string
    {
        return 'Rp ' . number_format((float) ($nominal ?? 0), 0, ',', '.');
    }

    public static function namaBulan(?int $bulan): string
    {
        if ($bulan === null) {
            return '-';
        }

        return self::NAMA_BULAN[$bulan] ?? '-';
    }

    public static function labelRole(string $role): string
    {
        return match ($role) {
            'super_admin' => 'Super Admin',
            'tata_usaha' => 'Tata Usaha',
            'bendahara' => 'Bendahara',
            'kepala_sekolah' => 'Kepala Sekolah',
            'siswa' => 'Siswa / Wali',
            default => ucwords(str_replace('_', ' ', $role)),
        };
    }

    public static function terbilang(float|int|string $angka): string
    {
        $nilai = (int) floor(abs((float) $angka));
        if ($nilai === 0) {
            return 'Nol Rupiah';
        }

        return trim(self::terbilangKata($nilai)) . ' Rupiah';
    }

    private static function terbilangKata(int $angka): string
    {
        $huruf = [
            '', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan',
            'Sepuluh', 'Sebelas',
        ];

        if ($angka < 12) {
            return $huruf[$angka];
        }
        if ($angka < 20) {
            return self::terbilangKata($angka - 10) . ' Belas';
        }
        if ($angka < 100) {
            return self::terbilangKata(intdiv($angka, 10)) . ' Puluh ' . self::terbilangKata($angka % 10);
        }
        if ($angka < 200) {
            return 'Seratus ' . self::terbilangKata($angka - 100);
        }
        if ($angka < 1000) {
            return self::terbilangKata(intdiv($angka, 100)) . ' Ratus ' . self::terbilangKata($angka % 100);
        }
        if ($angka < 2000) {
            return 'Seribu ' . self::terbilangKata($angka - 1000);
        }
        if ($angka < 1000000) {
            return self::terbilangKata(intdiv($angka, 1000)) . ' Ribu ' . self::terbilangKata($angka % 1000);
        }
        if ($angka < 1000000000) {
            return self::terbilangKata(intdiv($angka, 1000000)) . ' Juta ' . self::terbilangKata($angka % 1000000);
        }
        if ($angka < 1000000000000) {
            return self::terbilangKata(intdiv($angka, 1000000000)) . ' Miliar ' . self::terbilangKata($angka % 1000000000);
        }

        return self::terbilangKata(intdiv($angka, 1000000000000)) . ' Triliun ' . self::terbilangKata($angka % 1000000000000);
    }
}
