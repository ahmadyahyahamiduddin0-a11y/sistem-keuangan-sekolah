<?php

namespace Tests\Feature;

use App\Models\KasUmum;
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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KasUmumLaporanDashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private User $tataUsaha;

    private User $bendahara;

    private User $kepsek;

    private Kelas $kelas1;

    private Kelas $kelas2;

    private Siswa $siswa1;

    private Siswa $siswa2;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleAndUserSeeder::class, SettingSeeder::class]);

        $this->superAdmin = User::where('email', 'admin@sekolah.test')->firstOrFail();
        $this->tataUsaha = User::where('email', 'tu@sekolah.test')->firstOrFail();
        $this->bendahara = User::where('email', 'bendahara@sekolah.test')->firstOrFail();
        $this->kepsek = User::where('email', 'kepsek@sekolah.test')->firstOrFail();

        $ta = TahunAjaran::create(['nama_tahun' => '2026/2027', 'is_active' => true]);
        $this->kelas1 = Kelas::create(['tahun_ajaran_id' => $ta->id, 'nama_kelas' => 'X RPL 1', 'jurusan' => 'RPL']);
        $this->kelas2 = Kelas::create(['tahun_ajaran_id' => $ta->id, 'nama_kelas' => 'XI TKJ 1', 'jurusan' => 'TKJ']);

        $this->siswa1 = Siswa::create([
            'kelas_id' => $this->kelas1->id,
            'nis' => '2026001',
            'nama_lengkap' => 'Ahmad Fauzi',
            'nama_wali' => 'Bapak Fauzi',
            'no_hp_wali' => '081234567890',
            'status' => 'aktif',
        ]);
        $this->siswa2 = Siswa::create([
            'kelas_id' => $this->kelas2->id,
            'nis' => '2026002',
            'nama_lengkap' => 'Siti Aminah',
            'nama_wali' => 'Ibu Aminah',
            'no_hp_wali' => '081298765432',
            'status' => 'aktif',
        ]);

        $posSpp = PosPembayaran::create(['nama_pos' => 'SPP Bulanan', 'tipe' => 'bulanan', 'nominal_default' => 250000]);

        $tagihan1 = TagihanSiswa::create([
            'siswa_id' => $this->siswa1->id,
            'pos_pembayaran_id' => $posSpp->id,
            'bulan' => 12,
            'tahun' => 2026,
            'nominal_tagihan' => 250000,
            'total_terbayar' => 250000,
            'status' => 'lunas',
        ]);

        TagihanSiswa::create([
            'siswa_id' => $this->siswa2->id,
            'pos_pembayaran_id' => $posSpp->id,
            'bulan' => 12,
            'tahun' => 2026,
            'nominal_tagihan' => 300000,
            'total_terbayar' => 100000,
            'status' => 'cicil',
        ]);

        Pembayaran::create([
            'kode_kuitansi' => 'KWT/2026/12/0001',
            'user_id' => $this->tataUsaha->id,
            'siswa_id' => $this->siswa1->id,
            'tagihan_siswa_id' => $tagihan1->id,
            'nominal_bayar' => 250000,
            'tanggal_bayar' => now()->toDateString(),
            'metode' => 'tunai',
            'status_pembatalan' => 'aktif',
        ]);
    }

    public function test_rbac_kas_umum_dan_laporan(): void
    {
        // Admin, Bendahara, Kepsek dapat membaca Kas Umum & Laporan
        foreach ([$this->superAdmin, $this->bendahara, $this->kepsek] as $user) {
            $this->actingAs($user)->get(route('kas-umum.index'))->assertOk();
            $this->actingAs($user)->get(route('laporan.arus-kas'))->assertOk();
            $this->actingAs($user)->get(route('laporan.rekap-kelas'))->assertOk();
        }

        // Kepsek hanya read-only pada Kas Umum
        $this->actingAs($this->kepsek)->post(route('kas-umum.store'), [
            'tipe' => 'masuk',
            'kategori' => 'Dana BOS',
            'nominal' => 1000000,
            'tanggal' => now()->toDateString(),
        ])->assertForbidden();

        // Tata Usaha dilarang mengakses Kas Umum & Laporan
        $this->actingAs($this->tataUsaha)->get(route('kas-umum.index'))->assertForbidden();
        $this->actingAs($this->tataUsaha)->get(route('laporan.arus-kas'))->assertForbidden();
        $this->actingAs($this->tataUsaha)->get(route('laporan.rekap-kelas'))->assertForbidden();
    }

    public function test_crud_kas_umum_dengan_upload_bukti_dan_filter_tanggal(): void
    {
        Storage::fake('local');

        $buktiPdf = UploadedFile::fake()->create('nota-bos.pdf', 120, 'application/pdf');

        // 1. Tambah Kas Masuk (Dana BOS) + file PDF
        $this->actingAs($this->bendahara)->post(route('kas-umum.store'), [
            'tipe' => 'masuk',
            'kategori' => 'Dana BOS',
            'nominal' => 15000000,
            'tanggal' => '2026-12-10',
            'keterangan' => 'Pencairan BOS Tahap 2',
            'bukti_file' => $buktiPdf,
        ])->assertRedirect(route('kas-umum.index'));

        $kasMasuk = KasUmum::where('tipe', 'masuk')->firstOrFail();
        $this->assertStringStartsWith('KM/2026/12/', $kasMasuk->kode_transaksi);
        $this->assertNotNull($kasMasuk->bukti_file);
        Storage::disk('local')->assertExists($kasMasuk->bukti_file);

        // 2. Akses file bukti terproteksi
        $this->actingAs($this->kepsek)->get(route('kas-umum.bukti', $kasMasuk))->assertOk();
        $this->actingAs($this->tataUsaha)->get(route('kas-umum.bukti', $kasMasuk))->assertForbidden();

        // 3. Tambah Kas Keluar (Operasional)
        $this->actingAs($this->superAdmin)->post(route('kas-umum.store'), [
            'tipe' => 'keluar',
            'kategori' => 'Gaji & Honor',
            'nominal' => 4000000,
            'tanggal' => '2026-12-20',
            'keterangan' => 'Honor guru honorer Desember',
        ])->assertRedirect(route('kas-umum.index'));

        // 4. Filter rentang tanggal hanya menampilkan Dana BOS
        $this->actingAs($this->bendahara)
            ->get(route('kas-umum.index', ['tanggal_dari' => '2026-12-01', 'tanggal_sampai' => '2026-12-15']))
            ->assertOk()
            ->assertSee('Dana BOS')
            ->assertDontSee('Honor guru honorer Desember');

        // 5. Update nominal & hapus bukti
        $this->actingAs($this->bendahara)->put(route('kas-umum.update', $kasMasuk), [
            'kategori' => 'Dana BOS',
            'nominal' => 16000000,
            'tanggal' => '2026-12-10',
            'keterangan' => 'Koreksi BOS',
            'hapus_bukti' => '1',
        ])->assertRedirect();

        $kasMasuk->refresh();
        $this->assertSame(16000000.0, (float) $kasMasuk->nominal);
        $this->assertNull($kasMasuk->bukti_file);

        // 6. Soft delete
        $this->actingAs($this->bendahara)->delete(route('kas-umum.destroy', $kasMasuk))->assertRedirect();
        $this->assertSoftDeleted('kas_umum', ['id' => $kasMasuk->id]);
    }

    public function test_dasbor_analitik_menghitung_metrik_dengan_akurat(): void
    {
        KasUmum::create([
            'kode_transaksi' => 'KM/2026/12/0001',
            'user_id' => $this->bendahara->id,
            'tipe' => 'masuk',
            'kategori' => 'Dana BOS',
            'nominal' => 1000000,
            'tanggal' => now()->toDateString(),
        ]);

        KasUmum::create([
            'kode_transaksi' => 'KK/2026/12/0001',
            'user_id' => $this->bendahara->id,
            'tipe' => 'keluar',
            'kategori' => 'Operasional Sekolah',
            'nominal' => 400000,
            'tanggal' => now()->toDateString(),
        ]);

        // Pemasukan hari ini = 250.000 (siswa) + 1.000.000 (BOS) = 1.250.000
        // Pengeluaran bulan ini = 400.000
        // Saldo kas = 1.250.000 - 400.000 = 850.000
        // Total tunggakan = 300.000 - 100.000 = 200.000
        $res = $this->actingAs($this->kepsek)->get(route('dashboard'));
        $res->assertOk()
            ->assertSee('Rp 1.250.000')
            ->assertSee('Rp 400.000')
            ->assertSee('Rp 850.000')
            ->assertSee('Rp 200.000')
            ->assertSee('KWT/2026/12/0001');

        // Tata Usaha tidak melihat saldo kas umum BOS
        $this->actingAs($this->tataUsaha)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Pembayaran Kasir Hari Ini')
            ->assertDontSee('Saldo Kas');
    }

    public function test_laporan_arus_kas_dan_rekap_kelas_ekspor_pdf_dan_csv(): void
    {
        KasUmum::create([
            'kode_transaksi' => 'KM/2026/12/0001',
            'user_id' => $this->bendahara->id,
            'tipe' => 'masuk',
            'kategori' => 'Dana BOS',
            'nominal' => 5000000,
            'tanggal' => now()->toDateString(),
        ]);

        KasUmum::create([
            'kode_transaksi' => 'KK/2026/12/0001',
            'user_id' => $this->bendahara->id,
            'tipe' => 'keluar',
            'kategori' => 'Listrik, Air & Internet',
            'nominal' => 750000,
            'tanggal' => now()->toDateString(),
        ]);

        $params = [
            'tanggal_dari' => now()->startOfMonth()->toDateString(),
            'tanggal_sampai' => now()->toDateString(),
        ];

        // Arus Kas web (harian & bulanan)
        $this->actingAs($this->kepsek)->get(route('laporan.arus-kas', $params + ['mode' => 'harian']))
            ->assertOk()
            ->assertSee('KWT/2026/12/0001')
            ->assertSee('Dana BOS')
            ->assertSee('Rp 4.500.000');

        $this->actingAs($this->kepsek)->get(route('laporan.arus-kas', $params + ['mode' => 'bulanan']))
            ->assertOk()
            ->assertSee('Rp 5.250.000')
            ->assertSee('Rp 750.000');

        // Ekspor PDF & CSV Arus Kas
        $pdfArusKas = $this->actingAs($this->bendahara)->get(route('laporan.arus-kas.pdf', $params));
        $pdfArusKas->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfArusKas->headers->get('content-type'));

        $csvArusKas = $this->actingAs($this->bendahara)->get(route('laporan.arus-kas.csv', $params));
        $csvArusKas->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvArusKas->headers->get('content-type'));
        $this->assertStringContainsString('Dana BOS', $csvArusKas->streamedContent());

        // Rekap per Kelas web + filter kelas + PDF + CSV
        $this->actingAs($this->kepsek)->get(route('laporan.rekap-kelas', $params))
            ->assertOk()
            ->assertSee('X RPL 1')
            ->assertSee('XI TKJ 1')
            ->assertSee('Rp 200.000');

        $this->actingAs($this->kepsek)->get(route('laporan.rekap-kelas', $params + ['kelas_id' => $this->kelas1->id]))
            ->assertOk()
            ->assertSee('X RPL 1')
            ->assertSee('100,0% terealisasi')
            ->assertDontSee('Rp 200.000');

        $pdfRekap = $this->actingAs($this->kepsek)->get(route('laporan.rekap-kelas.pdf', $params));
        $pdfRekap->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfRekap->headers->get('content-type'));

        $csvRekap = $this->actingAs($this->kepsek)->get(route('laporan.rekap-kelas.csv', $params));
        $csvRekap->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvRekap->headers->get('content-type'));
        $this->assertStringContainsString('XI TKJ 1', $csvRekap->streamedContent());
    }
}
