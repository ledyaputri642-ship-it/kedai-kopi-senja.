<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Kedai Kopi Senja</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: Arial, sans-serif;
            background-color: #eee5dc;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 10px;
        }

        .login-container {
            background-color: white;
            width: 100%;
            max-width: 380px;
            padding: 30px;
            border-radius: 10px;
        }

        .judul {
            text-align: center;
            margin-bottom: 25px;
        }

        .judul h2 {
            color: #70452c;
            margin-bottom: 8px;
        }

        .judul p {
            color: #777;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 7px;
            color: #444;
            font-size: 14px;
        }

        .form-group input {
            width: 100%;
            padding: 11px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
        }

        .btn-login {
            width: 100%;
            padding: 12px;
            background-color: #70452c;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 15px;
            cursor: pointer;
        }

        .btn-login:hover {
            background-color: #593720;
        }

        .error {
            color: #c0392b;
            font-size: 13px;
            margin-bottom: 15px;
        }

        .success {
            color: #287a3d;
            font-size: 13px;
            margin-bottom: 15px;
        }

        .daftar {
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
            color: #666;
        }

        .daftar a {
            color: #70452c;
            text-decoration: none;
            font-weight: bold;
        }

        .lupa-password {
            display: block;
            margin-top: 12px;
            color: #70452c;
            font-size: 13px;
            text-align: right;
            text-decoration: none;
        }
    </style>
</head>

<body>
    <div class="login-container">

        <div class="judul">
            <h2>Kedai Kopi Senja</h2>
            <p>Silakan masuk dengan akun Anda</p>
        </div>

        @if (session('success'))
            <div class="success">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="error">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('login.store') }}" method="POST">
            @csrf

            <div class="form-group">
                <label for="email">Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Masukkan email"
                    value="{{ old('email') }}"
                    required
                >
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Masukkan password"
                    required
                >
            </div>

            <button type="submit" class="btn-login">
                Masuk
            </button>
        </form>

        <a class="lupa-password" href="{{ route('password.request') }}">Lupa password?</a>

        <div class="daftar">
            Belum punya akun?
            <a href="{{ route('register') }}">Daftar sekarang</a>
        </div>

    </div>
</body>
</html>
