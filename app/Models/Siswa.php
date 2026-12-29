<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['kelas_id', 'user_id', 'nis', 'nama_lengkap', 'nama_wali', 'no_hp_wali', 'status'])]
class Siswa extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'siswa';

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function tagihanSiswa(): HasMany
    {
        return $this->hasMany(TagihanSiswa::class, 'siswa_id');
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'siswa_id');
    }

    public function waLogs(): HasMany
    {
        return $this->hasMany(WaLog::class, 'siswa_id');
    }

    public function scopeAktif($query)
    {
        return $query->where('status', 'aktif');
    }
}
