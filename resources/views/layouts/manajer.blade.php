<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Panel Manajer') - Kedai Kopi Senja</title>

    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #f7f4ef;
            color: #34251f;
            font-size: 13px;
        }

        .sidebar {
            width: 235px;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            display: flex;
            flex-direction: column;
            background: #302019;
            color: #fff;
            padding: 22px 15px;
            overflow-y: auto;
            overflow-x: hidden;
            z-index: 100;
        }

        .brand {
            height: 76px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-bottom: 1px solid #554137;
            margin-bottom: 24px;
        }

        .brand-name {
            color: #e8c9a6;
            font-size: 15px;
            font-weight: 700;
            letter-spacing: 1.3px;
            text-align: center;
        }

        .brand small {
            display: block;
            color: #b9a395;
            font-size: 10px;
            font-weight: 400;
            letter-spacing: 2px;
            margin-top: 5px;
        }

        .nav-title {
            color: #a99484;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1.2px;
            margin: 22px 10px 9px;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            color: #e6ddd6;
            text-decoration: none;
            padding: 10px 12px;
            margin-bottom: 4px;
            border-radius: 7px;
            font-size: 12px;
            transition: .2s;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #574033;
            color: #f1d2ad;
        }

        .sidebar a.active {
            border-left: 3px solid #d6a66f;
        }

        .logout-form {
            margin-top: auto;
            padding-top: 15px;
            border-top: 1px solid #554137;
        }

        .logout-button {
            width: 100%;
            padding: 11px 12px;
            border: none;
            border-radius: 7px;
            background: #57352d;
            color: #f2c7b9;
            text-align: left;
            font-size: 12px;
            cursor: pointer;
            transition: .2s;
        }

        .logout-button:hover {
            background: #75463b;
            color: white;
        }

        .content {
            width: calc(100% - 235px);
            min-width: 0;
            min-height: 100vh;
            margin-left: 235px;
            padding: 28px 32px;
        }

        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            min-width: 0;
            margin-bottom: 28px;
            padding-bottom: 17px;
            border-bottom: 1px solid #e9e1d8;
        }

        .topbar > div { min-width: 0; }

        .topbar h2 {
            font-size: 19px;
            font-weight: 650;
            color: #38271f;
            overflow-wrap: anywhere;
        }

        .topbar p {
            color: #928176;
            font-size: 11px;
            margin-top: 5px;
        }

        .page-content { width: 100%; min-width: 0; }
        .page-content h2 { font-size: 19px; margin-bottom: 18px; }
        .page-content h3 { font-size: 15px; margin-bottom: 12px; }

        .page-content p,
        .page-content label,
        .page-content input,
        .page-content select,
        .page-content textarea,
        .page-content button,
        .page-content td,
        .page-content th { font-size: 12px; }

        .page-content table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            border-radius: 9px;
            overflow: hidden;
        }

        .page-content th,
        .page-content td {
            padding: 12px 14px;
            border-bottom: 1px solid #eee8e1;
            text-align: left;
        }

        .page-content th {
            background: #f0e8df;
            color: #594438;
            font-weight: 650;
        }

        .page-content input,
        .page-content select,
        .page-content textarea {
            padding: 9px 11px;
            border: 1px solid #ded4ca;
            border-radius: 6px;
            background: #fff;
        }

        .page-content button { cursor: pointer; }

        @media (max-width: 768px) {
            .sidebar { width: 190px; padding: 18px 10px; }
            .content {
                width: calc(100% - 190px);
                margin-left: 190px;
                padding: 20px 16px;
            }
        }

        @media (max-width: 560px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            .content {
                width: 100%;
                margin-left: 0;
                padding: 20px 14px;
            }
            .brand { height: 55px; margin-bottom: 12px; }
        }
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="brand">
            <div class="brand-name">
                KEDAI KOPI SENJA
                <small>MANAGER PANEL</small>
            </div>
        </div>

        <div class="nav-title">MENU UTAMA</div>
        <a href="{{ route('dashboard.manajer') }}"
           class="{{ request()->routeIs('dashboard.manajer') ? 'active' : '' }}">
            Dashboard Manajer
        </a>

        <div class="nav-title">DATA MASTER</div>
        <a href="{{ route('data-menu.index') }}"
           class="{{ request()->routeIs('data-menu.*') ? 'active' : '' }}">
            Data Menu
        </a>
        <a href="{{ route('kategori-menu.index') }}"
           class="{{ request()->routeIs('kategori-menu.*') ? 'active' : '' }}">
            Kategori Menu
        </a>
        <a href="{{ route('resep.index') }}"
           class="{{ request()->routeIs('resep.*') ? 'active' : '' }}">
            Data Resep
        </a>
        <a href="{{ route('bahan.index') }}"
           class="{{ request()->routeIs('bahan.*') ? 'active' : '' }}">
            Data Bahan
        </a>

        <div class="nav-title">PERSEDIAAN</div>
        <a href="{{ route('stok-bahan.index') }}"
           class="{{ request()->routeIs('stok-bahan.*') ? 'active' : '' }}">
            Stok Bahan
        </a>
        <a href="{{ route('stok.index') }}"
           class="{{ request()->routeIs('stok.*') ? 'active' : '' }}">
            Stok Masuk
        </a>
        <a href="{{ route('laporan.index') }}#bahan"
           class="{{ request()->routeIs('laporan.index') && request()->get('bagian') === 'bahan' ? 'active' : '' }}">
            Laporan Bahan Menipis
        </a>

        <div class="nav-title">LAPORAN</div>
        <a href="{{ route('laporan.index') }}#penjualan">
            Laporan Penjualan
        </a>
        <a href="{{ route('laporan.index') }}#margin">
            HPP dan Margin
        </a>

        <form action="{{ route('logout') }}" method="POST" class="logout-form">
            @csrf
            <button type="submit" class="logout-button">Logout</button>
        </form>
    </aside>

    <main class="content">
        <div class="topbar">
            <div>
                <h2>@yield('heading', 'Panel Manajer')</h2>
                <p>Kelola operasional Kedai Kopi Senja</p>
            </div>
        </div>

        <section class="page-content">
            @yield('content')
        </section>
    </main>
</body>
</html>