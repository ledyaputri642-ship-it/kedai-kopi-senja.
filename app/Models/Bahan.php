<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bahan extends Model
{
    protected $table = 'bahan';

    protected $fillable = [
        'kode',
        'nama',
        'satuan',
        'stok',
        'stok_minimum',
        'harga_per_satuan',
        'harga_diperbarui',
    ];

    public function reseps(): HasMany
    {
        return $this->hasMany(Resep::class, 'bahan_id');
    }

    public function satuanDasar(): string
    {
        return match ($this->satuan) {
            'kg' => 'g',
            'liter' => 'ml',
            default => $this->satuan,
        };
    }

    public function hargaPerSatuanDasar(): float
    {
        return match ($this->satuan) {
            'kg', 'liter' => (float) $this->harga_per_satuan / 1000,
            default => (float) $this->harga_per_satuan,
        };
    }
}
