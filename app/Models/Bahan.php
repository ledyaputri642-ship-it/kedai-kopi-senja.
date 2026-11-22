<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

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

    public function labelPembaruanHarga(): string
    {
        if (! $this->harga_diperbarui) {
            return 'Belum diperbarui';
        }

        return Carbon::parse($this->harga_diperbarui)
            ->locale('id')
            ->translatedFormat('d F Y');
    }
}
