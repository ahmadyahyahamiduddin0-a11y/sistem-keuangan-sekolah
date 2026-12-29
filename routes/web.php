<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KasUmumController;
use App\Http\Controllers\KelasController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\PortalSiswaController;
use App\Http\Controllers\PosPembayaranController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SiswaController;
use App\Http\Controllers\TagihanMassalController;
use App\Http\Controllers\TahunAjaranController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WhatsappController;
use Illuminate\Support\Facades\Route;

Route::get('/logo-sekolah', [SettingController::class, 'logo'])->name('sekolah.logo');

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('role:super_admin|tata_usaha|bendahara|kepala_sekolah|siswa')
        ->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Akses baca Master Data (semua role)
    Route::middleware('role:super_admin|tata_usaha|bendahara|kepala_sekolah')->group(function () {
        Route::get('/tahun-ajaran', [TahunAjaranController::class, 'index'])->name('tahun-ajaran.index');
        Route::get('/kelas', [KelasController::class, 'index'])->name('kelas.index');
        Route::get('/siswa', [SiswaController::class, 'index'])->name('siswa.index');
        Route::get('/siswa/template-impor', [SiswaController::class, 'downloadTemplate'])->name('siswa.template');
    });

    // Akses kelola Tahun Ajaran, Kelas & Jurusan, dan Data Siswa (Super Admin & Tata Usaha)
    Route::middleware('role:super_admin|tata_usaha')->group(function () {
        Route::post('/tahun-ajaran', [TahunAjaranController::class, 'store'])->name('tahun-ajaran.store');
        Route::put('/tahun-ajaran/{tahunAjaran}', [TahunAjaranController::class, 'update'])->name('tahun-ajaran.update');
        Route::post('/tahun-ajaran/{tahunAjaran}/activate', [TahunAjaranController::class, 'activate'])->name('tahun-ajaran.activate');
        Route::delete('/tahun-ajaran/{tahunAjaran}', [TahunAjaranController::class, 'destroy'])->name('tahun-ajaran.destroy');

        Route::post('/kelas', [KelasController::class, 'store'])->name('kelas.store');
        Route::put('/kelas/{kela}', [KelasController::class, 'update'])->name('kelas.update');
        Route::delete('/kelas/{kela}', [KelasController::class, 'destroy'])->name('kelas.destroy');

        Route::post('/siswa', [SiswaController::class, 'store'])->name('siswa.store');
        Route::put('/siswa/{siswa}', [SiswaController::class, 'update'])->name('siswa.update');
        Route::delete('/siswa/{siswa}', [SiswaController::class, 'destroy'])->name('siswa.destroy');
        Route::post('/siswa/import', [SiswaController::class, 'import'])->name('siswa.import');
    });

    // Akses baca Pos Pembayaran & Tagihan Siswa (Super Admin, Bendahara, Kepala Sekolah)
    Route::middleware('role:super_admin|bendahara|kepala_sekolah')->group(function () {
        Route::get('/pos-pembayaran', [PosPembayaranController::class, 'index'])->name('pos-pembayaran.index');
        Route::get('/tagihan', [TagihanMassalController::class, 'index'])->name('tagihan.index');
    });

    // Akses kelola Pos Pembayaran & Generate Tagihan Massal (Super Admin & Bendahara)
    Route::middleware('role:super_admin|bendahara')->group(function () {
        Route::post('/pos-pembayaran', [PosPembayaranController::class, 'store'])->name('pos-pembayaran.store');
        Route::put('/pos-pembayaran/{posPembayaran}', [PosPembayaranController::class, 'update'])->name('pos-pembayaran.update');
        Route::delete('/pos-pembayaran/{posPembayaran}', [PosPembayaranController::class, 'destroy'])->name('pos-pembayaran.destroy');

        Route::get('/tagihan-massal', [TagihanMassalController::class, 'create'])->name('tagihan-massal.create');
        Route::post('/tagihan-massal', [TagihanMassalController::class, 'store'])->name('tagihan-massal.store');
    });

    // Modul Kasir & Transaksi Pembayaran Siswa (Tata Usaha, Bendahara & Super Admin)
    Route::middleware('role:super_admin|tata_usaha|bendahara')->group(function () {
        Route::get('/kasir', [PembayaranController::class, 'index'])->name('kasir.index');
        Route::get('/kasir/cari-siswa', [PembayaranController::class, 'cariSiswa'])->name('kasir.cari-siswa');
        Route::get('/kasir/siswa/{siswa}', [PembayaranController::class, 'kasir'])->name('kasir.siswa');
        Route::post('/kasir/siswa/{siswa}', [PembayaranController::class, 'store'])->name('kasir.store');
        Route::post('/pembayaran/{kodeUrl}/ajukan-batal', [PembayaranController::class, 'ajukanPembatalan'])->name('pembayaran.ajukan-batal');
        Route::post('/pembayaran/{kodeUrl}/kirim-wa', [PembayaranController::class, 'kirimWa'])->name('pembayaran.kirim-wa');
    });

    // Persetujuan / Penolakan Pembatalan Transaksi (KHUSUS Bendahara)
    Route::middleware('role:bendahara')->group(function () {
        Route::post('/pembayaran/{kodeUrl}/setujui-batal', [PembayaranController::class, 'setujuiPembatalan'])->name('pembayaran.setujui-batal');
        Route::post('/pembayaran/{kodeUrl}/tolak-batal', [PembayaranController::class, 'tolakPembatalan'])->name('pembayaran.tolak-batal');
    });

    // Riwayat Transaksi, Detail Kuitansi, Cetak PDF A5 & Blokir Hapus Permanen
    Route::middleware('role:super_admin|tata_usaha|bendahara|kepala_sekolah')->group(function () {
        Route::get('/pembayaran', [PembayaranController::class, 'riwayat'])->name('pembayaran.index');
        Route::get('/pembayaran/{kodeUrl}', [PembayaranController::class, 'show'])->name('pembayaran.show');
        Route::get('/pembayaran/{kodeUrl}/pdf', [PembayaranController::class, 'cetakPdf'])->name('pembayaran.pdf');
        Route::delete('/pembayaran/{kodeUrl}', [PembayaranController::class, 'destroy'])->name('pembayaran.destroy');
    });

    // Pengaturan WhatsApp Gateway & Template Pesan (Super Admin)
    Route::middleware('role:super_admin')->group(function () {
        Route::get('/pengaturan/whatsapp', [WhatsappController::class, 'settings'])->name('whatsapp.settings');
        Route::put('/pengaturan/whatsapp', [WhatsappController::class, 'updateSettings'])->name('whatsapp.settings.update');
        Route::post('/pengaturan/whatsapp/test', [WhatsappController::class, 'sendTest'])->name('whatsapp.test');
    });

    // Log Pengiriman WhatsApp & Kirim Ulang (Super Admin & Bendahara)
    Route::middleware('role:super_admin|bendahara')->group(function () {
        Route::get('/whatsapp/logs', [WhatsappController::class, 'logs'])->name('whatsapp.logs');
        Route::post('/whatsapp/logs/{waLog}/resend', [WhatsappController::class, 'resend'])->name('whatsapp.logs.resend');
    });

    // Modul Kas Umum (baca: Admin, Bendahara, Kepsek; tulis: Admin & Bendahara)
    Route::middleware('role:super_admin|bendahara|kepala_sekolah')->group(function () {
        Route::get('/kas-umum', [KasUmumController::class, 'index'])->name('kas-umum.index');
        Route::get('/kas-umum/{kasUmum}/bukti', [KasUmumController::class, 'bukti'])->name('kas-umum.bukti');
    });

    Route::middleware('role:super_admin|bendahara')->group(function () {
        Route::post('/kas-umum', [KasUmumController::class, 'store'])->name('kas-umum.store');
        Route::put('/kas-umum/{kasUmum}', [KasUmumController::class, 'update'])->name('kas-umum.update');
        Route::delete('/kas-umum/{kasUmum}', [KasUmumController::class, 'destroy'])->name('kas-umum.destroy');
    });

    // Modul Laporan Keuangan & Rekap per Kelas (Admin, Bendahara, Kepala Sekolah)
    Route::middleware('role:super_admin|bendahara|kepala_sekolah')->prefix('laporan')->name('laporan.')->group(function () {
        Route::get('/', fn () => redirect()->route('laporan.arus-kas'))->name('index');
        Route::get('/arus-kas', [LaporanController::class, 'arusKas'])->name('arus-kas');
        Route::get('/arus-kas/pdf', [LaporanController::class, 'arusKasPdf'])->name('arus-kas.pdf');
        Route::get('/arus-kas/csv', [LaporanController::class, 'arusKasCsv'])->name('arus-kas.csv');
        Route::get('/rekap-kelas', [LaporanController::class, 'rekapKelas'])->name('rekap-kelas');
        Route::get('/rekap-kelas/pdf', [LaporanController::class, 'rekapKelasPdf'])->name('rekap-kelas.pdf');
        Route::get('/rekap-kelas/csv', [LaporanController::class, 'rekapKelasCsv'])->name('rekap-kelas.csv');
    });

    // Manajemen Pengguna & Pengaturan Profil/Tampilan Sekolah (KHUSUS Super Admin)
    Route::middleware('role:super_admin')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        Route::get('/pengaturan/sekolah', [SettingController::class, 'index'])->name('settings.index');
        Route::put('/pengaturan/sekolah', [SettingController::class, 'update'])->name('settings.update');
    });

    // Audit Log Aktivitas Sistem (KHUSUS Super Admin & Kepala Sekolah)
    Route::middleware('role:super_admin|kepala_sekolah')->group(function () {
        Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit-log.index');
    });

    // Portal Siswa / Orang Tua (KHUSUS role siswa — hanya melihat data miliknya sendiri)
    Route::middleware('role:siswa')->prefix('portal-siswa')->name('portal.siswa.')->group(function () {
        Route::get('/', [PortalSiswaController::class, 'index'])->name('index');
        Route::get('/kuitansi/{kodeUrl}', [PortalSiswaController::class, 'show'])->name('kuitansi');
        Route::get('/kuitansi/{kodeUrl}/pdf', [PortalSiswaController::class, 'cetakPdf'])->name('kuitansi.pdf');
    });
});

require __DIR__.'/auth.php';
