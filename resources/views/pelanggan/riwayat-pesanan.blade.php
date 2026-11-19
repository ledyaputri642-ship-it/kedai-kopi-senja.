<!DOCTYPE html>
<html lang='id'>
<head><meta charset='UTF-8'><meta name='viewport' content='width=device-width, initial-scale=1'><title>Pesanan - Kedai Kopi Senja</title></head>
<body style='font-family:Arial;background:#eee5dc;color:#493329;padding:20px'>
<div style="max-width:950px;margin:30px auto;padding:24px;background:white;border-radius:12px">
    <h2 style="color:#70452c">Riwayat Pesanan Saya</h2>
    <p>Daftar pesanan yang pernah kamu buat.</p>

    @if(session('success'))
        <p style="color:green">{{ session('success') }}</p>
    @endif

    @forelse($pesanan as $item)
        <div style="padding:16px;margin:14px 0;border:1px solid #eee;border-radius:8px">
            <strong>{{ $item->nomor_pesanan }}</strong>
            <p>Tanggal: {{ \Carbon\Carbon::parse($item->created_at)->format('d/m/Y H:i') }}</p>
            <p>Status: {{ strtoupper($item->status) }}</p>
            <p>Total: Rp {{ number_format($item->total,0,',','.') }}</p>
            <a href="{{ route('pesanan.riwayat.show', $item->id) }}" style="color:#70452c">Lihat detail / struk</a>
        </div>
    @empty
        <p>Belum ada riwayat pesanan.</p>
    @endforelse

    {{ $pesanan->links() }}

    <a href="{{ route('dashboard.pelanggan') }}">Kembali ke Dashboard</a>
</div>
</body></html>