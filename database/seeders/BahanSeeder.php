<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BahanSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('bahan')->insert([
            [
                'kode' => 'B001',
                'nama' => 'Biji Kopi',
                'satuan' => 'g',
                'stok' => 1000,
                'stok_minimum' => 100,
                'harga_per_satuan' => 100,
            ],
            [
                'kode' => 'B002',
                'nama' => 'Susu',
                'satuan' => 'ml',
                'stok' => 2000,
                'stok_minimum' => 200,
                'harga_per_satuan' => 30,
            ],
            [
                'kode' => 'B003',
                'nama' => 'Cokelat',
                'satuan' => 'g',
                'stok' => 1000,
                'stok_minimum' => 100,
                'harga_per_satuan' => 80,
            ],
            [
                'kode' => 'B004',
                'nama' => 'Teh',
                'satuan' => 'g',
                'stok' => 500,
                'stok_minimum' => 50,
                'harga_per_satuan' => 50,
            ],
            [
                'kode' => 'B005',
                'nama' => 'Lemon',
                'satuan' => 'pcs',
                'stok' => 100,
                'stok_minimum' => 10,
                'harga_per_satuan' => 2000,
            ],
        ]);
    }
}
