<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'kode_kuitansi',
    'user_id',
    'siswa_id',
    'tagihan_siswa_id',
    'nominal_bayar',
    'tanggal_bayar',
    'metode',
    'keterangan',
    'status_pembatalan',
    'alasan_pembatalan',
    'diajukan_oleh',
    'diajukan_at',
    'disetujui_oleh',
    'disetujui_at',
])]
class Pembayaran extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'pembayaran';

    protected function casts(): array
    {
        return [
            'nominal_bayar' => 'decimal:2',
            'tanggal_bayar' => 'date',
            'diajukan_at' => 'datetime',
            'disetujui_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function tagihanSiswa(): BelongsTo
    {
        return $this->belongsTo(TagihanSiswa::class, 'tagihan_siswa_id');
    }

    public function pengajuBatal(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diajukan_oleh');
    }

    public function penyetujuBatal(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    /**
     * Encode kode kuitansi (mengandung '/') agar aman di URL route.
     */
    public function getKodeUrlAttribute(): string
    {
        return str_replace('/', '-', $this->kode_kuitansi);
    }

    public static function decodeKodeUrl(string $kodeUrl): string
    {
        return str_replace('-', '/', $kodeUrl);
    }
}
