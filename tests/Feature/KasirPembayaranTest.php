<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\Pembayaran;
use App\Models\PosPembayaran;
use App\Models\Siswa;
use App\Models\TagihanSiswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Database\Seeders\RoleAndUserSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KasirPembayaranTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private User $tataUsaha;

    private User $bendahara;

    private User $kepsek;

    private Siswa $siswa;

    private Siswa $siswaLain;

    private TagihanSiswa $sppJuli;

    private TagihanSiswa $sppAgustus;

    private TagihanSiswa $uangGedung;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleAndUserSeeder::class, SettingSeeder::class]);

        $this->superAdmin = User::where('email', 'admin@sekolah.test')->firstOrFail();
        $this->tataUsaha = User::where('email', 'tu@sekolah.test')->firstOrFail();
        $this->bendahara = User::where('email', 'bendahara@sekolah.test')->firstOrFail();
        $this->kepsek = User::where('email', 'kepsek@sekolah.test')->firstOrFail();

        $ta = TahunAjaran::create(['nama_tahun' => '2026/2027', 'is_active' => true]);
        $kelas = Kelas::create(['tahun_ajaran_id' => $ta->id, 'nama_kelas' => 'X RPL 1', 'jurusan' => 'RPL']);

        $this->siswa = Siswa::create([
            'kelas_id' => $kelas->id,
            'nis' => '2026001',
            'nama_lengkap' => 'Ahmad Fauzi',
            'nama_wali' => 'Bapak Fauzi',
            'no_hp_wali' => '081234567890',
            'status' => 'aktif',
        ]);

        $this->siswaLain = Siswa::create([
            'kelas_id' => $kelas->id,
            'nis' => '2026002',
            'nama_lengkap' => 'Siti Rahmawati',
            'nama_wali' => 'Ibu Rahma',
            'no_hp_wali' => '081298765432',
            'status' => 'aktif',
        ]);

        $posSpp = PosPembayaran::create(['nama_pos' => 'SPP Bulanan', 'tipe' => 'bulanan', 'nominal_default' => 250000]);
        $posGedung = PosPembayaran::create(['nama_pos' => 'Uang Gedung', 'tipe' => 'bebas', 'nominal_default' => 1500000]);

        $this->sppJuli = TagihanSiswa::create([
            'siswa_id' => $this->siswa->id,
            'pos_pembayaran_id' => $posSpp->id,
            'bulan' => 7,
            'tahun' => 2026,
            'nominal_tagihan' => 250000,
            'total_terbayar' => 0,
            'status' => 'belum',
        ]);

        $this->sppAgustus = TagihanSiswa::create([
            'siswa_id' => $this->siswa->id,
            'pos_pembayaran_id' => $posSpp->id,
            'bulan' => 8,
            'tahun' => 2026,
            'nominal_tagihan' => 250000,
            'total_terbayar' => 0,
            'status' => 'belum',
        ]);

        $this->uangGedung = TagihanSiswa::create([
            'siswa_id' => $this->siswa->id,
            'pos_pembayaran_id' => $posGedung->id,
            'bulan' => null,
            'tahun' => 2026,
            'nominal_tagihan' => 1500000,
            'total_terbayar' => 0,
            'status' => 'belum',
        ]);
    }

    public function test_rbac_halaman_kasir_dan_riwayat(): void
    {
        // TU & Bendahara bisa akses halaman kasir & profil siswa
        $this->actingAs($this->tataUsaha)->get(route('kasir.index'))->assertOk();
        $this->actingAs($this->tataUsaha)->get(route('kasir.siswa', $this->siswa))->assertOk();
        $this->actingAs($this->bendahara)->get(route('kasir.index'))->assertOk();
        $this->actingAs($this->bendahara)->get(route('kasir.siswa', $this->siswa))->assertOk();

        // Kepala sekolah tidak boleh akses halaman kasir (hanya baca riwayat)
        $this->actingAs($this->kepsek)->get(route('kasir.index'))->assertForbidden();
        $this->actingAs($this->kepsek)->get(route('kasir.siswa', $this->siswa))->assertForbidden();
        $this->actingAs($this->kepsek)->post(route('kasir.store', $this->siswa), [])->assertForbidden();
        $this->actingAs($this->kepsek)->get(route('pembayaran.index'))->assertOk();
    }

    public function test_pencarian_cepat_siswa_berdasarkan_nis_dan_nama(): void
    {
        // Pencarian HTML
        $this->actingAs($this->tataUsaha)
            ->get(route('kasir.index', ['q' => '2026001']))
            ->assertOk()
            ->assertSee('Ahmad Fauzi')
            ->assertDontSee('Siti Rahmawati');

        // Pencarian JSON autocomplete berdasarkan nama
        $response = $this->actingAs($this->tataUsaha)
            ->getJson(route('kasir.cari-siswa', ['q' => 'Siti']));

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nis', '2026002')
            ->assertJsonPath('data.0.nama_lengkap', 'Siti Rahmawati');
    }

    public function test_halaman_kasir_siswa_memisahkan_tagihan_bulanan_dan_bebas(): void
    {
        $this->actingAs($this->tataUsaha)
            ->get(route('kasir.siswa', $this->siswa))
            ->assertOk()
            ->assertSee('Ahmad Fauzi')
            ->assertSee('Tagihan Bulanan / SPP')
            ->assertSee('Tagihan Bebas / Cicilan')
            ->assertSee('Juli 2026')
            ->assertSee('Agustus 2026')
            ->assertSee('Uang Gedung (2026)');
    }

    public function test_simpan_transaksi_keranjang_generate_kuitansi_dan_update_status_tagihan(): void
    {
        // Transaksi pertama: SPP Juli (lunas) + SPP Agustus (lunas) + Cicilan Uang Gedung 500rb (cicil)
        $response = $this->actingAs($this->tataUsaha)->post(route('kasir.store', $this->siswa), [
            'tanggal_bayar' => '2026-12-29',
            'metode' => 'tunai',
            'keterangan' => 'Dibayar langsung oleh ibu siswa',
            'items' => [
                ['tagihan_siswa_id' => $this->sppJuli->id, 'nominal_bayar' => 250000],
                ['tagihan_siswa_id' => $this->sppAgustus->id, 'nominal_bayar' => 250000],
                ['tagihan_siswa_id' => $this->uangGedung->id, 'nominal_bayar' => 500000],
            ],
        ]);

        $response->assertRedirect(route('pembayaran.show', 'KWT-2026-12-0001'));

        $this->assertEquals(3, Pembayaran::where('kode_kuitansi', 'KWT/2026/12/0001')->count());
        $this->assertEquals(1000000.0, (float) Pembayaran::where('kode_kuitansi', 'KWT/2026/12/0001')->sum('nominal_bayar'));

        $this->assertDatabaseHas('tagihan_siswa', [
            'id' => $this->sppJuli->id,
            'total_terbayar' => '250000.00',
            'status' => 'lunas',
        ]);
        $this->assertDatabaseHas('tagihan_siswa', [
            'id' => $this->sppAgustus->id,
            'total_terbayar' => '250000.00',
            'status' => 'lunas',
        ]);
        $this->assertDatabaseHas('tagihan_siswa', [
            'id' => $this->uangGedung->id,
            'total_terbayar' => '500000.00',
            'status' => 'cicil',
        ]);

        // Transaksi kedua: Pelunasan sisa Uang Gedung 1.000.000 -> nomor urut 0002 & status lunas
        $response2 = $this->actingAs($this->bendahara)->post(route('kasir.store', $this->siswa), [
            'tanggal_bayar' => '2026-12-29',
            'metode' => 'transfer',
            'items' => [
                ['tagihan_siswa_id' => $this->uangGedung->id, 'nominal_bayar' => 1000000],
            ],
        ]);

        $response2->assertRedirect(route('pembayaran.show', 'KWT-2026-12-0002'));

        $this->assertDatabaseHas('tagihan_siswa', [
            'id' => $this->uangGedung->id,
            'total_terbayar' => '1500000.00',
            'status' => 'lunas',
        ]);

        // Pastikan halaman detail & riwayat dapat dirender
        $this->actingAs($this->tataUsaha)->get(route('pembayaran.show', 'KWT-2026-12-0001'))
            ->assertOk()
            ->assertSee('KWT/2026/12/0001')
            ->assertSee('Satu Juta Rupiah');
        $this->actingAs($this->tataUsaha)->get(route('pembayaran.index'))->assertOk();
    }

    public function test_validasi_menolak_nominal_melebihi_sisa_duplikat_dan_siswa_salah(): void
    {
        // Nominal melebihi sisa
        $this->actingAs($this->tataUsaha)->post(route('kasir.store', $this->siswa), [
            'tanggal_bayar' => '2026-12-29',
            'metode' => 'tunai',
            'items' => [
                ['tagihan_siswa_id' => $this->sppJuli->id, 'nominal_bayar' => 300000],
            ],
        ])->assertSessionHasErrors('items.0.nominal_bayar');

        // Duplikat tagihan dalam satu keranjang
        $this->actingAs($this->tataUsaha)->post(route('kasir.store', $this->siswa), [
            'tanggal_bayar' => '2026-12-29',
            'metode' => 'tunai',
            'items' => [
                ['tagihan_siswa_id' => $this->sppJuli->id, 'nominal_bayar' => 100000],
                ['tagihan_siswa_id' => $this->sppJuli->id, 'nominal_bayar' => 100000],
            ],
        ])->assertSessionHasErrors('items');

        // Tagihan milik siswa lain
        $this->actingAs($this->tataUsaha)->post(route('kasir.store', $this->siswaLain), [
            'tanggal_bayar' => '2026-12-29',
            'metode' => 'tunai',
            'items' => [
                ['tagihan_siswa_id' => $this->sppJuli->id, 'nominal_bayar' => 250000],
            ],
        ])->assertSessionHasErrors('items.0.tagihan_siswa_id');

        $this->assertDatabaseCount('pembayaran', 0);
    }

    public function test_tata_usaha_dilarang_hapus_permanen_dan_alur_pembatalan_khusus_bendahara(): void
    {
        $this->actingAs($this->tataUsaha)->post(route('kasir.store', $this->siswa), [
            'tanggal_bayar' => '2026-12-29',
            'metode' => 'tunai',
            'items' => [
                ['tagihan_siswa_id' => $this->sppJuli->id, 'nominal_bayar' => 250000],
                ['tagihan_siswa_id' => $this->uangGedung->id, 'nominal_bayar' => 500000],
            ],
        ])->assertRedirect(route('pembayaran.show', 'KWT-2026-12-0001'));

        // TU dilarang hapus permanen transaksi
        $this->actingAs($this->tataUsaha)->delete(route('pembayaran.destroy', 'KWT-2026-12-0001'))->assertForbidden();

        // TU mengajukan pembatalan
        $this->actingAs($this->tataUsaha)->post(route('pembayaran.ajukan-batal', 'KWT-2026-12-0001'), [
            'alasan_pembatalan' => 'Salah memilih nama siswa saat transaksi',
        ])->assertRedirect();

        $this->assertEquals(
            2,
            Pembayaran::where('kode_kuitansi', 'KWT/2026/12/0001')
                ->where('status_pembatalan', 'pengajuan_batal')
                ->count()
        );

        // Selama masih pengajuan, saldo tagihan belum berubah
        $this->assertEquals('lunas', $this->sppJuli->fresh()->status);

        // TU, Super Admin, dan Kepala Sekolah DILARANG menyetujui/menolak pembatalan
        $this->actingAs($this->tataUsaha)->post(route('pembayaran.setujui-batal', 'KWT-2026-12-0001'))->assertForbidden();
        $this->actingAs($this->superAdmin)->post(route('pembayaran.setujui-batal', 'KWT-2026-12-0001'))->assertForbidden();
        $this->actingAs($this->kepsek)->post(route('pembayaran.setujui-batal', 'KWT-2026-12-0001'))->assertForbidden();
        $this->actingAs($this->tataUsaha)->post(route('pembayaran.tolak-batal', 'KWT-2026-12-0001'))->assertForbidden();

        // Bendahara menyetujui pembatalan -> saldo & status tagihan kembali semula
        $this->actingAs($this->bendahara)->post(route('pembayaran.setujui-batal', 'KWT-2026-12-0001'))->assertRedirect();

        $this->assertEquals(
            2,
            Pembayaran::where('kode_kuitansi', 'KWT/2026/12/0001')
                ->where('status_pembatalan', 'dibatalkan')
                ->where('disetujui_oleh', $this->bendahara->id)
                ->count()
        );

        $this->assertDatabaseHas('tagihan_siswa', [
            'id' => $this->sppJuli->id,
            'total_terbayar' => '0.00',
            'status' => 'belum',
        ]);
        $this->assertDatabaseHas('tagihan_siswa', [
            'id' => $this->uangGedung->id,
            'total_terbayar' => '0.00',
            'status' => 'belum',
        ]);
    }

    public function test_bendahara_dapat_menolak_pengajuan_pembatalan(): void
    {
        $this->actingAs($this->tataUsaha)->post(route('kasir.store', $this->siswa), [
            'tanggal_bayar' => '2026-12-29',
            'metode' => 'tunai',
            'items' => [
                ['tagihan_siswa_id' => $this->sppJuli->id, 'nominal_bayar' => 250000],
            ],
        ])->assertRedirect();

        $this->actingAs($this->tataUsaha)->post(route('pembayaran.ajukan-batal', 'KWT-2026-12-0001'), [
            'alasan_pembatalan' => 'Pengajuan keliru oleh petugas',
        ])->assertRedirect();

        $this->actingAs($this->bendahara)->post(route('pembayaran.tolak-batal', 'KWT-2026-12-0001'))->assertRedirect();

        $this->assertDatabaseHas('pembayaran', [
            'kode_kuitansi' => 'KWT/2026/12/0001',
            'status_pembatalan' => 'aktif',
            'alasan_pembatalan' => null,
        ]);

        $this->assertEquals('lunas', $this->sppJuli->fresh()->status);
    }

    public function test_cetak_kuitansi_pdf_ukuran_a5_menghasilkan_file_pdf_valid(): void
    {
        $this->actingAs($this->tataUsaha)->post(route('kasir.store', $this->siswa), [
            'tanggal_bayar' => '2026-12-29',
            'metode' => 'tunai',
            'keterangan' => 'Pembayaran SPP bulan Juli',
            'items' => [
                ['tagihan_siswa_id' => $this->sppJuli->id, 'nominal_bayar' => 250000],
            ],
        ])->assertRedirect();

        $response = $this->actingAs($this->tataUsaha)->get(route('pembayaran.pdf', 'KWT-2026-12-0001'));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', (string) $response->getContent());

        // Uji mode download
        $download = $this->actingAs($this->bendahara)->get(route('pembayaran.pdf', ['kodeUrl' => 'KWT-2026-12-0001', 'download' => 1]));
        $download->assertOk();
        $this->assertStringContainsString('attachment', (string) $download->headers->get('content-disposition'));
    }
}
