@extends('layouts.manajer')

@section('title', 'Laporan')
@section('heading', 'Laporan Kedai Kopi Senja')

@section('content')
<style>
    .report-tabs{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:22px}
    .report-tabs a{padding:9px 15px;background:#fff;border:1px solid #e7ddd3;border-radius:7px;color:#594438;text-decoration:none}
    .report-tabs a:hover{background:#574033;color:#fff}
    .report-section{background:#fff;border:1px solid #eee5dc;border-radius:10px;padding:20px;margin-bottom:22px;scroll-margin-top:20px}
    .report-section h3{margin-bottom:15px;color:#493329}
    .report-filter{display:flex;align-items:end;gap:12px;flex-wrap:wrap;margin-bottom:18px}
    .report-filter label{display:block;margin-bottom:6px}
    .report-filter button{padding:10px 17px;background:#604332;color:white;border:0;border-radius:6px}
    .report-table{overflow-x:auto}
    .report-table table{min-width:540px}
    .report-number{font-weight:700;color:#68452f}
    .report-empty{text-align:center;padding:22px;color:#998a7d}
    .report-alert{padding:12px;background:#fff4e7;color:#855a28;border-radius:7px;margin-bottom:14px}
</style>

<div class="report-tabs">
    <a href="#penjualan">Penjualan</a>
    <a href="#bahan">Bahan Menipis</a>
    <a href="#margin">HPP dan Margin</a>
</div>

@if($errors->any())
    <div class="report-alert">{{ $errors->first() }}</div>
@endif

<section class="report-section" id="penjualan">
    <h3>Laporan Penjualan per Menu</h3>

    <form method="GET" action="{{ route('laporan.index') }}" class="report-filter">
        <div>
            <label for="mulai">Tanggal mulai</label>
            <input type="date" id="mulai" name="mulai" value="{{ $mulai }}" required>
        </div>
        <div>
            <label for="selesai">Tanggal selesai</label>
            <input type="date" id="selesai" name="selesai" value="{{ $selesai }}" required>
        </div>
        <button type="submit">Tampilkan</button>
    </form>

    <p style="margin-bottom:14px">Total penjualan:
        <span class="report-number">Rp {{ number_format($totalPenjualan, 0, ',', '.') }}</span>
    </p>

    <div class="report-table">
        <table>
            <thead>
                <tr>
                    <th>Nama Menu</th>
                    <th>Jumlah Terjual</th>
                    <th>Total Penjualan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($penjualan as $item)
                    <tr>
                        <td>{{ $item->nama }}</td>
                        <td>{{ number_format($item->total_terjual, 0, ',', '.') }}</td>
                        <td>Rp {{ number_format($item->total_penjualan, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="report-empty">Belum ada penjualan pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<section class="report-section" id="bahan">
    <h3>Laporan Bahan Menipis</h3>
    <div class="report-table">
        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Bahan</th>
                    <th>Stok Saat Ini</th>
                    <th>Batas Minimum</th>
                    <th>Satuan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($bahanMenipis as $item)
                    <tr>
                        <td>{{ $item->kode }}</td>
                        <td>{{ $item->nama }}</td>
                        <td class="report-number">{{ number_format($item->stok, 2, ',', '.') }}</td>
                        <td>{{ number_format($item->stok_minimum, 2, ',', '.') }}</td>
                        <td>{{ $item->satuan }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="report-empty">Tidak ada bahan yang menipis.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<section class="report-section" id="margin">
    <h3>Laporan HPP dan Margin per Menu</h3>
    <div class="report-table">
        <table>
            <thead>
                <tr>
                    <th>Nama Menu</th>
                    <th>Harga Jual</th>
                    <th>HPP</th>
                    <th>Margin</th>
                    <th>Margin (%)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($margin as $item)
                    <tr>
                        <td>{{ $item->nama }}</td>
                        <td>Rp {{ number_format($item->harga, 0, ',', '.') }}</td>
                        <td>Rp {{ number_format($item->hpp, 0, ',', '.') }}</td>
                        <td class="report-number">Rp {{ number_format($item->margin, 0, ',', '.') }}</td>
                        <td>{{ number_format($item->persentase_margin, 1, ',', '.') }}%</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="report-empty">Belum ada data menu.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
