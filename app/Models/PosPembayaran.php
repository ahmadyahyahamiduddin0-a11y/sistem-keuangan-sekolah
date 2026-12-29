<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nama_pos', 'tipe', 'nominal_default'])]
class PosPembayaran extends Model
{
    use HasFactory;

    protected $table = 'pos_pembayaran';

    protected function casts(): array
    {
        return [
            'nominal_default' => 'decimal:2',
        ];
    }

    public function tagihanSiswa(): HasMany
    {
        return $this->hasMany(TagihanSiswa::class, 'pos_pembayaran_id');
    }
}
