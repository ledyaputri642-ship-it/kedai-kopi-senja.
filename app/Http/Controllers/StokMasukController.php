<?php

namespace App\Http\Controllers;

use App\Actions\PerbaruiKetersediaanMenu;
use App\Models\Bahan;
use App\Models\StokMasuk;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StokMasukController extends Controller
{
    public function index()
    {
        $stokMasuk = StokMasuk::with(['bahan', 'user'])
            ->orderByDesc('tanggal')
            ->get();

        return view('stok.index', compact('stokMasuk'));
    }

    public function create()
    {
        $bahan = Bahan::orderBy('nama')->get();

        return view('stok.create', compact('bahan'));
    }

    public function store(Request $request, PerbaruiKetersediaanMenu $ketersediaanMenu): RedirectResponse
    {
        $data = $request->validate([
            'bahan_id' => 'required|exists:bahan,id',
            'jumlah' => 'required|numeric|gt:0',
            'tanggal' => 'required|date',
            'keterangan' => 'nullable|string|max:1000',
        ]);

        DB::transaction(function () use ($data, $ketersediaanMenu): void {
            $bahan = Bahan::whereKey($data['bahan_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $stokMasuk = StokMasuk::create([
                'bahan_id' => $bahan->id,
                'user_id' => auth()->id(),
                'jumlah' => $data['jumlah'],
                'tanggal' => $data['tanggal'],
                'keterangan' => $data['keterangan'] ?? null,
            ]);

            if (! $stokMasuk->exists) {
                throw new \RuntimeException('Catatan stok masuk gagal disimpan.');
            }

            $berhasil = DB::table('bahan')
                ->where('id', $bahan->id)
                ->increment('stok', $data['jumlah']);

            if (! $berhasil) {
                throw new \RuntimeException('Stok bahan gagal diperbarui.');
            }

            $ketersediaanMenu->handle();
        });

        return redirect()
            ->route('stok.index')
            ->with('success', 'Stok bahan berhasil ditambahkan.');
    }
}
