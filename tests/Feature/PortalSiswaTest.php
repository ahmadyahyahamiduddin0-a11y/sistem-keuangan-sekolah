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
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PortalSiswaTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private User $siswaUser1;

    private User $siswaUser2;

    private Siswa $siswa1;

    private Siswa $siswa2;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleAndUserSeeder::class, SettingSeeder::class]);

        $this->superAdmin = User::where('email', 'admin@sekolah.test')->firstOrFail();

        $ta = TahunAjaran::create(['nama_tahun' => '2026/2027', 'is_active' => true]);
        $kelas = Kelas::create(['tahun_ajaran_id' => $ta->id, 'nama_kelas' => 'X RPL 1', 'jurusan' => 'RPL']);

        $this->siswaUser1 = User::create([
            'name' => 'Ahmad Fauzi',
            'email' => 'ahmad@siswa.test',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);
        $this->siswaUser1->syncRoles(['siswa']);

        $this->siswaUser2 = User::create([
            'name' => 'Siti Rahmawati',
            'email' => 'siti@siswa.test',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);
        $this->siswaUser2->syncRoles(['siswa']);

        $this->siswa1 = Siswa::create([
            'kelas_id' => $kelas->id,
            'user_id' => $this->siswaUser1->id,
            'nis' => '2026001',
            'nama_lengkap' => 'Ahmad Fauzi',
            'nama_wali' => 'Bapak Fauzi',
            'no_hp_wali' => '081234567801',
            'status' => 'aktif',
        ]);

        $this->siswa2 = Siswa::create([
            'kelas_id' => $kelas->id,
            'user_id' => $this->siswaUser2->id,
            'nis' => '2026002',
            'nama_lengkap' => 'Siti Rahmawati',
            'nama_wali' => 'Ibu Rahma',
            'no_hp_wali' => '081234567802',
            'status' => 'aktif',
        ]);

        $pos = PosPembayaran::create(['nama_pos' => 'SPP Bulanan', 'tipe' => 'bulanan', 'nominal_default' => 250000]);

        $t1 = TagihanSiswa::create([
            'siswa_id' => $this->siswa1->id,
            'pos_pembayaran_id' => $pos->id,
            'bulan' => 12,
            'tahun' => 2026,
            'nominal_tagihan' => 250000,
            'total_terbayar' => 250000,
            'status' => 'lunas',
        ]);

        $t2 = TagihanSiswa::create([
            'siswa_id' => $this->siswa2->id,
            'pos_pembayaran_id' => $pos->id,
            'bulan' => 12,
            'tahun' => 2026,
            'nominal_tagihan' => 300000,
            'total_terbayar' => 300000,
            'status' => 'lunas',
        ]);

        Pembayaran::create([
            'kode_kuitansi' => 'KWT/2026/12/0001',
            'user_id' => $this->superAdmin->id,
            'siswa_id' => $this->siswa1->id,
            'tagihan_siswa_id' => $t1->id,
            'nominal_bayar' => 250000,
            'tanggal_bayar' => '2026-12-10',
            'metode' => 'tunai',
            'status_pembatalan' => 'aktif',
        ]);

        Pembayaran::create([
            'kode_kuitansi' => 'KWT/2026/12/0002',
            'user_id' => $this->superAdmin->id,
            'siswa_id' => $this->siswa2->id,
            'tagihan_siswa_id' => $t2->id,
            'nominal_bayar' => 300000,
            'tanggal_bayar' => '2026-12-11',
            'metode' => 'transfer',
            'status_pembatalan' => 'aktif',
        ]);
    }

    public function test_login_siswa_diarahkan_ke_portal_dan_hanya_melihat_data_sendiri(): void
    {
        $this->post('/login', [
            'email' => 'ahmad@siswa.test',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->actingAs($this->siswaUser1)
            ->get(route('dashboard'))
            ->assertRedirect(route('portal.siswa.index'));

        $this->actingAs($this->siswaUser1)
            ->get(route('portal.siswa.index'))
            ->assertOk()
            ->assertSee('Ahmad Fauzi')
            ->assertSee('KWT/2026/12/0001')
            ->assertDontSee('KWT/2026/12/0002')
            ->assertDontSee('Siti Rahmawati');

        // Detail & PDF kuitansi milik sendiri -> OK
        $this->actingAs($this->siswaUser1)
            ->get(route('portal.siswa.kuitansi', 'KWT-2026-12-0001'))
            ->assertOk()
            ->assertSee('Rp 250.000');

        $pdf = $this->actingAs($this->siswaUser1)
            ->get(route('portal.siswa.kuitansi.pdf', 'KWT-2026-12-0001'));
        $pdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdf->headers->get('content-type'));

        // IDOR protection: tidak boleh melihat atau mengunduh kuitansi siswa lain
        $this->actingAs($this->siswaUser1)
            ->get(route('portal.siswa.kuitansi', 'KWT-2026-12-0002'))
            ->assertForbidden();

        $this->actingAs($this->siswaUser1)
            ->get(route('portal.siswa.kuitansi.pdf', 'KWT-2026-12-0002'))
            ->assertForbidden();
    }

    public function test_siswa_diblokir_dari_seluruh_halaman_staf_dan_admin(): void
    {
        $blockedRoutes = [
            route('siswa.index'),
            route('kelas.index'),
            route('kasir.index'),
            route('pembayaran.index'),
            route('kas-umum.index'),
            route('laporan.arus-kas'),
            route('laporan.rekap-kelas'),
            route('audit-log.index'),
            route('users.index'),
            route('settings.index'),
            route('whatsapp.settings'),
            route('whatsapp.logs'),
        ];

        foreach ($blockedRoutes as $url) {
            $this->actingAs($this->siswaUser1)->get($url)->assertForbidden();
        }
    }

    public function test_super_admin_dapat_membuat_akun_siswa_terhubung_dari_manajemen_user(): void
    {
        $siswaBaru = Siswa::create([
            'kelas_id' => $this->siswa1->kelas_id,
            'nis' => '2026099',
            'nama_lengkap' => 'Budi Santoso',
            'nama_wali' => 'Bapak Santoso',
            'no_hp_wali' => '081234567899',
            'status' => 'aktif',
        ]);

        $this->actingAs($this->superAdmin)->post(route('users.store'), [
            'name' => 'Budi Santoso',
            'email' => 'budi@siswa.test',
            'role' => 'siswa',
            'siswa_id' => $siswaBaru->id,
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertRedirect(route('users.index'));

        $userBudi = User::where('email', 'budi@siswa.test')->firstOrFail();
        $this->assertTrue($userBudi->hasRole('siswa'));
        $this->assertSame($userBudi->id, $siswaBaru->fresh()->user_id);

        $this->actingAs($userBudi)->get(route('portal.siswa.index'))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('2026099');
    }
}
