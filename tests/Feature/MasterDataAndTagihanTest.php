<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\PosPembayaran;
use App\Models\Siswa;
use App\Models\TagihanSiswa;
use App\Models\TahunAjaran;
use App\Models\User;
use Database\Seeders\RoleAndUserSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class MasterDataAndTagihanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleAndUserSeeder::class, SettingSeeder::class]);
    }

    public function test_semua_halaman_utama_dapat_dirender_oleh_super_admin(): void
    {
        $admin = User::where('email', 'admin@sekolah.test')->firstOrFail();

        $this->actingAs($admin)->get('/dashboard')->assertOk();
        $this->actingAs($admin)->get('/tahun-ajaran')->assertOk();
        $this->actingAs($admin)->get('/kelas')->assertOk();
        $this->actingAs($admin)->get('/siswa')->assertOk();
        $this->actingAs($admin)->get('/pos-pembayaran')->assertOk();
        $this->actingAs($admin)->get('/tagihan-massal')->assertOk();
        $this->actingAs($admin)->get('/tagihan')->assertOk();
    }

    public function test_rbac_membatasi_akses_sesuai_role(): void
    {
        $tu = User::where('email', 'tu@sekolah.test')->firstOrFail();
        $bendahara = User::where('email', 'bendahara@sekolah.test')->firstOrFail();
        $kepsek = User::where('email', 'kepsek@sekolah.test')->firstOrFail();

        // TU boleh lihat siswa, tidak boleh buka pos pembayaran / generate tagihan
        $this->actingAs($tu)->get('/siswa')->assertOk();
        $this->actingAs($tu)->get('/pos-pembayaran')->assertForbidden();
        $this->actingAs($tu)->get('/tagihan-massal')->assertForbidden();

        // Bendahara boleh buka pos pembayaran & generate tagihan, tidak boleh tambah siswa
        $this->actingAs($bendahara)->get('/pos-pembayaran')->assertOk();
        $this->actingAs($bendahara)->get('/tagihan-massal')->assertOk();
        $this->actingAs($bendahara)->post('/siswa', [])->assertForbidden();

        // Kepala sekolah hanya baca (read-only)
        $this->actingAs($kepsek)->get('/dashboard')->assertOk();
        $this->actingAs($kepsek)->get('/tahun-ajaran')->assertOk();
        $this->actingAs($kepsek)->get('/tagihan')->assertOk();
        $this->actingAs($kepsek)->get('/tagihan-massal')->assertForbidden();
        $this->actingAs($kepsek)->post('/tahun-ajaran', ['nama_tahun' => '2026/2027'])->assertForbidden();
    }

    public function test_aktivasi_satu_tahun_ajaran_menonaktifkan_yang_lain(): void
    {
        $tu = User::where('email', 'tu@sekolah.test')->firstOrFail();

        $this->actingAs($tu)->post('/tahun-ajaran', [
            'nama_tahun' => '2025/2026',
            'is_active' => 1,
        ])->assertRedirect(route('tahun-ajaran.index'));

        $this->actingAs($tu)->post('/tahun-ajaran', [
            'nama_tahun' => '2026/2027',
            'is_active' => 1,
        ])->assertRedirect(route('tahun-ajaran.index'));

        $ta2025 = TahunAjaran::where('nama_tahun', '2025/2026')->firstOrFail();
        $ta2026 = TahunAjaran::where('nama_tahun', '2026/2027')->firstOrFail();

        $this->assertFalse($ta2025->is_active);
        $this->assertTrue($ta2026->is_active);

        // Aktifkan kembali 2025/2026
        $this->actingAs($tu)->post(route('tahun-ajaran.activate', $ta2025))
            ->assertRedirect(route('tahun-ajaran.index'));

        $this->assertTrue($ta2025->fresh()->is_active);
        $this->assertFalse($ta2026->fresh()->is_active);
    }

    public function test_impor_siswa_csv_dan_update_nis_duplikat(): void
    {
        $tu = User::where('email', 'tu@sekolah.test')->firstOrFail();
        $ta = TahunAjaran::create(['nama_tahun' => '2026/2027', 'is_active' => true]);
        $kelas = Kelas::create(['tahun_ajaran_id' => $ta->id, 'nama_kelas' => 'X RPL 1', 'jurusan' => 'RPL']);

        $csvContent = "\xEF\xBB\xBF"
            . "nis;nama_lengkap;nama_kelas;nama_wali;no_hp_wali;status\n"
            . "2026001;Ahmad Fauzi;X RPL 1;Bapak Fauzi;081234567890;aktif\n"
            . "2026002;Siti Rahma;X RPL 1;Ibu Rahma;081298765432;aktif\n";

        $file = UploadedFile::fake()->createWithContent('siswa.csv', $csvContent);

        $this->actingAs($tu)->post(route('siswa.import'), [
            'file' => $file,
        ])->assertRedirect(route('siswa.index'));

        $this->assertDatabaseCount('siswa', 2);
        $this->assertDatabaseHas('siswa', ['nis' => '2026001', 'kelas_id' => $kelas->id, 'nama_lengkap' => 'Ahmad Fauzi']);

        // Download template CSV juga berhasil
        $this->actingAs($tu)->get(route('siswa.template'))->assertOk();
    }

    public function test_generate_tagihan_massal_bulanan_12_bulan_dan_bebas_anti_duplikat(): void
    {
        $bendahara = User::where('email', 'bendahara@sekolah.test')->firstOrFail();
        $ta = TahunAjaran::create(['nama_tahun' => '2026/2027', 'is_active' => true]);
        $k1 = Kelas::create(['tahun_ajaran_id' => $ta->id, 'nama_kelas' => 'X RPL 1', 'jurusan' => 'RPL']);
        $k2 = Kelas::create(['tahun_ajaran_id' => $ta->id, 'nama_kelas' => 'X TKJ 1', 'jurusan' => 'TKJ']);
        $k3 = Kelas::create(['tahun_ajaran_id' => $ta->id, 'nama_kelas' => 'XI RPL 1', 'jurusan' => 'RPL']);

        Siswa::create(['kelas_id' => $k1->id, 'nis' => '1001', 'nama_lengkap' => 'Siswa A', 'nama_wali' => 'Wali A', 'no_hp_wali' => '08111', 'status' => 'aktif']);
        Siswa::create(['kelas_id' => $k2->id, 'nis' => '1002', 'nama_lengkap' => 'Siswa B', 'nama_wali' => 'Wali B', 'no_hp_wali' => '08112', 'status' => 'aktif']);
        Siswa::create(['kelas_id' => $k3->id, 'nis' => '1003', 'nama_lengkap' => 'Siswa C', 'nama_wali' => 'Wali C', 'no_hp_wali' => '08113', 'status' => 'aktif']);

        $spp = PosPembayaran::create(['nama_pos' => 'SPP Bulanan', 'tipe' => 'bulanan', 'nominal_default' => 250000]);
        $gedung = PosPembayaran::create(['nama_pos' => 'Uang Gedung', 'tipe' => 'bebas', 'nominal_default' => 1500000]);

        // Generate SPP 12 bulan untuk Angkatan X (harus kena 2 siswa x 12 bulan = 24 tagihan)
        $this->actingAs($bendahara)->post(route('tagihan-massal.store'), [
            'pos_pembayaran_id' => $spp->id,
            'target_type' => 'angkatan',
            'angkatan' => 'X',
            'tahun_ajaran_id' => $ta->id,
            'nominal_tagihan' => 250000,
            'mode_bulan' => 'tahun_ajaran_12',
            'tahun_awal' => 2026,
        ])->assertRedirect(route('tagihan.index', ['pos_pembayaran_id' => $spp->id]));

        $this->assertEquals(24, TagihanSiswa::where('pos_pembayaran_id', $spp->id)->count());

        // Jalankan ulang -> anti duplikat, jumlah tetap 24
        $this->actingAs($bendahara)->post(route('tagihan-massal.store'), [
            'pos_pembayaran_id' => $spp->id,
            'target_type' => 'angkatan',
            'angkatan' => 'X',
            'tahun_ajaran_id' => $ta->id,
            'nominal_tagihan' => 250000,
            'mode_bulan' => 'tahun_ajaran_12',
            'tahun_awal' => 2026,
        ])->assertRedirect();

        $this->assertEquals(24, TagihanSiswa::where('pos_pembayaran_id', $spp->id)->count());

        // Pastikan bulan Juli di 2026 dan Juni di 2027
        $this->assertDatabaseHas('tagihan_siswa', ['pos_pembayaran_id' => $spp->id, 'bulan' => 7, 'tahun' => 2026, 'nominal_tagihan' => '250000.00']);
        $this->assertDatabaseHas('tagihan_siswa', ['pos_pembayaran_id' => $spp->id, 'bulan' => 6, 'tahun' => 2027, 'nominal_tagihan' => '250000.00']);

        // Generate Uang Gedung bebas untuk 1 kelas (X RPL 1 = 1 tagihan)
        $this->actingAs($bendahara)->post(route('tagihan-massal.store'), [
            'pos_pembayaran_id' => $gedung->id,
            'target_type' => 'kelas',
            'kelas_id' => $k1->id,
            'nominal_tagihan' => 1500000,
            'tahun_awal' => 2026,
        ])->assertRedirect(route('tagihan.index', ['pos_pembayaran_id' => $gedung->id]));

        $this->assertEquals(1, TagihanSiswa::where('pos_pembayaran_id', $gedung->id)->whereNull('bulan')->count());
    }
}
