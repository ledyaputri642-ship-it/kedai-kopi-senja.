<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password - Kedai Kopi Senja</title>
    <style>
        * { box-sizing: border-box; }
        body {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
            padding: 16px;
            background: #eee5dc;
            color: #44352d;
            font-family: Arial, sans-serif;
        }
        .password-card {
            width: 100%;
            max-width: 410px;
            padding: 28px;
            border-radius: 10px;
            background: #fff;
        }
        h1 { margin: 0 0 10px; color: #70452c; font-size: 21px; }
        p { margin: 0 0 20px; color: #777; font-size: 13px; line-height: 1.6; }
        label { display: block; margin-bottom: 7px; font-size: 13px; }
        input {
            width: 100%;
            margin-bottom: 16px;
            padding: 11px;
            border: 1px solid #ddd;
            border-radius: 6px;
        }
        button {
            width: 100%;
            padding: 12px;
            border: 0;
            border-radius: 6px;
            background: #70452c;
            color: #fff;
            cursor: pointer;
        }
        .notice { margin-bottom: 14px; color: #287a3d; font-size: 13px; line-height: 1.5; }
        .error { margin-bottom: 14px; color: #c0392b; font-size: 13px; }
        .back { display: block; margin-top: 18px; color: #70452c; font-size: 13px; text-align: center; }
    </style>
</head>
<body>
    <main class="password-card">
        <h1>Lupa Password</h1>
        <p>Masukkan email akun pelanggan. Jika terdaftar, tautan untuk mengatur password baru akan dikirim.</p>

        @if (session('status'))
            <div class="notice" role="status">{{ session('status') }}</div>
        @endif

        @error('email')
            <div class="error" role="alert">{{ $message }}</div>
        @enderror

        <form action="{{ route('password.email') }}" method="POST">
            @csrf
            <label for="email">Email pelanggan</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus>
            <button type="submit">Kirim Tautan Reset</button>
        </form>

        <a class="back" href="{{ route('login') }}">Kembali ke Login</a>
    </main>
</body>
</html>
