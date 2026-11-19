<?php

namespace App\Actions;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class PerbaruiKetersediaanMenu
{
    public function handle(): void
    {
        DB::table('menu')
            ->where('status', 'tersedia')
            ->whereExists(function (Builder $query) {
                $query->selectRaw('1')
                    ->from('resep')
                    ->join('bahan', 'resep.bahan_id', '=', 'bahan.id')
                    ->whereColumn('resep.menu_id', 'menu.id')
                    ->where('resep.aktif', true)
                    ->whereColumn('bahan.stok', '<', 'resep.jumlah');
            })
            ->update([
                'status' => 'habis',
                'updated_at' => now(),
            ]);
    }
}
