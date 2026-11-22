@extends('layouts.manajer')

@section('content')
    <h2>Tambah Bahan</h2>

    <div style="background:white; padding:22px; border-radius:8px; max-width:650px;">
        <form action="{{ route('bahan.store') }}" method="POST">
            @csrf

            <div style="margin-bottom:15px;">
                <label>Kode Bahan</label>
                <input type="text" name="kode" value="{{ old('kode') }}"
                    placeholder="Contoh: B001" required
                    style="display:block; width:100%; padding:9px; margin-top:6px;">
                @error('kode')
                    <small style="color:red;">{{ $message }}</small>
                @enderror
            </div>

            <div style="margin-bottom:15px;">
                <label>Nama Bahan</label>
                <input type="text" name="nama" value="{{ old('nama') }}"
                    placeholder="Masukkan nama bahan" required
                    style="display:block; width:100%; padding:9px; margin-top:6px;">
                @error('nama')
                    <small style="color:red;">{{ $message }}</small>
                @enderror
            </div>

            <div style="margin-bottom:18px; padding:15px; background:#fff8e9; border:2px solid #c99a54; border-radius:8px;">
                <label style="font-weight:bold; color:#493329;">
                    Stok Awal (Persediaan Saat Ini)
                </label>
                <input type="number" name="stok" value="{{ old('stok', 0) }}"
                    min="0" step="0.01" required
                    style="display:block; width:100%; padding:10px; margin-top:8px; box-sizing:border-box; border:1px solid #c99a54; border-radius:5px;">
                <small style="display:block; margin-top:7px; color:#765b36;">
                    Isi jumlah persediaan yang tersedia saat bahan pertama kali didaftarkan.
                    Untuk penambahan stok berikutnya, gunakan menu Stok Masuk.
                </small>
                @error('stok')
                    <small style="color:red;">{{ $message }}</small>
                @enderror
            </div>

            <div style="margin-bottom:15px;">
                <label>Satuan</label>
                <select name="satuan" required
                    style="display:block; width:100%; padding:9px; margin-top:6px;">
                    <option value="">Pilih satuan</option>
                    <option value="g" {{ old('satuan') == 'g' ? 'selected' : '' }}>Gram (g)</option>
                    <option value="ml" {{ old('satuan') == 'ml' ? 'selected' : '' }}>Mililiter (ml)</option>
                    <option value="pcs" {{ old('satuan') == 'pcs' ? 'selected' : '' }}>Pcs</option>
                </select>
                @error('satuan')
                    <small style="color:red;">{{ $message }}</small>
                @enderror
            </div>

            <div style="margin-bottom:15px;">
                <label>Stok Minimum</label>
                <input type="number" name="stok_minimum" value="{{ old('stok_minimum', 0) }}"
                    min="0" step="0.01" required
                    style="display:block; width:100%; padding:9px; margin-top:6px;">
                @error('stok_minimum')
                    <small style="color:red;">{{ $message }}</small>
                @enderror
            </div>

            <div style="margin-bottom:20px;">
                <label>Harga per Satuan (Rp)</label>
                <input type="number" name="harga_per_satuan" value="{{ old('harga_per_satuan', 0) }}"
                    min="0" step="0.01" required
                    style="display:block; width:100%; padding:9px; margin-top:6px;">
                @error('harga_per_satuan')
                    <small style="color:red;">{{ $message }}</small>
                @enderror
            </div>

            <button type="submit"
                style="background:#3b2922; color:white; border:0; padding:10px 18px; border-radius:5px; cursor:pointer;">
                Simpan Bahan
            </button>

            <a href="{{ route('bahan.index') }}"
                style="margin-left:10px; color:#555; text-decoration:none;">
                Batal
            </a>
        </form>
    </div>
@endsection