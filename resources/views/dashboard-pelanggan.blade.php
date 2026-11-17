
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Pelanggan - Kedai Kopi Senja</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #eee5dc;
            margin: 0;
            padding: 30px;
            color: #444;
        }

        .container {
            max-width: 900px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
        }

        h2 {
            color: #70452c;
        }

        .btn-menu {
            display: inline-block;
            background-color: #70452c;
            color: white;
            padding: 12px 20px;
            text-decoration: none;
            border-radius: 6px;
            margin-top: 15px;
        }

        .btn-menu:hover {
            background-color: #593720;
        }
    </style>
</head>

<body>
    <div class="container">
        <h2>Selamat Datang di Kedai Kopi Senja!</h2>

        <p>Halo, {{ Auth::user()->name }}.</p>

        <p>Selamat datang di halaman pelanggan.</p>

        <a href="{{ route('menu.pelanggan') }}" class="btn-menu">
            Lihat Daftar Menu
        </a>

        
<a href="{{ route('pesanan.create') }}" class="btn-menu">
    Buat Pesanan
</a>

    </div>
</body>
</html>
