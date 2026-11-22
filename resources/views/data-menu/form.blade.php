@extends('layouts.manajer')

@section('title', $menu ? 'Edit Menu' : 'Tambah Menu')
@section('heading', 'Data Menu')

@section('content')
    <h2>{{ $menu ? 'Edit Menu' : 'Tambah Menu' }}</h2>

    <div style="background:#fff; padding:22px; border-radius:8px; max-width:720px;">
        @if ($errors->any())
            <div role="alert" style="margin-bottom:16px; padding:12px; border-radius:6px; background:#fdecea; color:#8a2721;">
                <ul style="padding-left:18px;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($kategoriMenus->isEmpty())
            <p style="margin-bottom:16px; color:#8a2721;">
                Master kategori DRINK dan FOOD belum tersedia. Menu belum dapat disimpan.
            </p>
        @endif

        <form action="{{ $menu ? route('data-menu.update', $menu) : route('data-menu.store') }}" method="POST">
            @csrf
            @if ($menu)
                @method('PUT')
            @endif

            <div style="margin-bottom:15px;">
                <label for="kode">Kode Menu</label>
                <input id="kode" type="text" name="kode" value="{{ old('kode', $menu?->kode) }}"
                       maxlength="20" required
                       style="display:block; width:100%; margin-top:6px;">
                @error('kode')
                    <small style="color:#8a2721;">{{ $message }}</small>
                @enderror
            </div>

            <div style="margin-bottom:15px;">
                <label for="nama">Nama Menu</label>
                <input id="nama" type="text" name="nama" value="{{ old('nama', $menu?->nama) }}"
                       maxlength="255" required
                       style="display:block; width:100%; margin-top:6px;">
                @error('nama')
                    <small style="color:#8a2721;">{{ $message }}</small>
                @enderror
            </div>

            <div style="margin-bottom:15px;">
                <label for="kategori_menu_id">Kategori</label>
                <select id="kategori_menu_id" name="kategori_menu_id" required
                        style="display:block; width:100%; margin-top:6px;"
                        @disabled($kategoriMenus->isEmpty())>
                    <option value="">Pilih kategori</option>
                    @foreach ($kategoriMenus as $kategoriMenu)
                        <option value="{{ $kategoriMenu->id }}"
                            @selected((string) old('kategori_menu_id', $menu?->kategori_menu_id) === (string) $kategoriMenu->id)>
                            {{ $kategoriMenu->kode_kategori }} — {{ $kategoriMenu->nama_kategori }}
                        </option>
                    @endforeach
                </select>
                @error('kategori_menu_id')
                    <small style="color:#8a2721;">{{ $message }}</small>
                @enderror
            </div>

            <div style="margin-bottom:15px;">
                <label for="harga">Harga Jual (Rp)</label>
                <input id="harga" type="number" name="harga"
                       value="{{ old('harga', $menu?->harga) }}" min="0.01"
                       max="9999999999.99" step="0.01" required
                       style="display:block; width:100%; margin-top:6px;">
                @error('harga')
                    <small style="color:#8a2721;">{{ $message }}</small>
                @enderror
            </div>

            <div style="margin-bottom:20px;">
                <label for="is_active">Aktivasi Manual</label>
                <select id="is_active" name="is_active" required
                        style="display:block; width:100%; margin-top:6px;">
                    <option value="1"
                        @selected((string) old('is_active', (int) ($menu?->is_active ?? true)) === '1')>
                        Aktif
                    </option>
                    <option value="0"
                        @selected((string) old('is_active', (int) ($menu?->is_active ?? true)) === '0')>
                        Nonaktif manual
                    </option>
                </select>
                @error('is_active')
                    <small style="color:#8a2721;">{{ $message }}</small>
                @enderror
            </div>

            <button type="submit" @disabled($kategoriMenus->isEmpty())
                    style="padding:10px 16px; border:0; border-radius:5px; background:#3b2922; color:#fff;">
                {{ $menu ? 'Simpan Perubahan' : 'Simpan Menu' }}
            </button>
            <a href="{{ route('data-menu.index') }}" style="margin-left:10px; color:#555; text-decoration:none;">
                Batal
            </a>
        </form>
    </div>
@endsection
