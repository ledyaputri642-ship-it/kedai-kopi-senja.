<?php

namespace App\Http\Controllers;

use App\Models\Bahan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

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
            return back()->withErrors([
                'periode' => 'Tanggal mulai tidak boleh melebihi tanggal selesai.',
            ]);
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

        $bahanMenipis = Bahan::query()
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
                    ->selectRaw(
                        'COALESCE(SUM(resep.jumlah * CASE WHEN bahan.satuan IN (?, ?) THEN bahan.harga_per_satuan / 1000 ELSE bahan.harga_per_satuan END), 0)',
                        ['kg', 'liter']
                    );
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
            'mulai', 'selesai', 'penjualan', 'totalPenjualan',
            'bahanMenipis', 'margin'
        ));
    }

    public function sinkronkanHargaSupplier()
    {
        $url = rtrim((string) config('layanan.url'), '/');
        $key = (string) config('layanan.api_key');

        if ($url === '' || $key === '') {
            return back()->withErrors([
                'supplier' => 'Konfigurasi API supplier belum tersedia.',
            ]);
        }

        try {
            $response = Http::acceptJson()
                ->withHeaders(['X-API-Key' => $key])
                ->timeout(25)
                ->get($url);

            if (! $response->successful()) {
                return back()->withErrors([
                    'supplier' => 'Supplier gagal memberikan data harga. HTTP '.$response->status(),
                ]);
            }

            $payload = $response->json();

            if (! is_array($payload)) {
                return back()->withErrors([
                    'supplier' => 'Format data harga dari supplier tidak valid.',
                ]);
            }

            $items = $this->cariDaftarHarga($payload);

            if ($items === []) {
                return back()->withErrors([
                    'supplier' => 'Daftar harga bahan tidak ditemukan pada respons API.',
                ]);
            }

            $berhasil = 0;
            $dilewati = 0;

            DB::transaction(function () use ($items, &$berhasil, &$dilewati) {
                foreach ($items as $item) {
                    if (! is_array($item)) {
                        $dilewati++;

                        continue;
                    }

                    $data = isset($item['bahan']) && is_array($item['bahan'])
                        ? array_merge($item, $item['bahan'])
                        : $item;

                    $kode = $data['kode_bahan'] ?? $data['kode'] ?? $data['code'] ?? null;
                    $nama = $data['nama_bahan'] ?? $data['nama'] ?? $data['name'] ?? null;
                    $harga = $data['harga_per_satuan'] ?? $data['harga'] ?? $data['price'] ?? $data['unit_price'] ?? null;

                    if (! is_numeric($harga) || (float) $harga < 0) {
                        $dilewati++;

                        continue;
                    }

                    $bahan = null;

                    if ($kode) {
                        $bahan = DB::table('bahan')->where('kode', $kode)->first();
                    }

                    if (! $bahan && $nama) {
                        $bahan = DB::table('bahan')
                            ->whereRaw('LOWER(TRIM(nama)) = ?', [mb_strtolower(trim($nama))])
                            ->first();
                    }

                    if (! $bahan) {
                        $dilewati++;

                        continue;
                    }

                    DB::table('bahan')->where('id', $bahan->id)->update([
                        'harga_per_satuan' => $harga,
                        'harga_diperbarui' => now(),
                        'updated_at' => now(),
                    ]);

                    $berhasil++;
                }
            });

            if ($berhasil === 0) {
                return back()->withErrors([
                    'supplier' => 'Tidak ada harga yang cocok dengan data bahan di sistem. Periksa format respons API supplier.',
                ]);
            }

            return back()->with(
                'success',
                "Sinkronisasi selesai: {$berhasil} harga diperbarui, {$dilewati} data dilewati."
            );
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors([
                'supplier' => 'Sinkronisasi gagal. Periksa koneksi dan respons API supplier.',
            ]);
        }
    }

    private function cariDaftarHarga(array $payload): array
    {
        if (array_is_list($payload)) {
            return $payload;
        }

        foreach (['data', 'harga_bahan', 'items', 'results'] as $key) {
            if (isset($payload[$key]) && is_array($payload[$key])) {
                $hasil = $this->cariDaftarHarga($payload[$key]);
                if ($hasil !== []) {
                    return $hasil;
                }
            }
        }

        foreach ($payload as $value) {
            if (is_array($value)) {
                $hasil = $this->cariDaftarHarga($value);
                if ($hasil !== []) {
                    return $hasil;
                }
            }
        }

        return [];
    }
}
