@extends('layouts.manajer')

@section('title', 'Data Menu')
@section('heading', 'Data Menu dan Kategori')

@section('content')
<style>
.menu-head{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:18px}
.menu-card{background:white;border:1px solid #eee5dc;border-radius:10px;padding:18px;margin-bottom:20px}
.menu-btn{display:inline-block;padding:9px 13px;border-radius:6px;background:#493329;color:white;text-decoration:none}
.menu-state{padding:5px 8px;border-radius:5px;font-weight:600}
.menu-on{background:#e5f3e8;color:#287044}
.menu-off{background:#fbe9e6;color:#a52d2d}
</style>

@if(session('success'))
    <div class="menu-card" style="color:#256029">{{ session('success') }}</div>
@endif
@if($errors->any())
    <div class="menu-card" style="color:#a52d2d">{{ $errors->first() }}</div>
@endif

<section class="menu-card">
    <div class="menu-head">
        <div>
            <h3>Data Menu</h3>
            <p style="color:#78685e">Kelola nama, kategori, harga, aktivasi manual, dan ketersediaan stok menu.</p>
        </div>
        <a class="menu-btn" href="{{ route('data-menu.create') }}">+ Tambah Menu</a>
    </div>
    <div style="overflow-x:auto">
        <table>
            <thead>
                <tr><th>Kode</th><th>Nama Menu</th><th>Kategori</th><th>Harga</th><th>Aktivasi Manual</th><th>Ketersediaan Stok</th><th>Aksi</th></tr>
            </thead>
            <tbody>
            @forelse($menus as $menu)
                <tr>
                    <td>{{ $menu->kode }}</td>
                    <td>{{ $menu->nama }}</td>
                    <td>{{ $menu->kategoriMenu?->nama_kategori ?? 'Belum dikategorikan' }}</td>
                    <td>Rp {{ number_format((float)$menu->harga, 0, ',', '.') }}</td>
                    <td>
                        <span class="menu-state {{ $menu->is_active ? 'menu-on' : 'menu-off' }}">
                            {{ $menu->is_active ? 'Aktif' : 'Nonaktif manual' }}
                        </span>
                    </td>
                    <td>
                        <span class="menu-state {{ $menu->status === 'tersedia' ? 'menu-on' : 'menu-off' }}">
                            {{ $menu->status === 'tersedia' ? 'Tersedia' : 'Habis' }}
                        </span>
                    </td>
                    <td><a href="{{ route('data-menu.edit', $menu) }}">Edit</a></td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center">Belum ada data menu.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>

<section class="menu-card">
    <h3>Kategori Menu</h3>
    <p style="color:#78685e;margin-bottom:14px">Pengaturan kategori tersedia di halaman Data Menu ini.</p>
    <div style="overflow-x:auto">
        <table>
            <thead><tr><th>Kode Kategori</th><th>Nama Kategori</th><th>Jumlah Menu</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($kategoriMenus as $kategori)
                <tr>
                    <td>{{ $kategori->kode_kategori }}</td>
                    <td>{{ $kategori->nama_kategori }}</td>
                    <td>{{ $kategori->menus_count }}</td>
                    <td>{{ $kategori->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                    <td>
                        <form method="POST" action="{{ route('kategori-menu.toggle-status', $kategori) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" style="padding:6px 10px;border:0;border-radius:5px;background:#795548;color:white">
                                {{ $kategori->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" style="text-align:center">Belum ada kategori.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
