<?php

namespace App\Actions;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class PerbaruiKetersediaanMenu
{
    public function handle(): void
    {
        $adaBahanTidakCukup = function (Builder $query): void {
            $query->selectRaw('1')
                ->from('resep')
                ->join('bahan', 'resep.bahan_id', '=', 'bahan.id')
                ->whereColumn('resep.menu_id', 'menu.id')
                ->where('resep.aktif', true)
                ->whereColumn('bahan.stok', '<', 'resep.jumlah');
        };

        DB::table('menu')
            ->where('status', '!=', 'habis')
            ->whereExists($adaBahanTidakCukup)
            ->update([
                'status' => 'habis',
                'updated_at' => now(),
            ]);

        DB::table('menu')
            ->where('status', '!=', 'tersedia')
            ->whereNotExists($adaBahanTidakCukup)
            ->update([
                'status' => 'tersedia',
                'updated_at' => now(),
            ]);
    }
}
