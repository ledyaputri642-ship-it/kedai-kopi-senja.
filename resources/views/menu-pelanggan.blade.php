<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Menu - Kedai Kopi Senja</title>
    <style>
        *{box-sizing:border-box}
        body{font-family:Arial,sans-serif;background:#eee5dc;color:#444;padding:30px;margin:0}
        .container{max-width:1000px;margin:auto}
        h2{color:#70452c;margin-bottom:10px}
        .deskripsi{color:#777;margin-bottom:25px}
        .menu-list{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:20px}
        .menu-card{background:white;padding:20px;border-radius:10px}
        .menu-card h3{color:#70452c;margin-bottom:10px}
        .menu-card p{font-size:14px;margin-bottom:12px}
        .harga{color:#70452c;font-weight:bold;margin-bottom:12px}
        .status{display:inline-block;padding:6px 10px;border-radius:20px;font-size:11px}
        .tersedia{background:#e8f5e9;color:#256029}
        .habis{background:#ffeded;color:#a63e32}
        .back{display:inline-block;margin-bottom:20px;color:#70452c;font-size:13px}
    </style>
</head>
<body>
<div class="container">
    <a class="back" href="{{ route('dashboard.pelanggan') }}">← Kembali ke Dashboard</a>
    <h2>Daftar Menu Kedai Kopi Senja</h2>
    <p class="deskripsi">Lihat informasi harga dan ketersediaan menu.</p>

    @if($menu->isEmpty())
        <div class="menu-card">Belum ada data menu.</div>
    @else
        <div class="menu-list">
            @foreach($menu as $item)
                <div class="menu-card">
                    <h3>{{ $item->nama }}</h3>
                    <p>{{ $item->deskripsi ?? 'Tidak ada deskripsi.' }}</p>
                    <div class="harga">Rp {{ number_format($item->harga, 0, ',', '.') }}</div>
                    <span class="status {{ !$item->is_active || $item->status === 'habis' ? 'habis' : 'tersedia' }}">
                        @if (!$item->is_active)
                            Nonaktif
                        @elseif ($item->status === 'tersedia')
                            Tersedia
                        @else
                            Habis
                        @endif
                    </span>
                </div>
            @endforeach
        </div>
    @endif
</div>
</body>
</html>