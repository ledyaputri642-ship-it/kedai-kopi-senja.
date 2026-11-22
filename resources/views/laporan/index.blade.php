@extends('layouts.manajer')

@section('title', 'Laporan')
@section('heading', 'Laporan Kedai Kopi Senja')

@section('content')
<style>
.report-section{background:#fff;border:1px solid #eee5dc;border-radius:10px;padding:20px;margin-bottom:20px;scroll-margin-top:20px}
.report-section h3{margin-bottom:15px;color:#493329}
.report-filter{display:flex;align-items:end;gap:12px;flex-wrap:wrap;margin-bottom:18px}
.report-filter label{display:block;margin-bottom:6px}
.report-btn{padding:9px 14px;background:#604332;color:white;border:0;border-radius:6px;text-decoration:none;cursor:pointer}
.report-number{font-weight:700;color:#68452f}
.report-empty{text-align:center;padding:22px;color:#998a7d}
.report-alert{padding:12px;background:#fff4e7;color:#855a28;border-radius:7px;margin-bottom:14px}
</style>

@if(session('success'))
    <div class="report-section" style="color:#256029">{{ session('success') }}</div>
@endif
@if($errors->any())
    <div class="report-alert">{{ $errors->first() }}</div>
@endif

<section class="report-section" id="penjualan">
    <h3>Laporan Penjualan per Menu</h3>
    <form method="GET" action="{{ route('laporan.index') }}" class="report-filter">
        <div><label>Tanggal mulai</label><input type="date" name="mulai" value="{{ $mulai }}" required></div>
        <div><label>Tanggal selesai</label><input type="date" name="selesai" value="{{ $selesai }}" required></div>
        <button class="report-btn" type="submit">Tampilkan</button>
    </form>
    <p style="margin-bottom:14px">Total penjualan: <span class="report-number">Rp {{ number_format($totalPenjualan,0,',','.') }}</span></p>
    <div style="overflow-x:auto">
        <table>
            <thead><tr><th>Nama Menu</th><th>Jumlah Terjual</th><th>Total Penjualan</th></tr></thead>
            <tbody>
            @forelse($penjualan as $item)
                <tr><td>{{ $item->nama }}</td><td>{{ number_format($item->total_terjual,0,',','.') }}</td><td>Rp {{ number_format($item->total_penjualan,0,',','.') }}</td></tr>
            @empty
                <tr><td colspan="3" class="report-empty">Belum ada penjualan pada periode ini.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>

<section class="report-section" id="bahan">
    <h3>Laporan Bahan Menipis</h3>
    <div style="overflow-x:auto">
        <table>
            <thead><tr><th>Bahan</th><th>Stok</th><th>Batas Minimum</th><th>Satuan</th><th>Pembaruan Harga</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($bahanMenipis as $item)
                <tr>
                    <td>{{ $item->nama }}</td>
                    <td>{{ number_format((float)$item->stok,2,',','.') }}</td>
                    <td>{{ number_format((float)$item->stok_minimum,2,',','.') }}</td>
                    <td>{{ $item->satuan }}</td>
                    <td>{{ $item->labelPembaruanHarga() }}</td>
                    <td><a href="{{ route('bahan.edit', $item->id) }}">Kelola bahan</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="report-empty">Tidak ada bahan yang menipis.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>

<section class="report-section" id="margin">
    <h3>Laporan HPP dan Margin per Menu</h3>
    <form method="POST" action="{{ route('laporan.supplier.sync') }}" style="margin-bottom:16px">
        @csrf
        <button class="report-btn" type="submit">Sinkronkan Harga Supplier</button>
        <span style="color:#78685e;margin-left:8px">Harga bahan diperbarui dari API supplier.</span>
    </form>
    <div style="overflow-x:auto">
        <table>
            <thead><tr><th>Nama Menu</th><th>Harga Jual</th><th>HPP</th><th>Margin</th><th>Margin (%)</th></tr></thead>
            <tbody>
            @forelse($margin as $item)
                <tr>
                    <td>{{ $item->nama }}</td>
                    <td>Rp {{ number_format($item->harga,0,',','.') }}</td>
                    <td>Rp {{ number_format($item->hpp,0,',','.') }}</td>
                    <td class="report-number">Rp {{ number_format($item->margin,0,',','.') }}</td>
                    <td>{{ number_format($item->persentase_margin,1,',','.') }}%</td>
                </tr>
            @empty
                <tr><td colspan="5" class="report-empty">Belum ada data menu.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
