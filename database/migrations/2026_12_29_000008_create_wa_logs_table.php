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
        Schema::create('wa_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')
                ->nullable()
                ->constrained('siswa')
                ->nullOnDelete();
            $table->string('no_tujuan', 30);
            $table->enum('jenis_pesan', ['kuitansi', 'pengingat', 'rekap_harian', 'lainnya'])->default('lainnya')->index();
            $table->text('isi_pesan');
            $table->enum('status', ['pending', 'terkirim', 'gagal'])->default('pending')->index();
            $table->text('response_api')->nullable();
            $table->foreignId('dikirim_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wa_logs');
    }
};
