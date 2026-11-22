<?php

namespace App\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;

class BuatPesanan
{
    public function __construct(private PerbaruiKetersediaanMenu $ketersediaanMenu) {}

    /**
     * @param  array<int|string, int|string>  $pilihan
     */
    public function handle(array $pilihan, int $nomorMeja, string $metode, ?int $userId): int
    {
        $this->ketersediaanMenu->handle();

        $hasil = DB::transaction(function () use ($pilihan, $nomorMeja, $metode, $userId): array {
            if ($userId !== null) {
                $pesananLama = DB::table('pesanan')
                    ->where('user_id', $userId)
                    ->where('status', 'baru')
                    ->exists();

                if ($pesananLama) {
                    throw ValidationException::withMessages([
                        'pesanan' => 'Kamu masih memiliki pesanan berstatus Baru.',
                    ]);
                }
            }

            $daftarMenu = DB::table('menu')
                ->whereIn('id', array_keys($pilihan))
                ->where('is_active', true)
                ->where('status', 'tersedia')
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($daftarMenu->count() !== count($pilihan)) {
                throw ValidationException::withMessages([
                    'menu' => 'Ada menu yang tidak tersedia.',
                ]);
            }

            $resep = DB::table('resep')
                ->join('bahan', 'resep.bahan_id', '=', 'bahan.id')
                ->whereIn('resep.menu_id', array_keys($pilihan))
                ->where('resep.aktif', true)
                ->select('resep.menu_id', 'resep.bahan_id', 'resep.jumlah')
                ->get();

            foreach ($daftarMenu as $item) {
                if (! $resep->contains('menu_id', $item->id)) {
                    throw ValidationException::withMessages([
                        'menu' => $item->nama.' belum memiliki resep.',
                    ]);
                }
            }

            $kebutuhan = [];

            foreach ($resep as $item) {
                $jumlahPesan = (int) $pilihan[$item->menu_id];
                $jumlahBahan = (float) $item->jumlah * $jumlahPesan;

                $kebutuhan[$item->bahan_id] =
                    ($kebutuhan[$item->bahan_id] ?? 0) + $jumlahBahan;
            }

            $daftarBahan = DB::table('bahan')
                ->whereIn('id', array_keys($kebutuhan))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($kebutuhan as $bahanId => $jumlahButuh) {
                $bahan = $daftarBahan->get($bahanId);

                if ($bahan === null) {
                    throw ValidationException::withMessages([
                        'stok' => 'Data bahan resep tidak ditemukan.',
                    ]);
                }

                if ((float) $bahan->stok < $jumlahButuh) {
                    $this->ketersediaanMenu->handle();

                    return [
                        'pesanan_id' => null,
                        'stock_error' => 'Stok '.$bahan->nama.' tidak mencukupi.',
                    ];
                }
            }

            $subtotal = 0.0;
            $detail = [];
            $waktu = now();

            foreach ($daftarMenu as $item) {
                $jumlah = (int) $pilihan[$item->id];
                $harga = round((float) $item->harga, 2);
                $totalItem = round($harga * $jumlah, 2);
                $subtotal = round($subtotal + $totalItem, 2);

                $detail[] = [
                    'menu_id' => $item->id,
                    'jumlah' => $jumlah,
                    'harga' => $harga,
                    'subtotal' => $totalItem,
                    'created_at' => $waktu,
                    'updated_at' => $waktu,
                ];
            }

            $service = round($subtotal * 0.05, 2);
            $pajak = round(($subtotal + $service) * 0.10, 2);
            $total = round($subtotal + $service + $pajak, 2);

            $pesananId = DB::table('pesanan')->insertGetId([
                'nomor_pesanan' => 'PSN-'.$waktu->format('YmdHis').'-'.Str::upper(Str::random(4)),
                'user_id' => $userId,
                'nomor_meja' => $nomorMeja,
                'status' => 'baru',
                'subtotal' => $subtotal,
                'service' => $service,
                'pajak' => $pajak,
                'total' => $total,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ]);

            foreach ($detail as &$item) {
                $item['pesanan_id'] = $pesananId;
            }
            unset($item);

            DB::table('detail_pesanan')->insert($detail);

            $penggunaanBahan = [];

            foreach ($kebutuhan as $bahanId => $jumlahButuh) {
                $penggunaanBahan[] = [
                    'pesanan_id' => $pesananId,
                    'bahan_id' => $bahanId,
                    'jumlah' => $jumlahButuh,
                    'created_at' => $waktu,
                    'updated_at' => $waktu,
                ];

                DB::table('bahan')
                    ->where('id', $bahanId)
                    ->decrement('stok', $jumlahButuh);
            }

            DB::table('penggunaan_bahan_pesanan')->insert($penggunaanBahan);

            DB::table('pembayaran')->insert([
                'pesanan_id' => $pesananId,
                'metode' => $metode,
                'jumlah_bayar' => $total,
                'kembalian' => 0,
                'tanggal_bayar' => null,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ]);

            $this->ketersediaanMenu->handle();

            return [
                'pesanan_id' => $pesananId,
                'stock_error' => null,
            ];
        }, attempts: 5);

        if ($hasil['stock_error'] !== null) {
            throw ValidationException::withMessages([
                'stok' => $hasil['stock_error'],
            ]);
        }

        if ($hasil['pesanan_id'] === null) {
            throw new LogicException('Pembuatan pesanan tidak menghasilkan ID.');
        }

        return $hasil['pesanan_id'];
    }
}
