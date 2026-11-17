<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Bahan</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f7f2eb;
            padding: 30px;
            color: #493629;
        }

        .container {
            max-width: 600px;
            margin: auto;
            background: white;
            padding: 25px;
            border-radius: 10px;
        }

        label {
            display: block;
            margin-top: 15px;
        }

        input, select {
            width: 100%;
            padding: 10px;
            margin-top: 6px;
            box-sizing: border-box;
        }

        button, a {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 15px;
            background: #795548;
            color: white;
            border: none;
            border-radius: 5px;
            text-decoration: none;
            cursor: pointer;
        }

        .error {
            color: red;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Edit Bahan</h2>

        @if ($errors->any())
            <div class="error">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('bahan.update', $bahan->id) }}" method="POST">
            @csrf
            @method('PUT')

            <label>Kode Bahan</label>
            <input type="text" name="kode"
                   value="{{ old('kode', $bahan->kode) }}" required>

            <label>Nama Bahan</label>
            <input type="text" name="nama"
                   value="{{ old('nama', $bahan->nama) }}" required>

            <label>Satuan</label>
            <select name="satuan" required>
                @foreach (['kg', 'g', 'liter', 'ml', 'pcs'] as $satuan)
                    <option value="{{ $satuan }}"
                        {{ old('satuan', $bahan->satuan) == $satuan ? 'selected' : '' }}>
                        {{ $satuan }}
                    </option>
                @endforeach
            </select>

            <label>Stok</label>
            <input type="number" name="stok" min="0" step="0.01"
                   value="{{ old('stok', $bahan->stok) }}" required>

            <label>Stok Minimum</label>
            <input type="number" name="stok_minimum" min="0" step="0.01"
                   value="{{ old('stok_minimum', $bahan->stok_minimum) }}" required>

            <label>Harga per Satuan</label>
            <input type="number" name="harga_per_satuan" min="0" step="0.01"
                   value="{{ old('harga_per_satuan', $bahan->harga_per_satuan) }}" required>

            <button type="submit">Simpan Perubahan</button>
            <a href="{{ route('bahan.index') }}">Kembali</a>
        </form>
    </div>
</body>
</html>