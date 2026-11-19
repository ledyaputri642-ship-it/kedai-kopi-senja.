@extends('layouts.manajer')

@section('title', 'Stok Bahan')
@section('heading', 'Stok Bahan')

@section('content')
<style>
    .stok-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
    }

    .stok-header h2 {
        color: #38271f;
        font-size: 22px;
        margin-bottom: 5px;
    }

    .stok-header p {
        color: #928176;
        font-size: 12px;
    }

    .stok-card {
        background: #fff;
        border: 1px solid #eee5dc;
        border-radius: 11px;
        overflow: hidden;
    }

    .stok-filter {
        display: flex;
        justify-content: space-between;
        align-items: end;
        gap: 15px;
        padding: 16px 18px;
        flex-wrap: wrap;
    }

    .stok-filter label {
        display: block;
        font-size: 11px;
        color: #594438;
        margin-bottom: 7px;
    }

    .stok-filter input {
        width: 240px;
        max-width: 100%;
    }

    .filter-buttons {
        display: flex;
        gap: 6px;
        flex-wrap: wrap;
    }

    .filter-buttons a {
        padding: 9px 13px;
        border: 1px solid #e6ddd5;
        border-radius: 6px;
        text-decoration: none;
        color: #49382f;
        font-size: 11px;
        background: #fff;
    }

    .filter-buttons a.active {
        background: #302019;
        color: white;
        border-color: #302019;
    }

    .stok-table-wrap {
        overflow-x: auto;
        padding: 0 12px;
    }

    .stok-table {
        min-width: 680px;
    }

    .stok-table th {
        font-size: 11px;
        white-space: nowrap;
    }

    .stok-table td {
        font-size: 12px;
        padding: 13px 12px;
    }

    .status-stok {
        display: inline-block;
        min-width: 72px;
        padding: 6px 9px;
        border-radius: 5px;
        text-align: center;
        font-size: 10px;
    }

    .status-tersedia {
        background: #e8f1e8;
        color: #426747;
    }

    .status-menipis {
        background: #f8edd5;
        color: #89621c;
    }

    .status-habis {
        background: #f6e5e3;
        color: #a13e35;
    }

    .btn-ubah-stok {
        display: inline-block;
        padding: 8px 12px;
        border: 1px solid #e5ddd5;
        border-radius: 6px;
        background: white;
        color: #49382f;
        text-decoration: none;
        white-space: nowrap;
        font-size: 11px;
    }

    .btn-ubah-stok:hover {
        background: #f5eee7;
        border-color: #b89578;
    }

    .stok-footer {
        display: flex;
        justify-content: space-between;
        gap: 10px;
        padding: 15px 18px;
        color: #928176;
        font-size: 10px;
        flex-wrap: wrap;
    }

    .stok-alert {
        padding: 12px 16px;
        margin-bottom: 15px;
        border-radius: 7px;
        background: #e8f5e9;
        color: #256029;
    }

    @media(max-width: 650px) {
        .stok-filter {
            align-items: stretch;
        }

        .stok-filter input {
            width: 100%;
        }

        .stok-header h2 {
            font-size: 19px;
        }
    }
</style>

<div class="stok-header">
    <div>
        <h2>Stok Bahan</h2>
        <p>Pantau dan perbarui persediaan bahan cafe.</p>
    </div>
</div>

@if(session('success'))
    <div class="stok-alert">{{ session('success') }}</div>
@endif

<div class="stok-card">
    <form action="{{ route('stok-bahan.index') }}" method="GET" class="stok-filter">
        <div>
            <label for="cari">Pencarian</label>
            <input
                type="text"
                id="cari"
                name="cari"
                value="{{ request('cari') }}"
                placeholder="Cari nama bahan"
            >
        </div>

        <div>
            <label>Filter stok</label>
            <div class="filter-buttons">
                <a href="{{ route('stok-bahan.index', ['cari' => request('cari')]) }}"
                   class="{{ !request('status') ? 'active' : '' }}">
                    Semua Stok
                </a>

                <a href="{{ route('stok-bahan.index', ['status' => 'menipis', 'cari' => request('cari')]) }}"
                   class="{{ request('status') === 'menipis' ? 'active' : '' }}">
                    Stok Menipis
                </a>

                <a href="{{ route('stok-bahan.index', ['status' => 'habis', 'cari' => request('cari')]) }}"
                   class="{{ request('status') === 'habis' ? 'active' : '' }}">
                    Stok Habis
                </a>
            </div>
        </div>
    </form>

    <div class="stok-table-wrap">
        <table class="stok-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Bahan</th>
                    <th>Stok Saat Ini</th>
                    <th>Satuan</th>
                    <th>Stok Minimum</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse($bahan as $index => $item)
                    @php
                        if ((float) $item->stok <= 0) {
                            $status = 'Habis';
                            $kelas = 'status-habis';
                        } elseif ((float) $item->stok <= (float) $item->stok_minimum) {
                            $status = 'Stok Menipis';
                            $kelas = 'status-menipis';
                        } else {
                            $status = 'Tersedia';
                            $kelas = 'status-tersedia';
                        }
                    @endphp

                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $item->nama }}</td>
                        <td>{{ number_format((float) $item->stok, 2, ',', '.') }}</td>
                        <td>{{ $item->satuan }}</td>
                        <td>{{ number_format((float) $item->stok_minimum, 2, ',', '.') }}</td>
                        <td>
                            <span class="status-stok {{ $kelas }}">
                                {{ $status }}
                            </span>
                        </td>
                        <td>
                            <a href="{{ route('stok.create', ['bahan_id' => $item->id]) }}"
                               class="btn-ubah-stok">
                                Ubah Stok
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align:center;padding:25px;color:#928176;">
                            Tidak ada data bahan yang ditemukan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="stok-footer">
        <span>Menampilkan {{ $bahan->count() }} data bahan</span>
        <span>
            {{ $jumlahTersedia }} tersedia ·
            {{ $jumlahMenipis }} menipis ·
            {{ $jumlahHabis }} habis
        </span>
    </div>
</div>
@endsection