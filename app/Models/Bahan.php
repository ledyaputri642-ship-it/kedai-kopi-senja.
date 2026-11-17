<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
}
