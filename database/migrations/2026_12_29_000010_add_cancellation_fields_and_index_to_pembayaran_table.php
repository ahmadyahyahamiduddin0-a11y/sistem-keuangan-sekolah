<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('pembayaran', function (Blueprint $table) {
            // Izinkan banyak item dalam satu transaksi keranjang berbagi nomor kuitansi yang sama
            $table->dropUnique('pembayaran_kode_kuitansi_unique');
            $table->index('kode_kuitansi', 'pembayaran_kode_kuitansi_index');

            // Kolom alur pengajuan & persetujuan pembatalan transaksi
            $table->enum('status_pembatalan', ['aktif', 'pengajuan_batal', 'dibatalkan'])
                ->default('aktif')
                ->after('keterangan')
                ->index();
            $table->text('alasan_pembatalan')->nullable()->after('status_pembatalan');
            $table->foreignId('diajukan_oleh')
                ->nullable()
                ->after('alasan_pembatalan')
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('diajukan_at')->nullable()->after('diajukan_oleh');
            $table->foreignId('disetujui_oleh')
                ->nullable()
                ->after('diajukan_at')
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('disetujui_at')->nullable()->after('disetujui_oleh');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pembayaran', function (Blueprint $table) {
            $table->dropConstrainedForeignId('disetujui_oleh');
            $table->dropConstrainedForeignId('diajukan_oleh');
            $table->dropColumn([
                'disetujui_at',
                'diajukan_at',
                'alasan_pembatalan',
                'status_pembatalan',
            ]);
            $table->dropIndex('pembayaran_kode_kuitansi_index');
            $table->unique('kode_kuitansi', 'pembayaran_kode_kuitansi_unique');
        });
    }
};
