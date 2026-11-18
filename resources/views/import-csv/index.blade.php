@extends('layouts.manajer')

@section('title', 'Import CSV Resmi')
@section('heading', 'Import CSV Resmi')

@section('content')
    <div style="margin-bottom:18px;">
        <h2>Data Awal Varian C – Kafe</h2>
        <p style="color:#78685e;">Impor membaca berkas resmi yang tersedia di database/data/UKK_RPL_2026-2027_CSV_Siswa/Varian_C_Kafe.</p>
    </div>

    @if (session('success'))
        <div role="status" style="margin-bottom:16px; padding:12px 14px; border-radius:6px; background:#e8f5e9; color:#256029;">
            {{ session('success') }}
        </div>
    @endif

    @if (session('import_error'))
        <div role="alert" style="margin-bottom:16px; padding:12px 14px; border-radius:6px; background:#fdecea; color:#8a2721;">
            {{ session('import_error') }}
        </div>
    @endif

    <div style="margin-bottom:20px; padding:16px; background:#fff; border-radius:9px;">
        <h3 style="margin-bottom:10px;">Berkas yang akan divalidasi dan diproses</h3>
        <ul style="padding-left:20px; line-height:1.8;">
            @foreach ($sourceFiles as $sourceFile)
                <li>{{ $sourceFile }}</li>
            @endforeach
        </ul>
        <form action="{{ route('import-csv.store') }}" method="POST" style="margin-top:16px;">
            @csrf
            <button type="submit" style="padding:10px 15px; border:0; border-radius:6px; background:#3b2922; color:#fff;">
                Impor CSV Resmi
            </button>
        </form>
    </div>

    @if (session('import_summary'))
        @php($summary = session('import_summary'))
        <div style="overflow-x:auto; background:#fff; border-radius:9px;">
            <table>
                <thead>
                    <tr>
                        <th>Jenis Data</th>
                        <th>Berhasil</th>
                        <th>Dilewati</th>
                        <th>Gagal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ([
                        'kategori_menu' => 'Kategori Menu',
                        'bahan' => 'Bahan',
                        'menu' => 'Menu',
                        'resep' => 'Komposisi Resep',
                        'stok' => 'Stok Demo',
                    ] as $key => $label)
                        <tr>
                            <td>{{ $label }}</td>
                            <td>{{ $summary[$key]['berhasil'] }}</td>
                            <td>{{ $summary[$key]['dilewati'] }}</td>
                            <td>{{ $summary[$key]['gagal'] }}</td>
                        </tr>
                    @endforeach
                    <tr>
                        <th>Total</th>
                        <th>{{ $summary['total']['berhasil'] }}</th>
                        <th>{{ $summary['total']['dilewati'] }}</th>
                        <th>{{ $summary['total']['gagal'] }}</th>
                    </tr>
                </tbody>
            </table>
        </div>
    @endif
@endsection
