@extends('layouts.kasir')

@section('title', 'Dashboard Kasir')

@section('content')
@php
    $hariIni = \Illuminate\Support\Facades\DB::table('pesanan')
        ->whereDate('created_at', today());

    $pesananHariIni = (clone $hariIni)->count();
    $pesananBaru = (clone $hariIni)->where('status', 'baru')->count();
    $pesananProses = (clone $hariIni)->where('status', 'diproses')->count();
    $pesananSelesai = (clone $hariIni)->where('status', 'selesai')->count();

    $terbaru = \Illuminate\Support\Facades\DB::table('pesanan')
        ->leftJoin('users', 'pesanan.user_id', '=', 'users.id')
        ->select('pesanan.*', 'users.name as nama_pelanggan')
        ->orderByDesc('pesanan.created_at')
        ->limit(5)
        ->get();
@endphp

<style>
.dash-welcome{background:#604332;border-radius:14px;padding:27px 30px;color:#fff;margin-bottom:23px;display:flex;align-items:center;justify-content:space-between;gap:20px}
.dash-welcome h2{font-size:23px;margin:0 0 9px}
.dash-welcome p{font-size:12px;color:#eadbd0;margin:0}
.welcome-tag{background:#795941;padding:10px 15px;border-radius:8px;font-size:11px;white-space:nowrap}
.dash-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:15px;margin-bottom:23px}
.dash-card{background:#fff;border:1px solid #eee5dc;border-radius:12px;padding:19px}
.dash-card small{color:#948477;font-size:11px}
.dash-card strong{display:block;color:#493329;font-size:26px;margin:13px 0 5px}
.dash-card span{font-size:10px;color:#a09287}
.dash-panel{background:#fff;border:1px solid #eee5dc;border-radius:13px;padding:22px}
.dash-panel-head{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:18px}
.dash-panel-head h3{font-size:16px;color:#493329;margin:0 0 5px}
.dash-panel-head p{font-size:11px;color:#a09287;margin:0}
.dash-link{background:#604332;color:#fff;text-decoration:none;padding:9px 13px;border-radius:7px;font-size:11px}
.dash-table-wrap{overflow-x:auto}
.dash-table{width:100%;border-collapse:collapse;min-width:580px}
.dash-table th{background:#f7f3ef;color:#8b786a;text-align:left;padding:12px;font-size:10px;text-transform:uppercase}
.dash-table td{padding:14px 12px;border-bottom:1px solid #f0eae4;font-size:12px;color:#59483d}
.dash-table td:first-child{font-weight:600;color:#604332}
.dash-status{padding:5px 9px;border-radius:20px;font-size:10px;background:#fff3df;color:#a36b17}
.dash-status.diproses{background:#e9f0ff;color:#4166a8}
.dash-status.selesai{background:#e6f5e9;color:#39804b}
.dash-status.dibatalkan{background:#fcebea;color:#b34d42}
.dash-empty{text-align:center;padding:30px;color:#95877c;font-size:12px}
@media(max-width:900px){.dash-stats{grid-template-columns:repeat(2,1fr)}}
@media(max-width:520px){.dash-stats{grid-template-columns:1fr}.dash-welcome{align-items:flex-start;flex-direction:column}.dash-panel{padding:14px}}
</style>

<div class="dash-welcome">
    <div>
        <h2>Selamat Datang, {{ Auth::user()->name }}!</h2>
        <p>Kelola pesanan pelanggan dan pantau aktivitas kedai hari ini.</p>
    </div>
    <div class="welcome-tag">{{ now()->translatedFormat('l, d F Y') }}</div>
</div>

<div class="dash-stats">
    <div class="dash-card">
        <small>Total Pesanan Hari Ini</small>
        <strong>{{ $pesananHariIni }}</strong>
        <span>Seluruh pesanan masuk hari ini</span>
    </div>
    <div class="dash-card">
        <small>Pesanan Baru</small>
        <strong>{{ $pesananBaru }}</strong>
        <span>Menunggu diproses</span>
    </div>
    <div class="dash-card">
        <small>Sedang Diproses</small>
        <strong>{{ $pesananProses }}</strong>
        <span>Dalam pelayanan</span>
    </div>
    <div class="dash-card">
        <small>Pesanan Selesai</small>
        <strong>{{ $pesananSelesai }}</strong>
        <span>Berhasil diselesaikan hari ini</span>
    </div>
</div>

<div class="dash-panel">
    <div class="dash-panel-head">
        <div>
            <h3>Pesanan Terbaru</h3>
            <p>Lima pesanan terakhir yang masuk ke sistem.</p>
        </div>
        <a href="{{ route('kasir.pesanan.index') }}" class="dash-link">Lihat Semua Pesanan</a>
    </div>

    <div class="dash-table-wrap">
        <table class="dash-table">
            <thead>
                <tr>
                    <th>Nomor Pesanan</th>
                    <th>Pelanggan</th>
                    <th>Meja</th>
                    <th>Total</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($terbaru as $item)
                <tr>
                    <td>{{ $item->nomor_pesanan }}</td>
                    <td>{{ $item->nama_pelanggan ?? 'Pelanggan' }}</td>
                    <td>Meja {{ $item->nomor_meja }}</td>
                    <td>Rp {{ number_format($item->total, 0, ',', '.') }}</td>
                    <td><span class="dash-status {{ $item->status }}">{{ ucfirst($item->status) }}</span></td>
                </tr>
                @empty
                <tr><td colspan="5" class="dash-empty">Belum ada pesanan masuk.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection