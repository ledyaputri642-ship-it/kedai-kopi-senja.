@extends('layouts.manajer')

@section('title', 'Import Data CSV')
@section('heading', 'Import Data CSV')

@section('content')
    <div style="background:white; padding:24px; border-radius:10px; max-width:850px;">
        <h2 style="margin-bottom:8px;">Import Data Awal</h2>
        <p style="color:#88786d; margin-bottom:22px;">
            Unggah tiga file CSV resmi UKK Varian C untuk memasukkan data bahan, menu, dan komposisi resep.
        </p>

        @if (session('success'))
            <div style="background:#e8f5e9; color:#256b36; padding:12px; border-radius:7px; margin-bottom:16px;">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div style="background:#fdecea; color:#a12d25; padding:12px; border-radius:7px; margin-bottom:16px; white-space:pre-line;">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div style="background:#fdecea; color:#a12d25; padding:12px; border-radius:7px; margin-bottom:16px;">
                <strong>Periksa kembali file yang dipilih:</strong>
                <ul style="margin:8px 0 0 18px;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('import-csv.store') }}" method="POST" enctype="multipart/form-data">
            @csrf

            @foreach ([
                'bahan' => ['Bahan', 'bahan.csv'],
                'menu' => ['Menu', 'menu.csv'],
                'resep' => ['Komposisi Resep', 'resep.csv'],
            ] as $field => $file)
                <div style="margin-bottom:20px;">
                    <label for="{{ $field }}" style="display:block; font-weight:600; margin-bottom:8px;">
                        {{ $file[0] }} ({{ $file[1] }})
                    </label>
                    <input
                        type="file"
                        id="{{ $field }}"
                        name="{{ $field }}"
                        accept=".csv,text/csv"
                        required
                        style="width:100%;"
                    >
                    @error($field)
                        <p style="color:#b42318; margin-top:5px;">{{ $message }}</p>
                    @enderror
                </div>
            @endforeach

            <div style="background:#f8f4ef; padding:13px; border-radius:7px; margin-bottom:20px; color:#715d50;">
                Pastikan ketiga file menggunakan format CSV resmi. Data yang sudah ada dan cocok akan dipertahankan, bukan ditimpa.
            </div>

            <button type="submit"
                style="background:#684633; color:white; border:0; border-radius:7px; padding:11px 20px; font-weight:600;">
                Mulai Import
            </button>
        </form>
    </div>

    @if (session('import_summary'))
        @php($summary = session('import_summary'))

        <div style="background:white; padding:24px; border-radius:10px; margin-top:22px;">
            <h2>Hasil Import</h2>

            <div style="overflow-x:auto;">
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
                            'bahan' => 'Bahan',
                            'menu' => 'Menu',
                            'resep' => 'Komposisi Resep',
                            'total' => 'Total',
                        ] as $key => $label)
                            <tr>
                                <td>{{ $label }}</td>
                                <td>{{ $summary[$key]['berhasil'] ?? 0 }}</td>
                                <td>{{ $summary[$key]['dilewati'] ?? 0 }}</td>
                                <td>{{ $summary[$key]['gagal'] ?? 0 }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if (!empty($summary['informasi']))
                <h3 style="margin-top:22px;">Informasi</h3>
                <ul style="padding-left:20px; line-height:1.8;">
                    @foreach ($summary['informasi'] as $information)
                        <li>{{ $information }}</li>
                    @endforeach
                </ul>
            @endif

            @if (!empty($summary['perlu_ditinjau']))
                <h3 style="margin-top:22px; color:#9a5b16;">Data Perlu Ditinjau</h3>
                <ul style="padding-left:20px; line-height:1.8;">
                    @foreach ($summary['perlu_ditinjau'] as $review)
                        <li>{{ $review }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endif
@endsection
