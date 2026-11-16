<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('menu')->insert([
            [
                'kode' => 'M001',
                'nama' => 'Cappuccino',
                'deskripsi' => 'Kopi espresso dengan susu dan foam.',
                'harga' => 25000,
                'status' => 'tersedia',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'kode' => 'M002',
                'nama' => 'Americano',
                'deskripsi' => 'Kopi espresso dengan tambahan air.',
                'harga' => 20000,
                'status' => 'tersedia',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'kode' => 'M003',
                'nama' => 'Hot Chocolate',
                'deskripsi' => 'Minuman cokelat hangat.',
                'harga' => 22000,
                'status' => 'tersedia',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'kode' => 'M004',
                'nama' => 'Iced Lemon Tea',
                'deskripsi' => 'Teh lemon segar dengan es.',
                'harga' => 18000,
                'status' => 'tersedia',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}