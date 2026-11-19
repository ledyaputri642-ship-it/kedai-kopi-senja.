<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        $tanggal = $request->validate([
            'mulai' => ['nullable', 'date_format:Y-m-d'],
            'selesai' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $mulai = $tanggal['mulai'] ?? now()->startOfMonth()->toDateString();
        $selesai = $tanggal['selesai'] ?? now()->toDateString();

        if ($mulai > $selesai) {
            return back()->withErrors(['periode' => 'Tanggal mulai tidak boleh melebihi tanggal selesai.']);
        }

        $penjualan = DB::table('detail_pesanan')
            ->join('pesanan', 'detail_pesanan.pesanan_id', '=', 'pesanan.id')
            ->join('pembayaran', 'pesanan.id', '=', 'pembayaran.pesanan_id')
            ->join('menu', 'detail_pesanan.menu_id', '=', 'menu.id')
            ->whereDate('pembayaran.tanggal_bayar', '>=', $mulai)
            ->whereDate('pembayaran.tanggal_bayar', '<=', $selesai)
            ->where('pesanan.status', 'selesai')
            ->whereNotNull('pembayaran.tanggal_bayar')
            ->select(
                'menu.nama',
                DB::raw('SUM(detail_pesanan.jumlah) as total_terjual'),
                DB::raw('SUM(detail_pesanan.subtotal) as total_penjualan')
            )
            ->groupBy('menu.id', 'menu.nama')
            ->orderByDesc('total_penjualan')
            ->get();

        $totalPenjualan = (float) $penjualan->sum('total_penjualan');

        $bahanMenipis = DB::table('bahan')
            ->whereColumn('stok', '<=', 'stok_minimum')
            ->orderBy('nama')
            ->get();

        $margin = DB::table('menu')
            ->select('menu.id', 'menu.nama', 'menu.harga')
            ->selectSub(function ($query) {
                $query->from('resep')
                    ->join('bahan', 'resep.bahan_id', '=', 'bahan.id')
                    ->whereColumn('resep.menu_id', 'menu.id')
                    ->where('resep.aktif', true)
                    ->selectRaw('COALESCE(SUM(resep.jumlah * CASE WHEN bahan.satuan IN (?, ?) THEN bahan.harga_per_satuan / 1000 ELSE bahan.harga_per_satuan END), 0)', ['kg', 'liter']);
            }, 'hpp')
            ->get()
            ->map(function ($item) {
                $item->hpp = round((float) $item->hpp, 2);
                $item->margin = round((float) $item->harga - $item->hpp, 2);
                $item->persentase_margin = $item->harga > 0
                    ? ($item->margin / $item->harga) * 100
                    : 0;

                return $item;
            })
            ->sortByDesc('margin')
            ->values();

        return view('laporan.index', compact(
            'mulai',
            'selesai',
            'penjualan',
            'totalPenjualan',
            'bahanMenipis',
            'margin'
        ));
    }
}
