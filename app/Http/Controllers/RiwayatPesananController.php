<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RiwayatPesananController extends Controller
{
    public function index(): View
    {
        $pesanan = DB::table('pesanan')
            ->where('user_id', auth()->id())
            ->orderByDesc('created_at')
            ->paginate(10);

        return view('pelanggan.riwayat-pesanan', compact('pesanan'));
    }

    public function show(int $id): View
    {
        $pesanan = DB::table('pesanan')
            ->leftJoin('pembayaran', 'pesanan.id', '=', 'pembayaran.pesanan_id')
            ->where('pesanan.id', $id)
            ->where('pesanan.user_id', auth()->id())
            ->select('pesanan.*', 'pembayaran.metode', 'pembayaran.jumlah_bayar', 'pembayaran.kembalian', 'pembayaran.tanggal_bayar')
            ->first();

        abort_if(!$pesanan, 404);

        $detail = DB::table('detail_pesanan')
            ->join('menu', 'detail_pesanan.menu_id', '=', 'menu.id')
            ->where('detail_pesanan.pesanan_id', $id)
            ->select('menu.nama', 'detail_pesanan.jumlah', 'detail_pesanan.harga', 'detail_pesanan.subtotal')
            ->get();

        return view('pelanggan.detail-pesanan', compact('pesanan', 'detail'));
    }
}