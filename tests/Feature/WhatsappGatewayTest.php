<?php

namespace Tests\Feature;

use App\Jobs\SendWhatsappNotification;
use App\Models\Kelas;
use App\Models\PosPembayaran;
use App\Models\Setting;
use App\Models\Siswa;
use App\Models\TagihanSiswa;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Models\WaLog;
use App\Services\WhatsappService;
use Database\Seeders\RoleAndUserSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class WhatsappGatewayTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private User $tataUsaha;

    private User $bendahara;

    private User $kepsek;

    private Siswa $siswa1;

    private Siswa $siswa2;

    private TagihanSiswa $spp1;

    private TagihanSiswa $spp2;

    private TagihanSiswa $gedung1;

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

        $this->siswa1 = Siswa::create([
            'kelas_id' => $kelas->id,
            'nis' => '2026001',
            'nama_lengkap' => 'Ahmad Fauzi',
            'nama_wali' => 'Bapak Fauzi',
            'no_hp_wali' => '081234567890',
            'status' => 'aktif',
        ]);

        $this->siswa2 = Siswa::create([
            'kelas_id' => $kelas->id,
            'nis' => '2026002',
            'nama_lengkap' => 'Siti Rahmawati',
            'nama_wali' => 'Ibu Rahma',
            'no_hp_wali' => '+62 812-9876-5432',
            'status' => 'aktif',
        ]);

        $posSpp = PosPembayaran::create(['nama_pos' => 'SPP Bulanan', 'tipe' => 'bulanan', 'nominal_default' => 250000]);
        $posGedung = PosPembayaran::create(['nama_pos' => 'Uang Gedung', 'tipe' => 'bebas', 'nominal_default' => 1500000]);

        $this->spp1 = TagihanSiswa::create([
            'siswa_id' => $this->siswa1->id,
            'pos_pembayaran_id' => $posSpp->id,
            'bulan' => 7,
            'tahun' => 2026,
            'nominal_tagihan' => 250000,
            'total_terbayar' => 0,
            'status' => 'belum',
        ]);

        $this->spp2 = TagihanSiswa::create([
            'siswa_id' => $this->siswa2->id,
            'pos_pembayaran_id' => $posSpp->id,
            'bulan' => 7,
            'tahun' => 2026,
            'nominal_tagihan' => 250000,
            'total_terbayar' => 0,
            'status' => 'belum',
        ]);

        $this->gedung1 = TagihanSiswa::create([
            'siswa_id' => $this->siswa1->id,
            'pos_pembayaran_id' => $posGedung->id,
            'bulan' => null,
            'tahun' => 2026,
            'nominal_tagihan' => 1500000,
            'total_terbayar' => 0,
            'status' => 'belum',
        ]);
    }

    public function test_rbac_halaman_pengaturan_dan_log_whatsapp(): void
    {
        $this->actingAs($this->superAdmin)->get(route('whatsapp.settings'))->assertOk();
        $this->actingAs($this->superAdmin)->get(route('whatsapp.logs'))->assertOk();

        $this->actingAs($this->bendahara)->get(route('whatsapp.logs'))->assertOk();
        $this->actingAs($this->bendahara)->get(route('whatsapp.settings'))->assertForbidden();

        $this->actingAs($this->tataUsaha)->get(route('whatsapp.settings'))->assertForbidden();
        $this->actingAs($this->tataUsaha)->get(route('whatsapp.logs'))->assertForbidden();

        $this->actingAs($this->kepsek)->get(route('whatsapp.settings'))->assertForbidden();
        $this->actingAs($this->kepsek)->get(route('whatsapp.logs'))->assertForbidden();
    }

    public function test_simpan_pengaturan_dan_template_whatsapp(): void
    {
        $this->actingAs($this->superAdmin)->put(route('whatsapp.settings.update'), [
            'wa_gateway_enabled' => '1',
            'wa_gateway_provider' => 'fonnte',
            'wa_gateway_url' => 'https://api.fonnte.com/send',
            'wa_gateway_api_key' => 'SECRET_TOKEN_123',
            'wa_gateway_sender' => '08111222333',
            'wa_notif_kuitansi_enabled' => '1',
            'wa_notif_pengingat_enabled' => '1',
            'wa_template_kuitansi' => 'Halo {nama_siswa} ({kelas}), kuitansi {kode_kuitansi} sebesar {nominal}.',
            'wa_template_pengingat' => 'Pengingat {nama_siswa}: sisa {sisa_tunggakan}.',
        ])->assertRedirect(route('whatsapp.settings'));

        $this->assertSame('1', Setting::getValue('wa_gateway_enabled'));
        $this->assertSame('SECRET_TOKEN_123', Setting::getValue('wa_gateway_api_key'));

        // Kosongkan API key saat update -> token lama tetap aman tersimpan
        $this->actingAs($this->superAdmin)->put(route('whatsapp.settings.update'), [
            'wa_gateway_enabled' => '1',
            'wa_gateway_provider' => 'fonnte',
            'wa_gateway_url' => 'https://api.fonnte.com/send',
            'wa_gateway_api_key' => '',
            'wa_gateway_sender' => '08111222333',
            'wa_notif_kuitansi_enabled' => '1',
            'wa_notif_pengingat_enabled' => '0',
            'wa_template_kuitansi' => 'Halo {nama_siswa} ({kelas}), kuitansi {kode_kuitansi} sebesar {nominal}.',
            'wa_template_pengingat' => 'Pengingat {nama_siswa}: sisa {sisa_tunggakan}.',
        ])->assertRedirect(route('whatsapp.settings'));

        $this->assertSame('SECRET_TOKEN_123', Setting::getValue('wa_gateway_api_key'));
        $this->assertSame('0', Setting::getValue('wa_notif_pengingat_enabled'));
    }

    public function test_job_send_whatsapp_mencatat_hasil_berhasil_dan_gagal_ke_wa_logs(): void
    {
        Setting::setValue('wa_gateway_enabled', '1');
        Setting::setValue('wa_gateway_provider', 'fonnte');
        Setting::setValue('wa_gateway_url', 'https://api.fonnte.com/send');
        Setting::setValue('wa_gateway_api_key', 'TOKEN_TEST');

        // 1. Sukses, 2. Gagal meski HTTP 200 (pola Fonnte status: false)
        Http::fake([
            'api.fonnte.com/*' => Http::sequence()
                ->push(['status' => true, 'detail' => 'success! message in queue'], 200)
                ->push(['status' => false, 'reason' => 'invalid token'], 200),
        ]);

        $logOk = WaLog::create([
            'siswa_id' => $this->siswa1->id,
            'no_tujuan' => '6281234567890',
            'jenis_pesan' => 'kuitansi',
            'isi_pesan' => 'Tes sukses',
            'status' => 'pending',
        ]);

        (new SendWhatsappNotification($logOk->id))->handle(app(WhatsappService::class));

        $logOk->refresh();
        $this->assertSame('terkirim', $logOk->status);
        $this->assertStringContainsString('success! message in queue', (string) $logOk->response_api);

        $logFail = WaLog::create([
            'siswa_id' => $this->siswa1->id,
            'no_tujuan' => '6281234567890',
            'jenis_pesan' => 'kuitansi',
            'isi_pesan' => 'Tes gagal',
            'status' => 'pending',
        ]);

        (new SendWhatsappNotification($logFail->id))->handle(app(WhatsappService::class));

        $logFail->refresh();
        $this->assertSame('gagal', $logFail->status);
        $this->assertStringContainsString('invalid token', (string) $logFail->response_api);
    }

    public function test_auto_dispatch_saat_transaksi_kasir_dan_kirim_manual(): void
    {
        Queue::fake();

        // Saat gateway OFF, transaksi tidak dispatch job WA
        Setting::setValue('wa_gateway_enabled', '0');

        $this->actingAs($this->tataUsaha)->post(route('kasir.store', $this->siswa1), [
            'tanggal_bayar' => '2026-12-29',
            'metode' => 'tunai',
            'items' => [
                ['tagihan_siswa_id' => $this->spp1->id, 'nominal_bayar' => 250000],
            ],
        ])->assertRedirect(route('pembayaran.show', 'KWT-2026-12-0001'));

        Queue::assertNotPushed(SendWhatsappNotification::class);
        $this->assertDatabaseCount('wa_logs', 0);

        // Aktifkan gateway & notif kuitansi -> transaksi berikutnya auto-dispatch
        Setting::setValue('wa_gateway_enabled', '1');
        Setting::setValue('wa_notif_kuitansi_enabled', '1');

        $this->actingAs($this->tataUsaha)->post(route('kasir.store', $this->siswa1), [
            'tanggal_bayar' => '2026-12-29',
            'metode' => 'transfer',
            'items' => [
                ['tagihan_siswa_id' => $this->gedung1->id, 'nominal_bayar' => 500000],
            ],
        ])->assertRedirect(route('pembayaran.show', 'KWT-2026-12-0002'));

        Queue::assertPushed(SendWhatsappNotification::class, 1);

        $log = WaLog::firstOrFail();
        $this->assertSame('kuitansi', $log->jenis_pesan);
        $this->assertSame('pending', $log->status);
        $this->assertSame('6281234567890', $log->no_tujuan);
        $this->assertStringContainsString('Ahmad Fauzi', $log->isi_pesan);
        $this->assertStringContainsString('KWT/2026/12/0002', $log->isi_pesan);
        $this->assertStringContainsString('Rp 500.000', $log->isi_pesan);
        $this->assertStringContainsString('Rp 1.000.000', $log->isi_pesan);

        // Tombol manual Kirim Kuitansi WA di riwayat/detail
        $this->actingAs($this->tataUsaha)
            ->post(route('pembayaran.kirim-wa', 'KWT-2026-12-0001'))
            ->assertRedirect();

        Queue::assertPushed(SendWhatsappNotification::class, 2);
        $this->assertDatabaseCount('wa_logs', 2);
    }

    public function test_kirim_ulang_pesan_gagal_dari_halaman_log(): void
    {
        Queue::fake();

        $logGagal = WaLog::create([
            'siswa_id' => $this->siswa1->id,
            'no_tujuan' => '6281234567890',
            'jenis_pesan' => 'kuitansi',
            'isi_pesan' => 'Pesan gagal sebelumnya',
            'status' => 'gagal',
            'response_api' => '{"status":false,"reason":"timeout"}',
        ]);

        $this->actingAs($this->bendahara)
            ->post(route('whatsapp.logs.resend', $logGagal))
            ->assertRedirect();

        $this->assertSame('pending', $logGagal->fresh()->status);
        $this->assertNull($logGagal->fresh()->response_api);
        Queue::assertPushed(SendWhatsappNotification::class, fn ($job) => $job->waLogId === $logGagal->id);

        // Status terkirim tidak boleh di-resend
        $logOk = WaLog::create([
            'siswa_id' => $this->siswa1->id,
            'no_tujuan' => '6281234567890',
            'jenis_pesan' => 'kuitansi',
            'isi_pesan' => 'Sudah terkirim',
            'status' => 'terkirim',
        ]);

        $this->actingAs($this->superAdmin)
            ->post(route('whatsapp.logs.resend', $logOk))
            ->assertRedirect();

        Queue::assertPushed(SendWhatsappNotification::class, 1);
    }

    public function test_command_pengingat_tunggakan_dengan_delay_10_detik_dan_dry_run(): void
    {
        Queue::fake();

        Setting::setValue('wa_gateway_enabled', '1');
        Setting::setValue('wa_notif_pengingat_enabled', '1');

        // Dry run tidak membuat log maupun job
        $this->artisan('wa:pengingat-tunggakan', ['--dry-run' => true])
            ->assertExitCode(0);

        Queue::assertNothingPushed();
        $this->assertDatabaseCount('wa_logs', 0);

        // Eksekusi nyata: 2 siswa menunggak SPP bulanan -> 2 job dengan delay 0s & 10s
        $this->artisan('wa:pengingat-tunggakan')
            ->assertExitCode(0);

        Queue::assertPushed(SendWhatsappNotification::class, 2);
        $this->assertDatabaseCount('wa_logs', 2);
        $this->assertDatabaseHas('wa_logs', [
            'siswa_id' => $this->siswa2->id,
            'no_tujuan' => '6281298765432',
            'jenis_pesan' => 'pengingat',
            'status' => 'pending',
        ]);

        $pushed = Queue::pushed(SendWhatsappNotification::class);
        $this->assertNull($pushed[0]->delay);
        $this->assertNotNull($pushed[1]->delay);
    }
}
