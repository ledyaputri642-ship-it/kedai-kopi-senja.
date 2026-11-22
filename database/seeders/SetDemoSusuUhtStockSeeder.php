<?php

namespace Database\Seeders;

use App\Models\Bahan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SetDemoSusuUhtStockSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $susuUht = Bahan::query()
                ->where('kode', 'BHN-003')
                ->lockForUpdate()
                ->first();

            if ($susuUht === null) {
                throw new RuntimeException('Bahan resmi BHN-003 tidak ditemukan. Jalankan import bahan.csv terlebih dahulu.');
            }

            if (mb_strtolower(trim($susuUht->nama), 'UTF-8') !== 'susu uht') {
                throw new RuntimeException('Kode BHN-003 tidak terdaftar sebagai Susu UHT; stok demo tidak diubah.');
            }

            if ($susuUht->satuan !== 'ml') {
                throw new RuntimeException('Satuan BHN-003 harus ml sebelum stok demo ditetapkan.');
            }

            if ((float) $susuUht->stok !== 300.0) {
                $susuUht->stok = '300.00';
                $susuUht->save();
            }
        });
    }
}
