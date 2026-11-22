@extends('layouts.kasir')

@section('title', 'Daftar Menu')

@section('content')
<style>
.menu-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:15px}
.menu-card{background:#fff;border:1px solid #eee5dc;border-radius:10px;padding:18px}
.menu-card h3{font-size:15px;color:#493329;margin-bottom:8px}
.menu-card p{font-size:12px;color:#86786d;line-height:1.5;margin-bottom:12px}
.menu-price{font-weight:bold;color:#70452c;margin-bottom:12px}
.menu-status{display:inline-block;padding:6px 10px;border-radius:20px;font-size:11px}
.available{background:#e8f5e9;color:#256029}
.unavailable{background:#ffeded;color:#a63e32}
</style>

<h2 style="font-size:21px;color:#493329;margin-bottom:8px">Daftar Menu</h2>
<p style="font-size:12px;color:#948477;margin-bottom:20px">Informasi harga dan ketersediaan menu.</p>

@if($menu->isEmpty())
    <div class="menu-card">Belum ada data menu.</div>
@else
    <div class="menu-grid">
        @foreach($menu as $item)
            <div class="menu-card">
                <h3>{{ $item->nama }}</h3>
                <p>{{ $item->deskripsi ?: 'Tidak ada deskripsi.' }}</p>
                <div class="menu-price">Rp {{ number_format($item->harga, 0, ',', '.') }}</div>
                @if(!$item->is_active)
                    <span class="menu-status unavailable">Nonaktif manual</span>
                @elseif($item->status === 'tersedia')
                    <span class="menu-status available">Tersedia</span>
                @else
                    <span class="menu-status unavailable">Habis</span>
                @endif
            </div>
        @endforeach
    </div>
@endif
@endsection