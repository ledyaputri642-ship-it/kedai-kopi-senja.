@extends('layouts.manajer')

@section('title', 'Kategori Menu')
@section('heading', 'Kategori Menu')

@section('content')
    <style>
        .kategori-menu-page,
        .kategori-menu-page * {
            box-sizing: border-box;
        }

        .kategori-menu-page {
            width: 100%;
            min-width: 0;
            color: #34251f;
        }

        .kategori-menu-page__header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 16px;
        }

        .kategori-menu-page__header h2 {
            margin: 0 0 5px;
            font-size: 18px;
            line-height: 1.35;
        }

        .kategori-menu-page__header p,
        .kategori-menu-card__meta,
        .kategori-menu-card__empty,
        .menu-tanpa-kategori__empty {
            color: #78685e;
        }

        .kategori-menu-page__header p {
            line-height: 1.5;
        }

        .kategori-menu-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 36px;
            padding: 8px 13px;
            border: 0;
            border-radius: 6px;
            background: #3b2922;
            color: #fff;
            font: inherit;
            font-weight: 600;
            line-height: 1.3;
            text-decoration: none;
            white-space: nowrap;
            cursor: pointer;
        }

        .kategori-menu-button:hover {
            background: #574033;
            color: #fff;
        }

        .kategori-menu-button--edit {
            background: #795548;
        }

        .kategori-menu-button--delete {
            background: #8a2721;
        }

        .kategori-menu-button--activate {
            background: #287443;
        }

        .kategori-menu-notice {
            margin-bottom: 14px;
            padding: 11px 14px;
            border-radius: 6px;
            line-height: 1.5;
        }

        .kategori-menu-notice--success {
            background: #e8f5e9;
            color: #256029;
        }

        .kategori-menu-notice--error {
            background: #fdecea;
            color: #8a2721;
        }

        .kategori-menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 290px), 1fr));
            align-items: stretch;
            gap: 14px;
            margin-bottom: 16px;
        }

        .kategori-menu-card {
            display: flex;
            flex-direction: column;
            min-width: 0;
            padding: 17px;
            overflow-wrap: anywhere;
            border: 1px solid #e9e1d8;
            border-radius: 9px;
            background: #fff;
        }

        .kategori-menu-card__header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 10px;
        }

        .kategori-menu-card__header h3 {
            margin: 0 0 4px;
            font-size: 16px;
            line-height: 1.35;
        }

        .kategori-menu-card__meta {
            line-height: 1.45;
        }

        .kategori-menu-card__count {
            flex: 0 0 auto;
            padding: 4px 8px;
            border-radius: 999px;
            background: #f3ece5;
            color: #594438;
            line-height: 1.4;
            white-space: nowrap;
        }

        .kategori-menu-card__menus {
            display: grid;
            gap: 7px;
            margin: 14px 0 18px;
            padding: 0;
            list-style: none;
        }

        .kategori-menu-card__menus li {
            padding: 8px 10px;
            border-radius: 5px;
            background: #faf8f5;
            line-height: 1.45;
            overflow-wrap: anywhere;
        }

        .kategori-menu-card__empty {
            margin: 14px 0 18px;
            line-height: 1.5;
        }

        .kategori-menu-card__actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            margin-top: auto;
        }

        .kategori-menu-card__actions form {
            margin: 0;
        }

        .kategori-menu-empty {
            grid-column: 1 / -1;
            padding: 18px;
            border: 1px solid #e9e1d8;
            border-radius: 9px;
            background: #fff;
            color: #78685e;
            line-height: 1.5;
        }

        .menu-tanpa-kategori {
            padding: 16px 18px;
            border: 1px solid #e9e1d8;
            border-radius: 9px;
            background: #fff;
        }

        .menu-tanpa-kategori h3 {
            margin: 0 0 10px;
            font-size: 15px;
            line-height: 1.4;
        }

        .menu-tanpa-kategori__list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 230px), 1fr));
            gap: 7px;
        }

        .menu-tanpa-kategori__item {
            min-width: 0;
            padding: 8px 10px;
            border-radius: 5px;
            background: #faf8f5;
            line-height: 1.45;
            overflow-wrap: anywhere;
        }

        .menu-tanpa-kategori__empty {
            line-height: 1.5;
        }

        @media (max-width: 560px) {
            .kategori-menu-page__header {
                align-items: stretch;
            }

            .kategori-menu-page__header .kategori-menu-button {
                width: 100%;
            }

            .kategori-menu-card__actions {
                align-items: stretch;
            }
        }
    </style>

    <div class="kategori-menu-page">
        <header class="kategori-menu-page__header">
            <div>
                <h2>Kelola Kategori Menu</h2>
                <p>Kategori mengikuti master resmi Varian C.</p>
            </div>
            @if ($kategoriTersedia !== [])
                <a class="kategori-menu-button" href="{{ route('kategori-menu.create') }}">
                    + Tambah dari Master
                </a>
            @endif
        </header>

        @if (session('success'))
            <div class="kategori-menu-notice kategori-menu-notice--success" role="status">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="kategori-menu-notice kategori-menu-notice--error" role="alert">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="kategori-menu-notice kategori-menu-notice--error" role="alert">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="kategori-menu-grid" aria-label="Daftar kategori menu">
            @forelse ($kategoriMenus as $kategoriMenu)
                <article class="kategori-menu-card">
                    <div class="kategori-menu-card__header">
                        <div>
                            <h3>{{ $kategoriMenu->nama_kategori }}</h3>
                            <p class="kategori-menu-card__meta">
                                Kode: {{ $kategoriMenu->kode_kategori }} ·
                                {{ $kategoriMenu->is_active ? 'Aktif' : 'Nonaktif' }}
                            </p>
                        </div>
                        <span class="kategori-menu-card__count">
                            {{ $kategoriMenu->menus->count() }} menu
                        </span>
                    </div>

                    @if ($kategoriMenu->menus->isNotEmpty())
                        <ul class="kategori-menu-card__menus">
                            @foreach ($kategoriMenu->menus as $menu)
                                <li>{{ $menu->nama }}</li>
                            @endforeach
                        </ul>
                    @else
                        <p class="kategori-menu-card__empty">Belum ada menu pada kategori ini.</p>
                    @endif

                    <div class="kategori-menu-card__actions">
                        <a class="kategori-menu-button kategori-menu-button--edit"
                           href="{{ route('kategori-menu.edit', $kategoriMenu) }}">
                            Kelola Menu
                        </a>
                        <form action="{{ route('kategori-menu.toggle-status', $kategoriMenu) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <button class="kategori-menu-button {{ $kategoriMenu->is_active ? 'kategori-menu-button--delete' : 'kategori-menu-button--activate' }}" type="submit">
                                {{ $kategoriMenu->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                            </button>
                        </form>
                    </div>
                </article>
            @empty
                <p class="kategori-menu-empty">Belum ada kategori dari master resmi.</p>
            @endforelse
        </section>

        <section class="menu-tanpa-kategori" aria-labelledby="menu-tanpa-kategori-title">
            <h3 id="menu-tanpa-kategori-title">Menu Belum Dikategorikan</h3>
            @if ($menuTanpaKategori->isNotEmpty())
                <div class="menu-tanpa-kategori__list">
                    @foreach ($menuTanpaKategori as $menu)
                        <div class="menu-tanpa-kategori__item">
                            {{ $menu->kode }} — {{ $menu->nama }}
                        </div>
                    @endforeach
                </div>
            @else
                <p class="menu-tanpa-kategori__empty">Semua menu sudah memiliki kategori.</p>
            @endif
        </section>
    </div>
@endsection
