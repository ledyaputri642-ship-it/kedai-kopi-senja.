@extends('layouts.manajer')

@section('title', 'Data Bahan')
@section('heading', 'Data Bahan dan Persediaan')

@section('content')
<style>
.bahan-head{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:18px}
.bahan-card{background:white;border:1px solid #eee5dc;border-radius:10px;padding:17px;margin-bottom:16px}
.bahan-btn{display:inline-block;padding:9px 13px;border-radius:6px;background:#493329;color:white;text-decoration:none}
.bahan-status{font-weight:700}
.bahan-menipis{color:#a65b19}
.bahan-habis{color:#a52d2d}
.bahan-normal{color:#287044}
</style>

<div class="bahan-head">
    <div>
        <h3>Data Bahan dan Stok</h3>
        <p style="color:#78685e">Kelola bahan sekaligus pantau persediaan dan batas minimum.</p>
    </div>
    <a class="bahan-btn" href="{{ route('bahan.create') }}">+ Tambah Bahan</a>
</div>

@if(session('success'))
    <div class="bahan-card" style="color:#256029">{{ session('success') }}</div>
@endif
@if($errors->any())
    <div class="bahan-card" style="color:#a52d2d">{{ $errors->first() }}</div>
@endif

<div class="bahan-card">
    <div style="overflow-x:auto">
        <table>
            <thead>
                <tr>
                    <th>Kode</th><th>Nama Bahan</th><th>Stok</th>
                    <th>Batas Minimum</th><th>Satuan</th>
                    <th>Harga/Satuan</th><th>Pembaruan Harga</th><th>Status</th><th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse($bahan as $item)
                <tr>
                    <td>{{ $item->kode }}</td>
                    <td>{{ $item->nama }}</td>
                    <td>{{ number_format((float)$item->stok, 2, ',', '.') }}</td>
                    <td>{{ number_format((float)$item->stok_minimum, 2, ',', '.') }}</td>
                    <td>{{ $item->satuan }}</td>
                    <td>Rp {{ number_format((float)$item->harga_per_satuan, 0, ',', '.') }}</td>
                    <td>{{ $item->labelPembaruanHarga() }}</td>
                    <td>
                        @if((float)$item->stok <= 0)
                            <span class="bahan-status bahan-habis">Habis</span>
                        @elseif((float)$item->stok <= (float)$item->stok_minimum)
                            <span class="bahan-status bahan-menipis">Menipis</span>
                        @else
                            <span class="bahan-status bahan-normal">Tersedia</span>
                        @endif
                    </td>
                    <td style="white-space:nowrap">
    <a href="{{ route('bahan.edit', $item->id) }}">Edit</a>
    <form action="{{ route('bahan.destroy', $item->id) }}" method="POST" style="display:inline" onsubmit="return confirm('Yakin ingin menghapus bahan ini?')">
        @csrf
        @method('DELETE')
        <button type="submit" style="border:0;background:#a52d2d;color:white;padding:6px 10px;border-radius:5px;cursor:pointer">Hapus</button>
    </form>
</td>
                </tr>
            @empty
                <tr><td colspan="9" style="text-align:center">Belum ada data bahan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<p style="color:#78685e">Untuk menambah jumlah stok, gunakan menu Stok Masuk agar riwayat penambahan tetap tercatat.</p>
@endsection
