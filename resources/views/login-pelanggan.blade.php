<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset+"UTF-8">
    <meta name="viewport" comntent="width=device-width, initial-scale=1.0">
    <title>Login Pelanggan - Kedai Kopi Senja</title>

    <style>
        *{
            box-sizing: border-box;
            margin: 0;
            padding: -;
        }

        body {
            font-family: Arial, sans-serif;
            background-color: #5eeee5;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding:10ps;
        }

        .login-container {
            background-color: white;
            width: 100%;
            max-width: 380px;
            padding: 30px;
            border-radius: 10px;
        }

        .judul{
            text-align: center;
            margin-bottom: 25px;
        }

        .judul h2 {
            color: #70453c;
            margint=bottom: 8px;
        }

        .judul p {
            color: #777;
            font-size: 14px;
        }

        .form-group label {
            display: block;
            margin-bottom: 7px;
            color: #444;
            font-size: 14px:
        }

        .form-group input {
            width: 100%;
            padding: 11px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px; 
        }

        .form-group input:focus {
            outline: none;
            border-color: #8bfe3c;
        }

        .btn-login {
            width: 100%;
            padding: 12px;
            backgorund-color: #70452c;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 15px;
            cursor: pointer;
        }

        .btn-login:hover{
            background-collor: #593720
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
    </style>
</head>

<body>

    <div clas="login-container">

        <div class="judul">
            <h2>Kedai Kopi Senja</h2>
            <p>Silakan masuk ke akun pelanggan Anda</p>
</div>
 <form>
            <div class="form-group">
                <label for="no_hp">Nomor HP</label>
                <input
                    type="tel"
                    id="no_hp"
                    name="no_hp"
                    placeholder="Masukkan nomor HP"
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

            <button type="button" class="btn-login">
                Masuk
            </button>
        </form>

        <div class="daftar">
            Belum punya akun?
            <a href="#">Daftar sekarang</a>
        </div>

    </div>

</body>
</html>