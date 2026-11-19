@extends('layouts.manajer')

@section('title', 'Dashboard Manajer')
@section('heading', 'Dashboard Manajer')

@section('content')
<style>
.manager-welcome{background:linear-gradient(120deg,#493329,#795941);padding:28px;border-radius:14px;color:white;margin-bottom:22px}
.manager-welcome h2{font-size:23px;margin:0 0 8px;color:white}
.manager-welcome p{margin:0;color:#eadbd0;font-size:13px}
.manager-date{display:inline-block;margin-top:17px;padding:8px 12px;background:#ffffff20;border-radius:7px;font-size:11px}
.manager-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin-bottom:22px}
.manager-stat{background:white;border:1px solid #eee5dc;border-radius:12px;padding:21px}
.manager-stat-top{display:flex;justify-content:space-between;align-items:center}
.manager-stat-label{color:#8f7d70;font-size:12px}
.manager-stat-icon{width:36px;height:36px;display:grid;place-items:center;background:#f5eee8;border-radius:9px;color:#604332;font-size:17px}
.manager-stat strong{display:block;font-size:25px;color:#493329;margin:16px 0 5px}
.manager-stat small{color:#a09287;font-size:11px}
.manager-bottom{display:grid;grid-template-columns:1.2fr 1fr;gap:16px}
.manager-panel{background:white;border:1px solid #eee5dc;border-radius:12px;padding:22px}
.manager-panel h3{font-size:15px;color:#493329;margin:0 0 7px}
.manager-panel p{font-size:12px;color:#998a7e;margin:0}
.manager-actions{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:18px}
.manager-action{display:block;text-decoration:none;padding:13px;border:1px solid #eee5dc;border-radius:9px;color:#604332;font-size:12px;font-weight:600}
.manager-action:hover{background:#f8f3ee}
.manager-note{margin-top:16px;padding:13px;background:#f8f3ee;border-radius:9px;color:#79685b;font-size:12px;line-height:1.6}
@media(max-width:850px){.manager-stats{grid-template-columns:1fr 1fr}.manager-bottom{grid-template-columns:1fr}}
@media(max-width:520px){.manager-stats{grid-template-columns:1fr}.manager-welcome{padding:21px}.manager-actions{grid-template-columns:1fr}}
</style>

<section class="manager-welcome">
    <h2>Selamat Datang, {{ Auth::user()->name }}!</h2>
    <p>Pantau aktivitas dan kinerja operasional Kedai Kopi Senja.</p>
    <div class="manager-date">{{ now()->translatedFormat('l, d F Y') }}</div>
</section>

<section class="manager-stats">
    <article class="manager-stat">
        <div class="manager-stat-top">
            <span class="manager-stat-label">Pesanan Hari Ini</span>
            <span class="manager-stat-icon">☕</span>
        </div>
        <strong>{{ $jumlahPesananHariIni }}</strong>
        <small>Total pesanan masuk hari ini</small>
    </article>
    <article class="manager-stat">
        <div class="manager-stat-top">
            <span class="manager-stat-label">Pesanan Baru</span>
            <span class="manager-stat-icon">◷</span>
        </div>
        <strong>{{ $jumlahPesananBaru }}</strong>
        <small>Pesanan menunggu diproses</small>
    </article>
    <article class="manager-stat">
        <div class="manager-stat-top">
            <span class="manager-stat-label">Penjualan Selesai Hari Ini</span>
            <span class="manager-stat-icon">Rp</span>
        </div>
        <strong style="font-size:22px">Rp {{ number_format((float) $penjualanSelesaiHariIni, 0, ',', '.') }}</strong>
        <small>Total penjualan selesai hari ini</small>
    </article>
</section>

<section class="manager-bottom">
    <div class="manager-panel">
        <h3>Akses Cepat</h3>
        <p>Pilih bagian pengelolaan kedai.</p>
        <div class="manager-actions">
            <a class="manager-action" href="{{ route('bahan.index') }}">▤ &nbsp; Data Bahan</a>
            <a class="manager-action" href="{{ route('data-menu.index') }}">☕ &nbsp; Data Menu</a>
            <a class="manager-action" href="{{ route('resep.index') }}">▦ &nbsp; Data Resep</a>
            <a class="manager-action" href="{{ route('laporan.index') }}">▥ &nbsp; Laporan</a>
        </div>
    </div>
    <div class="manager-panel">
        <h3>Informasi Operasional</h3>
        <p>Ringkasan aktivitas kedai hari ini.</p>
        <div class="manager-note">
            <strong>Pesanan masuk:</strong> {{ $jumlahPesananHariIni }} pesanan<br>
            <strong>Perlu diproses:</strong> {{ $jumlahPesananBaru }} pesanan<br>
            <strong>Penjualan selesai:</strong> Rp {{ number_format((float) $penjualanSelesaiHariIni, 0, ',', '.') }}
        </div>
        <div class="manager-note">Pastikan stok bahan, ketersediaan menu, dan transaksi selalu terpantau.</div>
    </div>
</section>
@endsection