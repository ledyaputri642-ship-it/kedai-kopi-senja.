<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StokMasuk extends Model
{
    protected $table = 'stok_masuk';

    public $timestamps = false;

    protected $fillable = [
        'bahan_id',
        'user_id',
        'jumlah',
        'tanggal',
        'keterangan',
    ];

    public function bahan()
    {
        return $this->belongsTo(Bahan::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
