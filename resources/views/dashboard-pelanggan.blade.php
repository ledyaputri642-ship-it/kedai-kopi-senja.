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
    </style>
</head>
<body>
    <div class="container">
        <h2>Selamat Datang di Kedai Kopi Senja!</h2>

        <p>Halo, {{ Auth::user()->name }}.</p>

        <p>Selamat datang di halaman pelanggan.</p>
    </div>
</body>
</html>
