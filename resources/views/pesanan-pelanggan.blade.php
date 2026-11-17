<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Pesanan - Kedai Kopi Senja</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #eee5dc;
            color: #444;
            padding: 30px;
        }

        .container {
            max-width: 800px;
            margin: auto;
        }

        h2 {
            color: #70452c;
        }

        .deskripsi {
            color: #777;
            margin-bottom: 25px;
        }

        .form-meja, .menu-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 15px;
        }

        .form-meja label {
            display: block;
            margin-bottom: 8px;
        }

        input, select {
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        .menu-card {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
        }

        .menu-card h3 {
            color: #70452c;
            margin-bottom: 8px;
        }

        .harga {
            color: #70452c;
            font-weight: bold;
        }

        .jumlah {
            width: 75px;
        }

        button {
            background: #70452c;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 6px;
            cursor: pointer;
        }

        .pesan {
            background: #dff0df;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 15px;
        }

        .error {
            color: #b00020;
            margin-bottom: 15px;
        }
    </style>
</head>

<body>
<div class="container">

    <h2>Buat Pesanan</h2>
    <p class="deskripsi">
        Pilih menu dan masukkan jumlah yang ingin dipesan.
    </p>

    @if (session('success'))
        <div class="pesan">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="error">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form action="{{ route('pesanan.store') }}" method="POST">
        @csrf

        <div class="form-meja">
            <label for="nomor_meja">Nomor Meja (1–10)</label>
            <input
                type="number"
                name="nomor_meja"
                id="nomor_meja"
                min="1"
                max="10"
                value="{{ old('nomor_meja') }}"
                required
            >

            <br><br>

            <label for="metode">Metode Pembayaran</label>
            <select name="metode" id="metode" required>
                <option value="">Pilih metode</option>
                <option value="tunai">Tunai</option>
                <option value="qris">QRIS</option>
            </select>
        </div>

        @forelse ($menu as $item)
            <div class="menu-card">
                <div>
                    <h3>{{ $item->nama }}</h3>

                    <p>{{ $item->deskripsi ?? 'Tidak ada deskripsi.' }}</p>

                    <p class="harga">
                        Rp {{ number_format($item->harga, 0, ',', '.') }}
                    </p>
                </div>

                <input
                    type="number"
                    class="jumlah"
                    name="jumlah[{{ $item->id }}]"
                    min="0"
                    value="0"
                >
            </div>
        @empty
            <p>Belum ada menu yang tersedia.</p>
        @endforelse

        <button type="submit">Buat Pesanan</button>

    </form>
</div>
</body>
</html>
