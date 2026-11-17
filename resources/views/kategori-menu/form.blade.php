@extends('layouts.manajer')

@section('title', $kategoriMenu ? 'Kelola Kategori Menu' : 'Tambah Kategori Menu')
@section('heading', 'Kategori Menu')

@section('content')
    @php
        $isEdit = $kategoriMenu !== null;
        $formAction = $isEdit
            ? route('kategori-menu.update', $kategoriMenu)
            : route('kategori-menu.store');
    @endphp

    <h2>{{ $isEdit ? 'Kelola Kategori dan Menu' : 'Tambah Kategori dari Master' }}</h2>

    <div style="max-width:720px; padding:22px; border-radius:8px; background:#fff;">
        @if ($errors->any())
            <div role="alert" style="margin-bottom:16px; padding:12px; border-radius:6px; background:#fdecea; color:#8a2721;">
                <ul style="padding-left:18px;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($kategoriTersedia === [])
            <p style="margin-bottom:16px; color:#78685e;">
                Semua kategori resmi sudah terdaftar. Kategori baru di luar master tidak dapat dibuat.
            </p>
        @endif

        <form action="{{ $formAction }}" method="POST">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div style="margin-bottom:18px;">
                <label for="kode_kategori">Kategori resmi</label>
                <select id="kode_kategori" name="kode_kategori" required
                        style="display:block; width:100%; margin-top:6px;"
                        @disabled($kategoriTersedia === [])>
                    @foreach ($kategoriTersedia as $kode => $nama)
                        <option value="{{ $kode }}"
                            @selected(old('kode_kategori', $kategoriMenu?->kode_kategori) === $kode)>
                            {{ $nama }} ({{ $kode }})
                        </option>
                    @endforeach
                </select>
                @error('kode_kategori')
                    <small style="color:#8a2721;">{{ $message }}</small>
                @enderror
            </div>

            <fieldset style="margin-bottom:20px; padding:14px; border:1px solid #ded4ca; border-radius:6px;">
                <legend>Pilih menu</legend>
                @forelse ($menus as $menu)
                    <label style="display:flex; align-items:center; gap:8px; margin:9px 0;">
                        <input type="checkbox" name="menu_ids[]" value="{{ $menu->id }}"
                            @checked(in_array($menu->id, old('menu_ids', $menuTerpilih)))>
                        <span>{{ $menu->kode }} — {{ $menu->nama }}</span>
                    </label>
                @empty
                    <p style="color:#78685e;">Belum ada data menu.</p>
                @endforelse
                @error('menu_ids')
                    <small style="display:block; color:#8a2721;">{{ $message }}</small>
                @enderror
                @error('menu_ids.*')
                    <small style="display:block; color:#8a2721;">{{ $message }}</small>
                @enderror
            </fieldset>

            <button type="submit" @disabled($kategoriTersedia === [])
                    style="padding:10px 16px; border:0; border-radius:5px; background:#3b2922; color:#fff; cursor:pointer;">
                {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Kategori' }}
            </button>
            <a href="{{ route('kategori-menu.index') }}"
               style="margin-left:10px; color:#555; text-decoration:none;">
                Kembali
            </a>
        </form>
    </div>
@endsection
