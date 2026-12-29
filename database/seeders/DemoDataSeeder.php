<?php

namespace Database\Seeders;

use App\Models\KasUmum;
use App\Models\Kelas;
use App\Models\Pembayaran;
use App\Models\PosPembayaran;
use App\Models\Siswa;
use App\Models\TagihanSiswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class DemoDataSeeder extends Seeder
{
    /**
     * Isi data uji coba realistis (TA, Kelas, Siswa, Pos, Tagihan, contoh Pembayaran & Kas Umum).
     * Aman dijalankan berulang kali (idempotent).
     */
    public function run(): void
    {
        $tahunAjaran = TahunAjaran::firstOrCreate(
            ['nama_tahun' => '2026/2027'],
            ['is_active' => true],
        );

        if (! TahunAjaran::where('is_active', true)->exists()) {
            $tahunAjaran->update(['is_active' => true]);
        }

        $kelasRpl = Kelas::firstOrCreate(
            ['tahun_ajaran_id' => $tahunAjaran->id, 'nama_kelas' => 'X RPL 1'],
            ['jurusan' => 'Rekayasa Perangkat Lunak'],
        );
        $kelasTkj = Kelas::firstOrCreate(
            ['tahun_ajaran_id' => $tahunAjaran->id, 'nama_kelas' => 'XI TKJ 1'],
            ['jurusan' => 'Teknik Komputer & Jaringan'],
        );
        $kelasAkl = Kelas::firstOrCreate(
            ['tahun_ajaran_id' => $tahunAjaran->id, 'nama_kelas' => 'XII AKL 1'],
            ['jurusan' => 'Akuntansi & Keuangan Lembaga'],
        );

        $siswaList = [
            ['nis' => '2026001', 'nama_lengkap' => 'Ahmad Fauzi', 'kelas_id' => $kelasRpl->id, 'nama_wali' => 'Bapak Fauzi', 'no_hp_wali' => '081234567801'],
            ['nis' => '2026002', 'nama_lengkap' => 'Siti Rahmawati', 'kelas_id' => $kelasRpl->id, 'nama_wali' => 'Ibu Rahma', 'no_hp_wali' => '081234567802'],
            ['nis' => '2026003', 'nama_lengkap' => 'Budi Pratama', 'kelas_id' => $kelasTkj->id, 'nama_wali' => 'Bapak Hendra', 'no_hp_wali' => '081234567803'],
            ['nis' => '2026004', 'nama_lengkap' => 'Dewi Lestari', 'kelas_id' => $kelasTkj->id, 'nama_wali' => 'Ibu Sri', 'no_hp_wali' => '081234567804'],
            ['nis' => '2026005', 'nama_lengkap' => 'Rizky Ramadhan', 'kelas_id' => $kelasAkl->id, 'nama_wali' => 'Bapak Joko', 'no_hp_wali' => '081234567805'],
            ['nis' => '2026006', 'nama_lengkap' => 'Nabila Putri', 'kelas_id' => $kelasAkl->id, 'nama_wali' => 'Ibu Ani', 'no_hp_wali' => '081234567806'],
        ];

        $siswaModels = [];
        foreach ($siswaList as $data) {
            $siswaModels[$data['nis']] = Siswa::firstOrCreate(
                ['nis' => $data['nis']],
                [
                    'kelas_id' => $data['kelas_id'],
                    'nama_lengkap' => $data['nama_lengkap'],
                    'nama_wali' => $data['nama_wali'],
                    'no_hp_wali' => $data['no_hp_wali'],
                    'status' => 'aktif',
                ],
            );
        }

        $posSpp = PosPembayaran::firstOrCreate(
            ['nama_pos' => 'SPP Bulanan'],
            ['tipe' => 'bulanan', 'nominal_default' => 250000],
        );
        $posGedung = PosPembayaran::firstOrCreate(
            ['nama_pos' => 'Uang Gedung'],
            ['tipe' => 'bebas', 'nominal_default' => 1500000],
        );

        // Buat tagihan SPP Juli–Desember 2026 & Uang Gedung untuk seluruh siswa uji coba
        foreach ($siswaModels as $siswa) {
            foreach ([7, 8, 9, 10, 11, 12] as $bulan) {
                TagihanSiswa::firstOrCreate(
                    [
                        'siswa_id' => $siswa->id,
                        'pos_pembayaran_id' => $posSpp->id,
                        'bulan' => $bulan,
                        'tahun' => 2026,
                    ],
                    [
                        'nominal_tagihan' => 250000,
                        'total_terbayar' => 0,
                        'status' => 'belum',
                    ],
                );
            }

            TagihanSiswa::firstOrCreate(
                [
                    'siswa_id' => $siswa->id,
                    'pos_pembayaran_id' => $posGedung->id,
                    'bulan' => null,
                    'tahun' => 2026,
                ],
                [
                    'nominal_tagihan' => 1500000,
                    'total_terbayar' => 0,
                    'status' => 'belum',
                ],
            );
        }

        $tu = User::where('email', 'tu@sekolah.test')->first() ?? User::first();
        $bendahara = User::where('email', 'bendahara@sekolah.test')->first() ?? User::first();

        if (! $tu || ! $bendahara) {
            return;
        }

        // Contoh pembayaran siswa agar dasbor, grafik 6 bulan, & laporan langsung berisi data
        $seedPayments = [
            ['kode' => 'KWT/2026/07/0001', 'nis' => '2026001', 'pos' => $posSpp, 'bulan' => 7, 'nominal' => 250000, 'tanggal' => '2026-07-12', 'metode' => 'tunai'],
            ['kode' => 'KWT/2026/08/0001', 'nis' => '2026001', 'pos' => $posSpp, 'bulan' => 8, 'nominal' => 250000, 'tanggal' => '2026-08-10', 'metode' => 'transfer'],
            ['kode' => 'KWT/2026/09/0001', 'nis' => '2026001', 'pos' => $posSpp, 'bulan' => 9, 'nominal' => 250000, 'tanggal' => '2026-09-14', 'metode' => 'tunai'],
            ['kode' => 'KWT/2026/10/0001', 'nis' => '2026002', 'pos' => $posGedung, 'bulan' => null, 'nominal' => 750000, 'tanggal' => '2026-10-08', 'metode' => 'transfer'],
            ['kode' => 'KWT/2026/11/0001', 'nis' => '2026003', 'pos' => $posSpp, 'bulan' => 7, 'nominal' => 250000, 'tanggal' => '2026-11-11', 'metode' => 'tunai'],
            ['kode' => 'KWT/2026/12/0001', 'nis' => '2026005', 'pos' => $posSpp, 'bulan' => 7, 'nominal' => 250000, 'tanggal' => '2026-12-05', 'metode' => 'tunai'],
            ['kode' => 'KWT/2026/12/0002', 'nis' => '2026006', 'pos' => $posGedung, 'bulan' => null, 'nominal' => 1500000, 'tanggal' => '2026-12-20', 'metode' => 'transfer'],
        ];

        foreach ($seedPayments as $p) {
            if (Pembayaran::withTrashed()->where('kode_kuitansi', $p['kode'])->exists()) {
                continue;
            }

            $siswa = $siswaModels[$p['nis']];
            $tagihan = TagihanSiswa::where('siswa_id', $siswa->id)
                ->where('pos_pembayaran_id', $p['pos']->id)
                ->where('tahun', 2026)
                ->when($p['bulan'] === null, fn ($q) => $q->whereNull('bulan'), fn ($q) => $q->where('bulan', $p['bulan']))
                ->first();

            if (! $tagihan) {
                continue;
            }

            Pembayaran::create([
                'kode_kuitansi' => $p['kode'],
                'user_id' => $tu->id,
                'siswa_id' => $siswa->id,
                'tagihan_siswa_id' => $tagihan->id,
                'nominal_bayar' => $p['nominal'],
                'tanggal_bayar' => $p['tanggal'],
                'metode' => $p['metode'],
                'keterangan' => 'Data uji coba',
                'status_pembatalan' => 'aktif',
            ]);

            $totalTerbayar = (float) Pembayaran::where('tagihan_siswa_id', $tagihan->id)
                ->where('status_pembatalan', '!=', 'dibatalkan')
                ->sum('nominal_bayar');

            $tagihan->update([
                'total_terbayar' => $totalTerbayar,
                'status' => $totalTerbayar >= (float) $tagihan->nominal_tagihan ? 'lunas' : ($totalTerbayar > 0 ? 'cicil' : 'belum'),
            ]);
        }

        // Contoh Kas Umum non-siswa agar Dasbor Analitik & Laporan Arus Kas langsung terisi
        $seedKas = [
            ['kode' => 'KM/2026/08/0001', 'tipe' => 'masuk', 'kategori' => 'Dana BOS', 'nominal' => 15000000, 'tanggal' => '2026-08-05', 'ket' => 'Pencairan Dana BOS Tahap 2 (Contoh)'],
            ['kode' => 'KK/2026/09/0001', 'tipe' => 'keluar', 'kategori' => 'Listrik, Air & Internet', 'nominal' => 1850000, 'tanggal' => '2026-09-18', 'ket' => 'Tagihan utilitas sekolah September (Contoh)'],
            ['kode' => 'KK/2026/10/0001', 'tipe' => 'keluar', 'kategori' => 'Gaji & Honor', 'nominal' => 4500000, 'tanggal' => '2026-10-25', 'ket' => 'Honor guru tidak tetap Oktober (Contoh)'],
            ['kode' => 'KK/2026/11/0001', 'tipe' => 'keluar', 'kategori' => 'ATK & Fotokopi', 'nominal' => 950000, 'tanggal' => '2026-11-15', 'ket' => 'Kebutuhan ujian semester (Contoh)'],
            ['kode' => 'KM/2026/12/0001', 'tipe' => 'masuk', 'kategori' => 'Sumbangan / Komite', 'nominal' => 2500000, 'tanggal' => '2026-12-03', 'ket' => 'Dukungan kegiatan sekolah (Contoh)'],
            ['kode' => 'KK/2026/12/0001', 'tipe' => 'keluar', 'kategori' => 'Operasional Sekolah', 'nominal' => 2200000, 'tanggal' => '2026-12-19', 'ket' => 'Operasional & pemeliharaan Desember (Contoh)'],
        ];

        foreach ($seedKas as $k) {
            KasUmum::withTrashed()->firstOrCreate(
                ['kode_transaksi' => $k['kode']],
                [
                    'user_id' => $bendahara->id,
                    'tipe' => $k['tipe'],
                    'kategori' => $k['kategori'],
                    'nominal' => $k['nominal'],
                    'tanggal' => $k['tanggal'],
                    'keterangan' => $k['ket'],
                ],
            );
        }

        // Buat role siswa & 2 akun login portal siswa untuk uji coba
        Role::firstOrCreate(['name' => 'siswa', 'guard_name' => 'web']);

        $studentAccounts = [
            ['nis' => '2026001', 'email' => 'ahmad.fauzi@siswa.test', 'name' => 'Ahmad Fauzi'],
            ['nis' => '2026002', 'email' => 'siti.rahmawati@siswa.test', 'name' => 'Siti Rahmawati'],
        ];

        foreach ($studentAccounts as $acc) {
            $siswa = $siswaModels[$acc['nis']] ?? null;
            if (! $siswa) {
                continue;
            }

            $studentUser = User::updateOrCreate(
                ['email' => $acc['email']],
                [
                    'name' => $acc['name'],
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                ],
            );
            $studentUser->syncRoles(['siswa']);

            if (! $siswa->user_id) {
                $siswa->update(['user_id' => $studentUser->id]);
            }
        }
    }
}
