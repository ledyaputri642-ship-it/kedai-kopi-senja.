<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Kasir') - Kedai Kopi Senja</title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;background:#f5f1ec;color:#44352d;font-family:Arial,sans-serif}
        .sidebar{position:fixed;inset:0 auto 0 0;width:225px;background:#493329;color:#fff;padding:25px 17px}
        .brand{font-size:18px;font-weight:bold;margin:5px 10px 35px}
        .nav-link{display:block;padding:13px 14px;margin:7px 0;border-radius:7px;color:#eee2d8;text-decoration:none;font-size:13px}
        .nav-link:hover,.nav-link.active{background:#72513e;color:#fff}
        .main{margin-left:225px;min-height:100vh}
        .topbar{height:70px;background:#fff;border-bottom:1px solid #eee5dc;display:flex;align-items:center;justify-content:space-between;padding:0 30px}
        .topbar form{margin:0}
        .topbar strong{font-size:14px}
        .logout{border:0;background:#70452c;color:#fff;padding:9px 14px;border-radius:6px;cursor:pointer}
        .content{padding:28px 30px}
        @media(max-width:700px){
            .sidebar{position:static;width:100%;padding:14px}
            .brand{margin:5px 10px 12px}
            .nav-link{display:inline-block;margin:3px}
            .main{margin-left:0}
            .content{padding:16px}
            .topbar{padding:0 16px}
        }
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="brand">KEDAI KOPI SENJA</div>
        <a class="nav-link" href="{{ route('dashboard.kasir') }}">Dashboard</a>
        <a class="nav-link {{ request()->routeIs('kasir.pesanan.create') ? 'active' : '' }}" href="{{ route('kasir.pesanan.create') }}">Pesanan Baru</a>
        <a class="nav-link {{ request()->routeIs('kasir.pesanan.index') || request()->routeIs('kasir.pesanan.show') ? 'active' : '' }}" href="{{ route('kasir.pesanan.index') }}">Daftar Pesanan</a>
        <a class="nav-link {{ request()->routeIs('kasir.menu.*') ? 'active' : '' }}" href="{{ route('kasir.menu.index') }}">Daftar Menu</a>
        <a class="nav-link {{ request()->routeIs('kasir.password.*') ? 'active' : '' }}" href="{{ route('kasir.password.edit') }}">Ganti Password</a>
    </aside>

    <main class="main">
        <header class="topbar">
            <strong>@yield('title', 'Dashboard Kasir')</strong>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button class="logout" type="submit">Logout</button>
            </form>
        </header>
        <section class="content">
            @yield('content')
        </section>
    </main>
</body>
</html>