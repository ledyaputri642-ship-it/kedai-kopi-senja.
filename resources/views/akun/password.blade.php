<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ganti Password - Kedai Kopi Senja</title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;padding:25px;background:#f5f1ec;font-family:Arial,sans-serif;color:#44352d}
        .card{max-width:480px;margin:45px auto;background:#fff;border:1px solid #eee5dc;border-radius:12px;padding:25px}
        h2{color:#493329;font-size:21px;margin-top:0}
        label{display:block;font-size:12px;font-weight:bold;margin:16px 0 7px}
        input{width:100%;padding:11px;border:1px solid #e5d9ce;border-radius:7px}
        button{margin-top:20px;padding:11px 16px;border:0;border-radius:7px;background:#604332;color:white;cursor:pointer}
        .message{font-size:12px;margin:12px 0;color:#256029}
        .error{font-size:12px;margin:12px 0;color:#a63e32}
        a{font-size:12px;color:#76543e}
    </style>
</head>
<body>
<div class="card">
    <a href="{{ $role === 'kasir' ? route('dashboard.kasir') : route('dashboard.pelanggan') }}">← Kembali ke Dashboard</a>
    <h2>Ganti Password</h2>

    @if(session('success'))
        <p class="message">{{ session('success') }}</p>
    @endif
    @if($errors->any())
        <p class="error">{{ $errors->first() }}</p>
    @endif

    <form method="POST" action="{{ $role === 'kasir' ? route('kasir.password.update') : route('pelanggan.password.update') }}">
        @csrf
        @method('PUT')

        <label>Password Lama</label>
        <input type="password" name="current_password" required autocomplete="current-password">

        <label>Password Baru</label>
        <input type="password" name="password" required minlength="8" autocomplete="new-password">

        <label>Konfirmasi Password Baru</label>
        <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password">

        <button type="submit">Simpan Password</button>
    </form>
</div>
</body>
</html>