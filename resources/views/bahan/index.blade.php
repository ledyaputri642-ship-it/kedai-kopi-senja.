@extends('layouts.manajer')

@section('title', 'Data Bahan')
@section('heading', 'Data Bahan')

@section('content')
    <div style="display:flex; align-items:center; justify-content:space-between; gap:16px; margin-bottom:18px;">
        <div>
            <h2>Data Bahan</h2>
            <p style="color:#78685e;">Kelola data dan pantau jumlah stok bahan.</p>
        </div>
        <a href="{{ route('bahan.create') }}"
           style="display:inline-block; padding:10px 15px; border-radius:6px; background:#3b2922; color:#fff; text-decoration:none; white-space:nowrap;">
            + Tambah Bahan
        </a>
    </div>

    @if (session('success'))
        <div role="status" style="margin-bottom:16px; padding:12px 14px; border-radius:6px; background:#e8f5e9; color:#256029;">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" style="margin-bottom:16px; padding:12px 14px; border-radius:6px; background:#fdecea; color:#8a2721;">
            <ul style="padding-left:18px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div style="overflow-x:auto; background:#fff; border-radius:9px;">
        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Bahan</th>
                    <th>Satuan</th>
                    <th>Stok</th>
                    <th>Stok Minimum</th>
                    <th>Harga per Satuan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($bahan as $item)
                    <tr>
                        <td>{{ $item->kode }}</td>
                        <td>{{ $item->nama }}</td>
                        <td>{{ $item->satuan }}</td>
                        <td>{{ number_format((float) $item->stok, 2, ',', '.') }}</td>
                        <td>{{ number_format((float) $item->stok_minimum, 2, ',', '.') }}</td>
                        <td>Rp {{ number_format((float) $item->harga_per_satuan, 0, ',', '.') }}</td>
                        <td>
                            <a href="{{ route('bahan.edit', $item->id) }}"
                               style="display:inline-block; padding:6px 10px; border-radius:5px; background:#795548; color:#fff; text-decoration:none;">
                                Edit
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="padding:24px; text-align:center; color:#78685e;">
                            Belum ada data bahan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
