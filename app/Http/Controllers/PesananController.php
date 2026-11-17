<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

class PesananController extends Controller
{
    public function create()
    {
        $menu = DB::table('menu')
            ->where('status', 'tersedia')
            ->whereExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('resep')
                    ->whereColumn('resep.menu_id', 'menu.id');
            })
            ->orderBy('nama')
            ->get();

        return view('pesanan-pelanggan', compact('menu'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nomor_meja' => 'required|integer|min:1|max:10',
            'metode' => 'required|in:tunai,qris',
            'jumlah' => 'required|array',
            'jumlah.*' => 'nullable|integer|min:0',
        ]);

        $pilihan = collect($request->jumlah)
            ->filter(function ($jumlah) {
                return (int) $jumlah > 0;
            });

        if ($pilihan->isEmpty()) {
            throw ValidationException::withMessages([
                'jumlah' => 'Pilih minimal satu menu.',
            ]);
        }

        DB::transaction(function () use ($request, $pilihan) {

            $userId = auth()->id();

            $pesananLama = DB::table('pesanan')
                ->where('user_id', $userId)
                ->where('status', 'baru')
                ->exists();

            if ($pesananLama) {
                throw ValidationException::withMessages([
                    'pesanan' => 'Kamu masih memiliki pesanan berstatus Baru.',
                ]);
            }

            $daftarMenu = DB::table('menu')
                ->whereIn('id', $pilihan->keys())
                ->where('status', 'tersedia')
                ->get()
                ->keyBy('id');

            if ($daftarMenu->count() !== $pilihan->count()) {
                throw ValidationException::withMessages([
                    'menu' => 'Ada menu yang tidak tersedia.',
                ]);
            }

            $resep = DB::table('resep')
                ->join('bahan', 'resep.bahan_id', '=', 'bahan.id')
                ->whereIn('resep.menu_id', $pilihan->keys())
                ->select(
                    'resep.menu_id',
                    'resep.bahan_id',
                    'resep.jumlah',
                    'bahan.nama',
                    'bahan.stok'
                )
                ->get();

            foreach ($daftarMenu as $item) {
                if (!$resep->contains('menu_id', $item->id)) {
                    throw ValidationException::withMessages([
                        'menu' => $item->nama . ' belum memiliki resep.',
                    ]);
                }
            }

            $kebutuhan = [];

            foreach ($resep as $item) {
                $jumlahPesan = (int) $pilihan[$item->menu_id];
                $totalBahan = $item->jumlah * $jumlahPesan;

                $kebutuhan[$item->bahan_id] =
                    ($kebutuhan[$item->bahan_id] ?? 0) + $totalBahan;
            }

            $daftarBahan = DB::table('bahan')
                ->whereIn('id', array_keys($kebutuhan))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($kebutuhan as $bahanId => $jumlahButuh) {
                $bahan = $daftarBahan[$bahanId];

                if ($bahan->stok < $jumlahButuh) {
                    throw ValidationException::withMessages([
                        'stok' => 'Stok ' . $bahan->nama . ' tidak mencukupi.',
                    ]);
                }
            }

            $subtotal = 0;
            $detail = [];

            foreach ($daftarMenu as $item) {
                $jumlah = (int) $pilihan[$item->id];
                $harga = $item->harga;
                $totalItem = $harga * $jumlah;

                $subtotal += $totalItem;

                $detail[] = [
                    'menu_id' => $item->id,
                    'jumlah' => $jumlah,
                    'harga' => $harga,
                    'subtotal' => $totalItem,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            $service = $subtotal * 0.05;
            $pajak = ($subtotal + $service) * 0.10;
            $total = $subtotal + $service + $pajak;

            $pesananId = DB::table('pesanan')->insertGetId([
                'nomor_pesanan' => 'PSN-' . now()->format('YmdHis') . '-' . Str::upper(Str::random(4)),
                'user_id' => $userId,
                'nomor_meja' => $request->nomor_meja,
                'status' => 'baru',
                'subtotal' => $subtotal,
                'service' => $service,
                'pajak' => $pajak,
                'total' => $total,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($detail as &$item) {
                $item['pesanan_id'] = $pesananId;
            }

            DB::table('detail_pesanan')->insert($detail);

            foreach ($kebutuhan as $bahanId => $jumlahButuh) {
                DB::table('bahan')
                    ->where('id', $bahanId)
                    ->decrement('stok', $jumlahButuh);
            }

            DB::table('pembayaran')->insert([
                'pesanan_id' => $pesananId,
                'metode' => $request->metode,
                'jumlah_bayar' => $total,
                'kembalian' => 0,
                'tanggal_bayar' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return redirect()
            ->route('pesanan.create')
            ->with('success', 'Pesanan berhasil dibuat.');
    }
}
