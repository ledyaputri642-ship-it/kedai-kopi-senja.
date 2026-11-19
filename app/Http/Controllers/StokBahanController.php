<?php

namespace App\Http\Controllers;

use App\Models\Bahan;
use Illuminate\Http\Request;

class StokBahanController extends Controller
{
    public function index(Request $request)
    {
        $query = Bahan::query()->orderBy('nama');

        if ($request->filled('cari')) {
            $cari = trim($request->cari);

            $query->where('nama', 'like', '%'.$cari.'%');
        }

        if ($request->status === 'menipis') {
            $query->where('stok', '>', 0)
                ->whereColumn('stok', '<=', 'stok_minimum');
        } elseif ($request->status === 'habis') {
            $query->where('stok', '<=', 0);
        }

        $bahan = $query->get();

        $jumlahTersedia = Bahan::whereColumn('stok', '>', 'stok_minimum')->count();

        $jumlahMenipis = Bahan::where('stok', '>', 0)
            ->whereColumn('stok', '<=', 'stok_minimum')
            ->count();

        $jumlahHabis = Bahan::where('stok', '<=', 0)->count();

        return view('stok-bahan.index', compact(
            'bahan',
            'jumlahTersedia',
            'jumlahMenipis',
            'jumlahHabis'
        ));
    }
}
