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
        Schema::create('tagihan_siswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')
                ->constrained('siswa')
                ->cascadeOnDelete();
            $table->foreignId('pos_pembayaran_id')
                ->constrained('pos_pembayaran')
                ->restrictOnDelete();
            $table->unsignedTinyInteger('bulan')->nullable();
            $table->unsignedSmallInteger('tahun');
            $table->decimal('nominal_tagihan', 15, 2);
            $table->decimal('total_terbayar', 15, 2)->default(0);
            $table->enum('status', ['belum', 'cicil', 'lunas'])->default('belum')->index();
            $table->timestamps();

            $table->index(['siswa_id', 'pos_pembayaran_id', 'tahun', 'bulan'], 'tagihan_siswa_lookup_idx');
            $table->index(['siswa_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tagihan_siswa');
    }
};
