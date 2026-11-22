<?php

namespace App\Http\Controllers;

use App\Actions\PerbaruiKetersediaanMenu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PesananKasirController extends Controller
{
    public function index()
    {
        $pesanan = DB::table('pesanan')
            ->leftJoin('users', 'pesanan.user_id', '=', 'users.id')
            ->select('pesanan.*', 'users.name as nama_pelanggan')
            ->orderByRaw("CASE WHEN pesanan.status = 'baru' THEN 0 WHEN pesanan.status = 'diproses' THEN 1 ELSE 2 END")
            ->orderByDesc('pesanan.created_at')
            ->paginate(15);

        return view('kasir.pesanan.index', compact('pesanan'));
    }

    public function show($id)
    {
        $pesanan = DB::table('pesanan')
            ->leftJoin('users', 'pesanan.user_id', '=', 'users.id')
            ->leftJoin('pembayaran', 'pesanan.id', '=', 'pembayaran.pesanan_id')
            ->where('pesanan.id', $id)
            ->select(
                'pesanan.*',
                'users.name as nama_pelanggan',
                'pembayaran.metode',
                'pembayaran.jumlah_bayar',
                'pembayaran.kembalian',
                'pembayaran.tanggal_bayar'
            )
            ->first();

        abort_if(! $pesanan, 404);

        $detail = DB::table('detail_pesanan')
            ->join('menu', 'detail_pesanan.menu_id', '=', 'menu.id')
            ->where('detail_pesanan.pesanan_id', $id)
            ->select(
                'menu.nama',
                'detail_pesanan.jumlah',
                'detail_pesanan.harga',
                'detail_pesanan.subtotal'
            )
            ->get();

        return view('kasir.pesanan.show', compact('pesanan', 'detail'));
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:diproses,selesai',
        ]);

        DB::transaction(function () use ($request, $id) {
            $pesanan = DB::table('pesanan')
                ->where('id', $id)
                ->lockForUpdate()
                ->first();

            abort_if(! $pesanan, 404);

            $transisi = [
                'baru' => 'diproses',
                'diproses' => 'selesai',
            ];

            if (($transisi[$pesanan->status] ?? null) !== $request->status) {
                throw ValidationException::withMessages([
                    'status' => 'Perubahan status tidak sesuai urutan.',
                ]);
            }

            DB::table('pesanan')->where('id', $id)->update([
                'status' => $request->status,
                'updated_at' => now(),
            ]);

            if ($request->status === 'selesai') {
                DB::table('pembayaran')
                    ->where('pesanan_id', $id)
                    ->whereNull('tanggal_bayar')
                    ->update([
                        'tanggal_bayar' => now(),
                        'updated_at' => now(),
                    ]);
            }
        });

        return redirect()->route('kasir.pesanan.show', $id)
            ->with('success', 'Status pesanan berhasil diperbarui.');
    }

    public function cancel(PerbaruiKetersediaanMenu $ketersediaanMenu, int $id): RedirectResponse
    {
        DB::transaction(function () use ($id, $ketersediaanMenu): void {
            $pesanan = DB::table('pesanan')
                ->where('id', $id)
                ->lockForUpdate()
                ->first();

            abort_if(! $pesanan, 404);

            if ($pesanan->status !== 'baru') {
                throw ValidationException::withMessages([
                    'pesanan' => 'Hanya pesanan berstatus Baru yang dapat dibatalkan.',
                ]);
            }

            $penggunaanBahan = DB::table('penggunaan_bahan_pesanan')
                ->where('pesanan_id', $id)
                ->orderBy('bahan_id')
                ->lockForUpdate()
                ->get();

            if ($penggunaanBahan->isEmpty()) {
                throw ValidationException::withMessages([
                    'pesanan' => 'Catatan pemakaian bahan tidak ditemukan. Pembatalan otomatis dihentikan agar stok tidak salah; periksa pesanan secara manual.',
                ]);
            }

            $bahan = DB::table('bahan')
                ->whereIn('id', $penggunaanBahan->pluck('bahan_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($penggunaanBahan as $penggunaan) {
                if (! $bahan->has($penggunaan->bahan_id)) {
                    throw ValidationException::withMessages([
                        'pesanan' => 'Data bahan tidak lengkap. Pengembalian stok perlu diperiksa manual.',
                    ]);
                }

                DB::table('bahan')
                    ->where('id', $penggunaan->bahan_id)
                    ->increment('stok', $penggunaan->jumlah);
            }

            DB::table('pesanan')->where('id', $id)->update([
                'status' => 'dibatalkan',
                'updated_at' => now(),
            ]);

            $ketersediaanMenu->handle();
        });

        return redirect()->route('kasir.pesanan.index')
            ->with('success', 'Pesanan dibatalkan dan stok dikembalikan.');
    }
}
