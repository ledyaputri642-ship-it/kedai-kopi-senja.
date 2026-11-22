<?php

namespace App\Http\Controllers;

use App\Actions\BuatPesanan;
use App\Actions\PerbaruiKetersediaanMenu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PesananController extends Controller
{
    public function create(PerbaruiKetersediaanMenu $ketersediaanMenu): View
    {
        $ketersediaanMenu->handle();

        $menu = DB::table('menu')
            ->where('is_active', true)
            ->where('status', 'tersedia')
            ->whereExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('resep')
                    ->where('resep.aktif', true)
                    ->whereColumn('resep.menu_id', 'menu.id');
            })
            ->orderBy('nama')
            ->get();

        return view('pesanan-pelanggan', compact('menu'));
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
            ->filter(fn ($jumlah) => (int) $jumlah > 0)
            ->map(fn ($jumlah) => (int) $jumlah);

        if ($pilihan->isEmpty()) {
            throw ValidationException::withMessages([
                'jumlah' => 'Pilih minimal satu menu.',
            ]);
        }

        $userId = auth()->id();

        $buatPesanan->handle(
            $pilihan->all(),
            (int) $data['nomor_meja'],
            $data['metode'],
            $userId === null ? null : (int) $userId,
        );

        return redirect()
            ->route('pesanan.create')
            ->with('success', 'Pesanan berhasil dibuat.');
    }
}
