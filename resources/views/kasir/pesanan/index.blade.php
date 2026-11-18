@extends('layouts.kasir')

@section('title', 'Daftar Pesanan')
@section('content')
<style>
.pesanan-wrap{background:#fff;padding:22px;border-radius:12px;border:1px solid #eee5dc}
.pesanan-wrap h2{font-size:19px;margin-bottom:18px;color:#493329}
.pesanan-table{overflow-x:auto}
.pesanan-table table{width:100%;border-collapse:collapse;min-width:650px}
.pesanan-table th,.pesanan-table td{padding:13px 12px;text-align:left;border-bottom:1px solid #eee8e1;font-size:12px}
.pesanan-table th{background:#f3ece5;color:#594438}
.status{display:inline-block;padding:5px 10px;border-radius:20px;background:#f2e9df;color:#68452f;font-size:11px}
.status.selesai{background:#e4f2e7;color:#28633a}
.status.dibatalkan{background:#fbe7e4;color:#9b3e32}
.detail-btn{display:inline-block;background:#604332;color:white;text-decoration:none;padding:7px 12px;border-radius:6px}
.empty{text-align:center;color:#928176;padding:25px}
</style>

<div class="pesanan-wrap">
    <h2>Daftar Pesanan Masuk</h2>
    <div class="pesanan-table">
        <table>
            <thead>
                <tr>
                    <th>No. Pesanan</th>
                    <th>Pelanggan</th>
                    <th>Meja</th>
                    <th>Tanggal</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($pesanan as $item)
                <tr>
                    <td>{{ $item->nomor_pesanan }}</td>
                    <td>{{ $item->nama_pelanggan ?? 'Pelanggan' }}</td>
                    <td>{{ $item->nomor_meja }}</td>
                    <td>{{ \Carbon\Carbon::parse($item->created_at)->format('d/m/Y H:i') }}</td>
                    <td>Rp {{ number_format($item->total, 0, ',', '.') }}</td>
                    <td><span class="status {{ $item->status }}">{{ ucfirst($item->status) }}</span></td>
                    <td><a class="detail-btn" href="{{ route('kasir.pesanan.show', $item->id) }}">Detail</a></td>
                </tr>
                @empty
                <tr><td colspan="7" class="empty">Belum ada pesanan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:18px">{{ $pesanan->links() }}</div>
</div>
@endsection