@extends('layouts.manajer')

@section('title', 'Data Resep')
@section('heading', 'Data Resep')

@section('content')
    <div style="display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap; margin-bottom:18px;">
        <div>
            <h2>Resep per Menu</h2>
            <p style="color:#78685e;">Takaran menggunakan satuan dasar bahan: g, ml, atau pcs.</p>
        </div>
        <a href="{{ route('resep.create') }}"
           style="display:inline-block; padding:10px 15px; border-radius:6px; background:#3b2922; color:#fff; text-decoration:none; white-space:nowrap;">
            + Tambah Resep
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
                    <th>Menu</th>
                    <th>Komposisi Bahan</th>
                    <th>HPP</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($menus as $menu)
                    <tr>
                        <td>
                            <strong>{{ $menu->kode }} — {{ $menu->nama }}</strong>
                        </td>
                        <td>
                            @if ($menu->resep->isNotEmpty())
                                <ul style="display:grid; gap:8px; padding-left:18px;">
                                    @foreach ($menu->resep as $komposisi)
                                        <li>
                                            <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap;">
                                                <span>
                                                    {{ $komposisi->bahan->nama }} — {{ number_format((float) $komposisi->jumlah, 2, ',', '.') }} {{ $komposisi->bahan->satuanDasar() }}
                                                    @unless ($komposisi->aktif)
                                                        <strong style="color:#8a2721;">(Nonaktif)</strong>
                                                    @endunless
                                                </span>
                                                <span style="display:flex; gap:6px; align-items:center;">
                                                    <a href="{{ route('resep.edit', $komposisi) }}"
                                                       style="padding:5px 8px; border-radius:5px; background:#795548; color:#fff; text-decoration:none;">
                                                        Edit
                                                    </a>
                                                    <form action="{{ route('resep.toggle-status', $komposisi) }}" method="POST">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit"
                                                                style="padding:5px 8px; border:0; border-radius:5px; background:{{ $komposisi->aktif ? '#8a2721' : '#287443' }}; color:#fff;">
                                                            {{ $komposisi->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                                        </button>
                                                    </form>
                                                </span>
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            @else
                                <span style="color:#78685e;">Belum ada komposisi resep.</span>
                            @endif
                        </td>
                        <td>
                            @if ($menu->resep->isNotEmpty())
                                Rp {{ number_format((float) $menu->hpp, 2, ',', '.') }}
                            @else
                                —
                            @endif
                        </td>
                        <td>
                            <a href="{{ route('resep.create', ['menu_id' => $menu->id]) }}"
                               style="display:inline-block; padding:6px 10px; border-radius:5px; background:#3b2922; color:#fff; text-decoration:none;">
                                Tambah Bahan
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" style="padding:24px; text-align:center; color:#78685e;">
                            Belum ada data menu.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
