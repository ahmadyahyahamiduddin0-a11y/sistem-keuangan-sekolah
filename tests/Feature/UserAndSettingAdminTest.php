<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use Database\Seeders\RoleAndUserSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class UserAndSettingAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private User $tataUsaha;

    private User $bendahara;

    private User $kepsek;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleAndUserSeeder::class, SettingSeeder::class]);

        $this->superAdmin = User::where('email', 'admin@sekolah.test')->firstOrFail();
        $this->tataUsaha = User::where('email', 'tu@sekolah.test')->firstOrFail();
        $this->bendahara = User::where('email', 'bendahara@sekolah.test')->firstOrFail();
        $this->kepsek = User::where('email', 'kepsek@sekolah.test')->firstOrFail();
    }

    public function test_rbac_hanya_super_admin_bisa_kelola_user_dan_pengaturan_sekolah(): void
    {
        $this->actingAs($this->superAdmin)->get(route('users.index'))->assertOk();
        $this->actingAs($this->superAdmin)->get(route('settings.index'))->assertOk();

        foreach ([$this->tataUsaha, $this->bendahara, $this->kepsek] as $user) {
            $this->actingAs($user)->get(route('users.index'))->assertForbidden();
            $this->actingAs($user)->get(route('settings.index'))->assertForbidden();
        }
    }

    public function test_super_admin_dapat_menambah_mengedit_dan_menghapus_user_dengan_role(): void
    {
        $secretPass = 'RahasiaBaru123!';

        // Tambah user baru
        $this->actingAs($this->superAdmin)->post(route('users.store'), [
            'name' => 'Rina Kartika',
            'email' => 'rina@sekolah.test',
            'role' => 'bendahara',
            'password' => $secretPass,
            'password_confirmation' => $secretPass,
        ])->assertRedirect(route('users.index'));

        $rina = User::where('email', 'rina@sekolah.test')->firstOrFail();
        $this->assertTrue($rina->hasRole('bendahara'));

        // Activity log tidak boleh membocorkan password
        $logCreate = Activity::where('log_name', 'manajemen_user')->where('event', 'created')->firstOrFail();
        $this->assertStringNotContainsString($secretPass, json_encode($logCreate->properties));

        // Edit user & ubah role
        $this->actingAs($this->superAdmin)->put(route('users.update', $rina), [
            'name' => 'Rina Kartika S.E.',
            'email' => 'rina@sekolah.test',
            'role' => 'tata_usaha',
        ])->assertRedirect(route('users.index'));

        $rina->refresh();
        $this->assertSame('Rina Kartika S.E.', $rina->name);
        $this->assertTrue($rina->hasRole('tata_usaha'));

        // Tidak boleh hapus akun sendiri
        $this->actingAs($this->superAdmin)->delete(route('users.destroy', $this->superAdmin))
            ->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $this->superAdmin->id]);

        // Tidak boleh turunkan role super_admin terakhir
        $this->actingAs($this->superAdmin)->put(route('users.update', $this->superAdmin), [
            'name' => $this->superAdmin->name,
            'email' => $this->superAdmin->email,
            'role' => 'tata_usaha',
        ])->assertRedirect();
        $this->assertTrue($this->superAdmin->fresh()->hasRole('super_admin'));

        // Hapus user Rina
        $this->actingAs($this->superAdmin)->delete(route('users.destroy', $rina))
            ->assertRedirect(route('users.index'));
        $this->assertDatabaseMissing('users', ['id' => $rina->id]);
    }

    public function test_super_admin_dapat_mengubah_nama_alamat_logo_dan_tema_sekolah(): void
    {
        Storage::fake('local');

        // 1x1 PNG valid (tidak bergantung pada ekstensi GD di CLI)
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $logo = UploadedFile::fake()->createWithContent('logo-sekolah.png', $pngBytes);

        $this->actingAs($this->superAdmin)->put(route('settings.update'), [
            'nama_sekolah' => 'SMK Ronas Mandiri',
            'tagline_sekolah' => 'Portal Keuangan Digital',
            'npsn' => '20554321',
            'alamat_sekolah' => 'Jl. Merdeka No. 99, Surabaya',
            'telepon_sekolah' => '031-9988776',
            'email_sekolah' => 'admin@smkronas.sch.id',
            'website_sekolah' => 'https://smkronas.sch.id',
            'warna_tema' => 'blue',
            'logo_sekolah' => $logo,
            'nama_kepala_sekolah' => 'Drs. Ahmad',
            'nip_kepala_sekolah' => '19700101',
            'nama_bendahara' => 'Bu Siti',
            'nip_bendahara' => '19800101',
            'prefix_kuitansi' => 'KWT',
            'prefix_kas_masuk' => 'KM',
            'prefix_kas_keluar' => 'KK',
        ])->assertRedirect(route('settings.index'));

        $this->assertSame('SMK Ronas Mandiri', Setting::getValue('nama_sekolah'));
        $this->assertSame('blue', Setting::getValue('warna_tema'));

        $savedLogo = Setting::getValue('logo_sekolah');
        $this->assertNotNull($savedLogo);
        Storage::disk('local')->assertExists($savedLogo);

        // Logo dapat diakses publik (untuk halaman login) dengan header nosniff
        $logoRes = $this->get(route('sekolah.logo'));
        $logoRes->assertOk();
        $this->assertSame('nosniff', $logoRes->headers->get('X-Content-Type-Options'));

        // Halaman login (sebagai guest) & dashboard langsung menampilkan identitas + warna tema baru
        auth()->logout();
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('SMK Ronas Mandiri')
            ->assertSee('Portal Keuangan Digital')
            ->assertSee('Jl. Merdeka No. 99, Surabaya')
            ->assertSee('#1e3a8a');

        $this->actingAs($this->superAdmin)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('SMK Ronas Mandiri')
            ->assertSee('Jl. Merdeka No. 99, Surabaya')
            ->assertSee('#1e3a8a');

        // Activity log mencatat perubahan
        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'pengaturan_sekolah',
            'event' => 'updated',
            'causer_id' => $this->superAdmin->id,
        ]);

        // Hapus logo
        $this->actingAs($this->superAdmin)->put(route('settings.update'), [
            'nama_sekolah' => 'SMK Ronas Mandiri',
            'warna_tema' => 'blue',
            'hapus_logo' => '1',
            'prefix_kuitansi' => 'KWT',
            'prefix_kas_masuk' => 'KM',
            'prefix_kas_keluar' => 'KK',
        ])->assertRedirect(route('settings.index'));

        $this->assertNull(Setting::getValue('logo_sekolah'));
        $this->get(route('sekolah.logo'))->assertNotFound();
    }
}
