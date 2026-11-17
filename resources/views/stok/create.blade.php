@extends('layouts.manajer')

@section('title', 'Tambah Stok Masuk')

@section('content')
<style>
    .form-card {
        background: white;
        border: 1px solid #eee8e2;
        border-radius: 12px;
        padding: 25px;
        max-width: 650px;
    }

    .form-card h2 {
        color: #302019;
        font-size: 22px;
        margin: 0 0 6px;
    }

    .form-card p {
        color: #8b8179;
        font-size: 13px;
        margin-bottom: 25px;
    }

    .form-group {
        margin-bottom: 18px;
    }

    .form-group label {
        display: block;
        color: #49382f;
        font-size: 13px;
        font-weight: 600;
        margin-bottom: 8px;
    }

    .form-group input,
    .form-group select,
    .form-group textarea {
        width: 100%;
        padding: 11px 12px;
        border: 1px solid #e5ddd5;
        border-radius: 7px;
        font-size: 13px;
        color: #49382f;
        box-sizing: border-box;
        outline: none;
    }

    .form-group input:focus,
    .form-group select:focus,
    .form-group textarea:focus {
        border-color: #795548;
    }

    .error {
        color: #c0392b;
        font-size: 12px;
        margin-top: 5px;
    }

    .form-actions {
        display: flex;
        gap: 10px;
        margin-top: 25px;
    }

    .btn-simpan,
    .btn-kembali {
        padding: 11px 18px;
        border-radius: 7px;
        font-size: 13px;
        text-decoration: none;
        border: none;
        cursor: pointer;
    }

    .btn-simpan {
        background: #795548;
        color: white;
    }

    .btn-kembali {
        background: #f1ede9;
        color: #49382f;
    }
</style>

<div class="form-card">
    <h2>Tambah Stok Masuk</h2>
    <p>Catat penambahan persediaan bahan baku.</p>

    <form action="{{ route('stok.store') }}" method="POST">
        @csrf

        <div class="form-group">
            <label>Nama Bahan</label>
            <select name="bahan_id" required>
                <option value="">Pilih bahan</option>
                @foreach($bahan as $item)
                    <option value="{{ $item->id }}"
                        {{ old('bahan_id') == $item->id ? 'selected' : '' }}>
                        {{ $item->nama }} ({{ $item->satuan }})
                    </option>
                @endforeach
            </select>
            @error('bahan_id')
                <div class="error">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label>Jumlah Stok Masuk</label>
            <input type="number" name="jumlah" step="0.01"
                min="0.01" value="{{ old('jumlah') }}"
                placeholder="Masukkan jumlah stok" required>
            @error('jumlah')
                <div class="error">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label>Tanggal Masuk</label>
            <input type="date" name="tanggal"
                value="{{ old('tanggal', date('Y-m-d')) }}" required>
            @error('tanggal')
                <div class="error">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label>Keterangan (Opsional)</label>
            <textarea name="keterangan" rows="3"
                placeholder="Contoh: Pembelian bahan dari supplier">{{ old('keterangan') }}</textarea>
            @error('keterangan')
                <div class="error">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-actions">
            <a href="{{ route('stok.index') }}" class="btn-kembali">Kembali</a>
            <button type="submit" class="btn-simpan">Simpan Stok</button>
        </div>
    </form>
</div>
@endsection
