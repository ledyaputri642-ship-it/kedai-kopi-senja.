<!DOCTYPE html>
<html lang='id'>
<head><meta charset='UTF-8'><meta name='viewport' content='width=device-width, initial-scale=1'><title>Pesanan - Kedai Kopi Senja</title></head>
<body style='font-family:Arial;background:#eee5dc;color:#493329;padding:20px'>
<div style="max-width:750px;margin:30px auto;padding:24px;background:white;border-radius:12px">
    <h2 style="color:#70452c">Struk Pesanan</h2>
    <p>{{ $pesanan->nomor_pesanan }}</p>
    <p>Tanggal: {{ \Carbon\Carbon::parse($pesanan->created_at)->format('d/m/Y H:i') }}</p>
    <p>Meja: {{ $pesanan->nomor_meja }}</p>
    <p>Status: {{ strtoupper($pesanan->status) }}</p>
    <p>Metode pembayaran: {{ strtoupper($pesanan->metode ?? '-') }}</p>

    <table style="width:100%;border-collapse:collapse;margin-top:20px">
        <thead>
            <tr><th style="text-align:left;padding:8px">Menu</th><th>Jumlah</th><th style="text-align:right">Subtotal</th></tr>
        </thead>
        <tbody>
            @foreach($detail as $item)
                <tr>
                    <td style="padding:8px">{{ $item->nama }}</td>
                    <td style="text-align:center">{{ $item->jumlah }}</td>
                    <td style="text-align:right">Rp {{ number_format($item->subtotal,0,',','.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <hr>
    <p>Subtotal: Rp {{ number_format($pesanan->subtotal,0,',','.') }}</p>
    <p>Service (5%): Rp {{ number_format($pesanan->service,0,',','.') }}</p>
    <p>Pajak (10%): Rp {{ number_format($pesanan->pajak,0,',','.') }}</p>
    <h3>Total: Rp {{ number_format($pesanan->total,0,',','.') }}</h3>

    <button onclick="window.print()">Cetak Struk</button>
    <a href="{{ route('pesanan.riwayat') }}">Kembali</a>
</div>
</body></html>