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
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id();
            $table->string('kode_kuitansi', 50)->unique();
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->foreignId('siswa_id')
                ->constrained('siswa')
                ->restrictOnDelete();
            $table->foreignId('tagihan_siswa_id')
                ->constrained('tagihan_siswa')
                ->restrictOnDelete();
            $table->decimal('nominal_bayar', 15, 2);
            $table->date('tanggal_bayar')->index();
            $table->enum('metode', ['tunai', 'transfer'])->default('tunai');
            $table->text('keterangan')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};
