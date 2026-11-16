<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Menu - Kedai Kopi Senja</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: Arial, sans-serif;
            background-color: #eee5dc;
            color: #444;
            padding: 30px;
        }

        .container {
            max-width: 1000px;
            margin: auto;
        }

        h2 {
            color: #70452c;
            margin-bottom: 10px;
        }

        .deskripsi {
            color: #777;
            margin-bottom: 25px;
        }

        .menu-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
        }

        .menu-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
        }

        .menu-card h3 {
            color: #70452c;
            margin-bottom: 10px;
        }

        .menu-card p {
            font-size: 14px;
            margin-bottom: 12px;
        }

        .harga {
            color: #70452c;
            font-weight: bold;
        }

        .kosong {
            background: white;
            padding: 20px;
            border-radius: 10px;
        }
    </style>
</head>

<body>
    <div class="container">
        <h2>Daftar Menu Kedai Kopi Senja</h2>
        <p class="deskripsi">Silakan lihat pilihan menu yang tersedia.</p>

        @if ($menu->isEmpty())
            <div class="kosong">
                Belum ada menu yang tersedia.
            </div>
        @else
            <div class="menu-list">
                @foreach ($menu as $item)
                    <div class="menu-card">
                        <h3>{{ $item->nama }}</h3>

                        <p>
                            {{ $item->deskripsi ?? 'Tidak ada deskripsi.' }}
                        </p>

                        <div class="harga">
                            Rp {{ number_format($item->harga, 0, ',', '.') }}
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</body>
</html>
