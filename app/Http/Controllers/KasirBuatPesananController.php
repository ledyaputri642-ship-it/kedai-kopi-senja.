<?php

namespace App\Http\Controllers;

use App\Actions\BuatPesanan;
use App\Actions\PerbaruiKetersediaanMenu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class KasirBuatPesananController extends Controller
{
    public function create(PerbaruiKetersediaanMenu $ketersediaanMenu): View
    {
        $ketersediaanMenu->handle();

        $menu = DB::table('menu')
            ->where('is_active', true)
            ->where('status', 'tersedia')
            ->whereExists(function ($query) {
                $query->selectRaw('1')
                    ->from('resep')
                    ->where('resep.aktif', true)
                    ->whereColumn('resep.menu_id', 'menu.id');
            })
            ->orderBy('nama')
            ->get();

        return view('kasir.pesanan.create', compact('menu'));
    }

    public function store(Request $request, BuatPesanan $buatPesanan): RedirectResponse
    {
        $data = $request->validate([
            'nomor_meja' => 'required|integer|min:1|max:10',
            'metode' => 'required|in:tunai,qris',
            'jumlah' => 'required|array',
            'jumlah.*' => 'nullable|integer|min:0',
        ]);

        $pilihan = collect($data['jumlah'])
            ->filter(fn ($jumlah) => (int) $jumlah > 0);

        if ($pilihan->isEmpty()) {
            throw ValidationException::withMessages([
                'jumlah' => 'Pilih minimal satu menu.',
            ]);
        }

        $pesananId = $buatPesanan->handle(
            $pilihan->map(fn ($jumlah) => (int) $jumlah)->all(),
            (int) $data['nomor_meja'],
            $data['metode'],
            null,
        );

        return redirect()
            ->route('kasir.pesanan.show', $pesananId)
            ->with('success', 'Pesanan berhasil dibuat. Stok bahan telah diperbarui.');
    }
}
