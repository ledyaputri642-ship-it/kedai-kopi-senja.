@extends('layouts.kasir')

@section('title', 'Detail Pesanan')
@section('content')
<style>
.detail-wrap{background:#fff;border:1px solid #eee5dc;border-radius:12px;padding:23px;max-width:950px}
.detail-head{display:flex;justify-content:space-between;gap:15px;flex-wrap:wrap;margin-bottom:20px}
.detail-head h2{font-size:19px;color:#493329}
.detail-info{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;margin-bottom:22px}
.info-box{background:#f8f5f1;padding:13px;border-radius:8px}
.info-box small{display:block;color:#928176;margin-bottom:6px}
.info-box strong{font-size:13px}
.detail-table{overflow-x:auto}
.detail-table table{width:100%;border-collapse:collapse;min-width:450px}
.detail-table th,.detail-table td{padding:12px;border-bottom:1px solid #eee8e1;text-align:left;font-size:12px}
.detail-table th{background:#f3ece5}
.total-box{margin:20px 0 20px auto;max-width:300px}
.total-row{display:flex;justify-content:space-between;padding:6px 0;font-size:12px}
.total-row.grand{border-top:1px solid #ddd;padding-top:12px;font-weight:700;font-size:15px}
.action-row{display:flex;gap:9px;flex-wrap:wrap;margin-top:20px}
.action-row button,.action-row a{padding:10px 15px;border:0;border-radius:6px;text-decoration:none;font-size:12px;cursor:pointer}
.btn-primary{background:#604332;color:#fff}
.btn-danger{background:#a84437;color:#fff}
.btn-light{background:#eee8e1;color:#493329}
.alert-success{background:#e8f5e9;color:#28633a;padding:11px;border-radius:7px;margin-bottom:15px}
.alert-error{background:#fff0ed;color:#a13c30;padding:11px;border-radius:7px;margin-bottom:15px}
@media print{.no-print,.sidebar,.topbar{display:none!important}.content{width:100%!important;margin:0!important;padding:0!important}.detail-wrap{border:0}}
/* Tampilan kasir ringkas */
.detail-wrap{
    max-width:720px;
    margin:10px auto;
    padding:20px 24px;
    border-radius:9px;
}
.detail-head{margin-bottom:15px}
.detail-head h2{font-size:17px}
.detail-head p{font-size:12px}
.detail-info{
    grid-template-columns:repeat(2,minmax(0,1fr));
    gap:8px;
    margin-bottom:17px;
}
.info-box{padding:10px 12px;border-radius:6px}
.info-box small{font-size:10px;margin-bottom:4px}
.info-box strong{font-size:12px}
.detail-wrap h3{font-size:14px!important}
.detail-table th,.detail-table td{padding:9px 11px;font-size:11px}
.total-box{margin-top:14px;margin-bottom:14px}
.total-row{font-size:11px;padding:5px 0}
.total-row.grand{font-size:13px}
.action-row{margin-top:15px;gap:7px}
.action-row button,.action-row a{padding:9px 12px;font-size:11px}
@media(max-width:600px){
    .detail-wrap{padding:15px;margin:0}
    .detail-info{grid-template-columns:1fr 1fr}
}
</style>

<div class="detail-wrap">
    @if(session('success'))
        <div class="alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert-error">{{ $errors->first() }}</div>
    @endif

    <div class="detail-head">
        <div>
            <h2>Detail Pesanan</h2>
            <p style="margin-top:6px;color:#928176">{{ $pesanan->nomor_pesanan }}</p>
        </div>
        <span>{{ strtoupper($pesanan->status) }}</span>
    </div>

    <div class="detail-info">
        <div class="info-box"><small>Pelanggan</small><strong>{{ $pesanan->nama_pelanggan ?? 'Pelanggan' }}</strong></div>
        <div class="info-box"><small>Nomor Meja</small><strong>{{ $pesanan->nomor_meja }}</strong></div>
        <div class="info-box"><small>Tanggal Pesanan</small><strong>{{ \Carbon\Carbon::parse($pesanan->created_at)->format('d/m/Y H:i') }}</strong></div>
        <div class="info-box"><small>Metode Pembayaran</small><strong>{{ strtoupper($pesanan->metode ?? '-') }}</strong></div>
    </div>

    <h3 style="margin-bottom:12px">Daftar Menu</h3>
    <div class="detail-table">
        <table>
            <thead><tr><th>Menu</th><th>Harga</th><th>Jumlah</th><th>Subtotal</th></tr></thead>
            <tbody>
                @foreach($detail as $item)
                <tr>
                    <td>{{ $item->nama }}</td>
                    <td>Rp {{ number_format($item->harga, 0, ',', '.') }}</td>
                    <td>{{ number_format($item->jumlah, 0, ',', '.') }}</td>
                    <td>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="total-box">
        <div class="total-row"><span>Subtotal</span><span>Rp {{ number_format($pesanan->subtotal, 0, ',', '.') }}</span></div>
        <div class="total-row"><span>Service (5%)</span><span>Rp {{ number_format($pesanan->service, 0, ',', '.') }}</span></div>
        <div class="total-row"><span>Pajak (10%)</span><span>Rp {{ number_format($pesanan->pajak, 0, ',', '.') }}</span></div>
        <div class="total-row grand"><span>Total</span><span>Rp {{ number_format($pesanan->total, 0, ',', '.') }}</span></div>
    </div>

    <div class="action-row no-print">
        <a class="btn-light" href="{{ route('kasir.pesanan.index') }}">Kembali</a>
        <button class="btn-light" onclick="window.print()">Cetak Struk</button>

        @if($pesanan->status === 'baru')
        <form method="POST" action="{{ route('kasir.pesanan.status', $pesanan->id) }}">
            @csrf
            @method('PATCH')
            <input type="hidden" name="status" value="diproses">
            <button class="btn-primary" type="submit">Proses Pesanan</button>
        </form>
        <form method="POST" action="{{ route('kasir.pesanan.cancel', $pesanan->id) }}" onsubmit="return confirm('Batalkan pesanan dan kembalikan stok?')">
            @csrf
            @method('PATCH')
            <button class="btn-danger" type="submit">Batalkan Pesanan</button>
        </form>
        @elseif($pesanan->status === 'diproses')
        <form method="POST" action="{{ route('kasir.pesanan.status', $pesanan->id) }}">
            @csrf
            @method('PATCH')
            <input type="hidden" name="status" value="selesai">
            <button class="btn-primary" type="submit">Selesaikan Pesanan</button>
        </form>
        @endif
    </div>
</div>
@endsection