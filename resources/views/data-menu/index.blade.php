@extends('layouts.manajer')

@section('title', 'Data Menu')
@section('heading', 'Data Menu')

@section('content')
    <div style="display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap; margin-bottom:18px;">
        <div>
            <h2>Kelola Menu</h2>
            <p style="color:#78685e;">Menu nonaktif tidak tersedia untuk pemesanan.</p>
        </div>
        <a href="{{ route('data-menu.create') }}"
           style="display:inline-block; padding:10px 15px; border-radius:6px; background:#3b2922; color:#fff; text-decoration:none; white-space:nowrap;">
            + Tambah Menu
        </a>
    </div>

    @if (session('success'))
        <div role="status" style="margin-bottom:16px; padding:12px 14px; border-radius:6px; background:#e8f5e9; color:#256029;">
            {{ session('success') }}
        </div>
    @endif

    <div style="overflow-x:auto; background:#fff; border-radius:9px;">
        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Menu</th>
                    <th>Kategori</th>
                    <th>Harga Jual</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($menus as $menu)
                    <tr>
                        <td>{{ $menu->kode }}</td>
                        <td>{{ $menu->nama }}</td>
                        <td>
                            @if ($menu->kategoriMenu)
                                {{ $menu->kategoriMenu->kode_kategori }} — {{ $menu->kategoriMenu->nama_kategori }}
                            @else
                                <span style="color:#78685e;">Belum dikategorikan</span>
                            @endif
                        </td>
                        <td>Rp {{ number_format((float) $menu->harga, 0, ',', '.') }}</td>
                        <td>
                            @if ($menu->status === 'tersedia')
                                <span style="color:#256029;">Aktif</span>
                            @else
                                <span style="color:#8a2721;">Nonaktif</span>
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('data-menu.edit', $menu) }}"
                               style="display:inline-block; padding:6px 10px; border-radius:5px; background:#795548; color:#fff; text-decoration:none;">
                                Edit
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="padding:24px; text-align:center; color:#78685e;">
                            Belum ada data menu.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
