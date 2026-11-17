<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Menu extends Model
{
    protected $table = 'menu';

    protected $fillable = [
        'kode',
        'nama',
        'deskripsi',
        'harga',
        'gambar',
        'status',
        'kategori_menu_id',
    ];

    public function kategoriMenu(): BelongsTo
    {
        return $this->belongsTo(KategoriMenu::class, 'kategori_menu_id');
    }
}
