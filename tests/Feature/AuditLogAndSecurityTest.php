<?php

namespace Tests\Feature;

use App\Models\KasUmum;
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
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class AuditLogAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private User $tataUsaha;

    private User $bendahara;

    private User $kepsek;

    private Siswa $siswa;

    private TagihanSiswa $tagihan;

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
        $pos = PosPembayaran::create(['nama_pos' => 'SPP', 'tipe' => 'bulanan', 'nominal_default' => 250000]);
        $this->tagihan = TagihanSiswa::create([
            'siswa_id' => $this->siswa->id,
            'pos_pembayaran_id' => $pos->id,
            'bulan' => 12,
            'tahun' => 2026,
            'nominal_tagihan' => 250000,
            'total_terbayar' => 0,
            'status' => 'belum',
        ]);
    }

    public function test_rbac_halaman_audit_log_dan_user_tanpa_role(): void
    {
        $this->actingAs($this->superAdmin)->get(route('audit-log.index'))->assertOk();
        $this->actingAs($this->kepsek)->get(route('audit-log.index'))->assertOk();

        $this->actingAs($this->bendahara)->get(route('audit-log.index'))->assertForbidden();
        $this->actingAs($this->tataUsaha)->get(route('audit-log.index'))->assertForbidden();

        // User tanpa role (misal hasil registrasi tanpa otorisasi) tidak dapat membuka dashboard/modul
        $guestUser = User::factory()->create();
        $this->actingAs($guestUser)->get(route('dashboard'))->assertForbidden();
        $this->actingAs($guestUser)->get(route('siswa.index'))->assertForbidden();
        $this->actingAs($guestUser)->get(route('kas-umum.index'))->assertForbidden();
        $this->actingAs($guestUser)->get(route('laporan.arus-kas'))->assertForbidden();
        $this->actingAs($guestUser)->get(route('audit-log.index'))->assertForbidden();
    }

    public function test_login_dan_logout_tercatat_di_activity_log(): void
    {
        $this->post('/login', [
            'email' => 'bendahara@sekolah.test',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'auth',
            'event' => 'login',
            'causer_id' => $this->bendahara->id,
        ]);

        $this->post('/logout')->assertRedirect('/');

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'auth',
            'event' => 'logout',
            'causer_id' => $this->bendahara->id,
        ]);
    }

    public function test_pembayaran_pembatalan_kas_umum_dan_pengaturan_wa_tercatat_tanpa_bocor_token(): void
    {
        Storage::fake('local');

        // 1. Input pembayaran
        $this->actingAs($this->tataUsaha)->post(route('kasir.store', $this->siswa), [
            'tanggal_bayar' => '2026-12-29',
            'metode' => 'tunai',
            'items' => [['tagihan_siswa_id' => $this->tagihan->id, 'nominal_bayar' => 250000]],
        ])->assertRedirect();

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'pembayaran',
            'event' => 'input_pembayaran',
            'causer_id' => $this->tataUsaha->id,
        ]);

        // 2. Pengajuan & persetujuan pembatalan
        $this->actingAs($this->tataUsaha)
            ->post(route('pembayaran.ajukan-batal', 'KWT-2026-12-0001'), ['alasan_pembatalan' => 'Salah pilih bulan'])
            ->assertRedirect();

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'pembayaran',
            'event' => 'pengajuan_batal',
            'causer_id' => $this->tataUsaha->id,
        ]);

        $this->actingAs($this->bendahara)
            ->post(route('pembayaran.setujui-batal', 'KWT-2026-12-0001'))
            ->assertRedirect();

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'pembayaran',
            'event' => 'setujui_batal',
            'causer_id' => $this->bendahara->id,
        ]);

        // 3. Kas Umum CRUD + header nosniff pada bukti
        $this->actingAs($this->bendahara)->post(route('kas-umum.store'), [
            'tipe' => 'masuk',
            'kategori' => 'Dana BOS',
            'nominal' => 5000000,
            'tanggal' => '2026-12-29',
            'bukti_file' => UploadedFile::fake()->create('bukti.pdf', 50, 'application/pdf'),
        ])->assertRedirect();

        $kas = KasUmum::firstOrFail();
        $buktiRes = $this->actingAs($this->kepsek)->get(route('kas-umum.bukti', $kas));
        $buktiRes->assertOk();
        $this->assertSame('nosniff', $buktiRes->headers->get('X-Content-Type-Options'));

        $this->actingAs($this->bendahara)->put(route('kas-umum.update', $kas), [
            'kategori' => 'Dana BOS',
            'nominal' => 5500000,
            'tanggal' => '2026-12-29',
        ])->assertRedirect();

        $this->actingAs($this->bendahara)->delete(route('kas-umum.destroy', $kas))->assertRedirect();

        $this->assertDatabaseHas('activity_log', ['log_name' => 'kas_umum', 'event' => 'created']);
        $this->assertDatabaseHas('activity_log', ['log_name' => 'kas_umum', 'event' => 'updated']);
        $this->assertDatabaseHas('activity_log', ['log_name' => 'kas_umum', 'event' => 'deleted']);

        // 4. Perubahan pengaturan WA TIDAK boleh menyimpan API token asli ke activity_log
        $secretToken = 'SUPER_SECRET_TOKEN_XYZ_999';
        $this->actingAs($this->superAdmin)->put(route('whatsapp.settings.update'), [
            'wa_gateway_enabled' => '1',
            'wa_gateway_provider' => 'fonnte',
            'wa_gateway_url' => 'https://api.fonnte.com/send',
            'wa_gateway_api_key' => $secretToken,
            'wa_gateway_sender' => '08111222333',
            'wa_notif_kuitansi_enabled' => '1',
            'wa_notif_pengingat_enabled' => '1',
            'wa_template_kuitansi' => 'Halo {nama_siswa}, kuitansi {kode_kuitansi}.',
            'wa_template_pengingat' => 'Pengingat {nama_siswa}: {sisa_tunggakan}.',
        ])->assertRedirect();

        $waLogActivity = Activity::where('log_name', 'pengaturan_wa')->where('event', 'updated')->firstOrFail();
        $this->assertSame('updated', $waLogActivity->properties->get('api_key_action'));
        $this->assertStringNotContainsString($secretToken, json_encode($waLogActivity->properties));

        // 5. Halaman Audit Log menampilkan seluruh log & filter bekerja
        $this->actingAs($this->kepsek)
            ->get(route('audit-log.index', ['log_name' => 'pengaturan_wa']))
            ->assertOk()
            ->assertSee('Memperbarui pengaturan WhatsApp Gateway')
            ->assertDontSee($secretToken);
    }
}
