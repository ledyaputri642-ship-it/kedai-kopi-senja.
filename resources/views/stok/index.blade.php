
@extends('layouts.manajer')

@section('title', 'Stok Masuk')

@section('content')
<style>
    .stok-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 25px;
        gap: 15px;
    }

    .stok-header h2 {
        color: #302019;
        font-size: 23px;
        margin: 0 0 5px;
    }

    .stok-header p {
        color: #8b8179;
        margin: 0;
        font-size: 13px;
    }

    .btn-tambah {
        background: #795548;
        color: white;
        padding: 11px 17px;
        border-radius: 8px;
        text-decoration: none;
        font-size: 13px;
        font-weight: 600;
    }

    .stok-card {
        background: white;
        border: 1px solid #eee8e2;
        border-radius: 12px;
        padding: 20px;
        overflow-x: auto;
    }

    .stok-card table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }

    .stok-card th {
        text-align: left;
        color: #8b8179;
        font-weight: 600;
        padding: 13px 12px;
        border-bottom: 1px solid #eee8e2;
        white-space: nowrap;
    }

    .stok-card td {
        padding: 15px 12px;
        color: #49382f;
        border-bottom: 1px solid #f2eeea;
    }

    .stok-card tr:last-child td {
        border-bottom: none;
    }

    .jumlah {
        color: #477653;
        font-weight: 700;
    }

    .kosong {
        text-align: center;
        padding: 35px !important;
        color: #9a918a !important;
    }

    .alert-sukses {
        background: #edf7ee;
        color: #397044;
        padding: 12px 15px;
        border-radius: 8px;
        margin-bottom: 18px;
        font-size: 13px;
    }
</style>

<div class="stok-header">
    <div>
        <h2>Stok Masuk</h2>
        <p>Catatan penambahan persediaan bahan baku.</p>
    </div>

    <a href="{{ route('stok.create') }}" class="btn-tambah">
        + Tambah Stok
    </a>
</div>

@if(session('success'))
    <div class="alert-sukses">
        {{ session('success') }}
    </div>
@endif

<div class="stok-card">
    <table>
        <thead>
            <tr>
                <th>No.</th>
                <th>Tanggal</th>
                <th>Nama Bahan</th>
                <th>Jumlah Masuk</th>
                <th>Dicatat Oleh</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($stokMasuk as $item)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ \Carbon\Carbon::parse($item->tanggal)->format('d/m/Y') }}</td>
                    <td>{{ $item->bahan->nama ?? '-' }}</td>
                    <td class="jumlah">
                        +{{ number_format($item->jumlah, 2, ',', '.') }}
                        {{ $item->bahan->satuan ?? '' }}
                    </td>
                    <td>{{ $item->user->name ?? '-' }}</td>
                    <td>{{ $item->keterangan ?: '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="kosong">
                        Belum ada riwayat stok masuk.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
