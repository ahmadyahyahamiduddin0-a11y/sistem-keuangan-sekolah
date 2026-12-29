<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'siswa_id',
    'pos_pembayaran_id',
    'bulan',
    'tahun',
    'nominal_tagihan',
    'total_terbayar',
    'status',
])]
class TagihanSiswa extends Model
{
    use HasFactory;

    protected $table = 'tagihan_siswa';

    protected function casts(): array
    {
        return [
            'bulan' => 'integer',
            'tahun' => 'integer',
            'nominal_tagihan' => 'decimal:2',
            'total_terbayar' => 'decimal:2',
        ];
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function posPembayaran(): BelongsTo
    {
        return $this->belongsTo(PosPembayaran::class, 'pos_pembayaran_id');
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'tagihan_siswa_id');
    }

    public function getSisaTagihanAttribute(): float
    {
        return max(0, (float) $this->nominal_tagihan - (float) $this->total_terbayar);
    }
}
