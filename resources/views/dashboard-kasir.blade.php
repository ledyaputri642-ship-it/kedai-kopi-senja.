<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Kasir - Kedai Kopi Senja</title>
    <style>
        body {
            align-items: center;
            background: #eee5dc;
            color: #444;
            display: flex;
            font-family: Arial, sans-serif;
            justify-content: center;
            margin: 0;
            min-height: 100vh;
        }

        .container {
            background: #fff;
            border-radius: 10px;
            max-width: 600px;
            padding: 32px;
            width: calc(100% - 48px);
        }

        h1 {
            color: #70452c;
        }

        .logout-button {
            background: #70452c;
            border: 0;
            border-radius: 6px;
            color: #fff;
            cursor: pointer;
            padding: 11px 18px;
        }
    </style>
</head>
<body>
    <main class="container">
        <h1>Dashboard Kasir</h1>
        <p>Halo, {{ Auth::user()->name }}.</p>
        <p>Anda masuk sebagai Kasir.</p>

        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="logout-button">Logout</button>
        </form>
    </main>
</body>
</html>
