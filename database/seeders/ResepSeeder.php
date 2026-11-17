<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ResepSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('resep')->insert([
            // Cappuccino
            ['menu_id' => 1, 'bahan_id' => 1, 'jumlah' => 18],
            ['menu_id' => 1, 'bahan_id' => 2, 'jumlah' => 150],

            // Americano
            ['menu_id' => 2, 'bahan_id' => 1, 'jumlah' => 18],

            // Hot Chocolate
            ['menu_id' => 3, 'bahan_id' => 2, 'jumlah' => 150],
            ['menu_id' => 3, 'bahan_id' => 3, 'jumlah' => 25],

            // Iced Lemon Tea
            ['menu_id' => 4, 'bahan_id' => 4, 'jumlah' => 10],
            ['menu_id' => 4, 'bahan_id' => 5, 'jumlah' => 1],
        ]);
    }
}
