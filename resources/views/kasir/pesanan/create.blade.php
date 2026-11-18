@extends('layouts.kasir')

@section('title', 'Buat Pesanan')

@section('content')
<style>
.order-page{max-width:1050px;margin:auto}
.order-heading{margin-bottom:20px}
.order-heading h2{font-size:22px;color:#493329;margin:0 0 6px}
.order-heading p{font-size:12px;color:#948477;margin:0}
.order-layout{display:grid;grid-template-columns:minmax(0,1fr) 280px;gap:18px;align-items:start}
.order-panel{background:#fff;border:1px solid #eee5dc;border-radius:12px;padding:20px}
.order-panel h3{font-size:15px;color:#493329;margin:0 0 16px}
.menu-list{display:grid;gap:10px}
.menu-item{display:flex;align-items:center;justify-content:space-between;gap:15px;border:1px solid #eee8e2;border-radius:9px;padding:13px}
.menu-name{font-size:13px;font-weight:700;color:#493329}
.menu-price{font-size:11px;color:#987b66;margin-top:5px}
.qty-control{display:flex;align-items:center;gap:8px}
.qty-control input{width:65px;padding:9px;border:1px solid #e5d9ce;border-radius:7px;text-align:center}
.form-label{display:block;font-size:11px;font-weight:700;color:#72513e;margin:15px 0 7px}
.form-control{width:100%;padding:11px;border:1px solid #e5d9ce;border-radius:7px;background:#fff;font-size:12px}
.submit-order{width:100%;border:0;background:#604332;color:white;border-radius:8px;padding:12px;font-weight:700;cursor:pointer;margin-top:18px}
.submit-order:hover{background:#79563e}
.back-order{display:inline-block;text-decoration:none;color:#76543e;font-size:12px;margin-bottom:15px}
.order-error{background:#fff0ed;color:#a63e32;padding:12px;border-radius:8px;font-size:12px;margin-bottom:15px}
.order-hint{font-size:10px;color:#a09287;margin-top:12px;line-height:1.6}
@media(max-width:760px){.order-layout{grid-template-columns:1fr}}
</style>

<div class="order-page">
    <a href="{{ route('kasir.pesanan.index') }}" class="back-order">← Kembali ke Daftar Pesanan</a>

    <div class="order-heading">
        <h2>Buat Pesanan Baru</h2>
        <p>Masukkan menu dan jumlah pesanan pelanggan.</p>
    </div>

    @if($errors->any())
        <div class="order-error">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    <form action="{{ route('kasir.pesanan.store') }}" method="POST">
        @csrf

        <div class="order-layout">
            <section class="order-panel">
                <h3>Pilih Menu</h3>

                <div class="menu-list">
                    @forelse($menu as $item)
                        <div class="menu-item">
                            <div>
                                <div class="menu-name">{{ $item->nama }}</div>
                                <div class="menu-price">Rp {{ number_format($item->harga, 0, ',', '.') }}</div>
                            </div>
                            <div class="qty-control">
                                <label class="form-label" style="margin:0">Jumlah</label>
                                <input type="number" name="jumlah[{{ $item->id }}]" min="0" step="1" value="{{ old('jumlah.'.$item->id, 0) }}">
                            </div>
                        </div>
                    @empty
                        <p class="order-hint">Belum ada menu tersedia yang memiliki resep.</p>
                    @endforelse
                </div>
            </section>

            <aside class="order-panel">
                <h3>Informasi Pesanan</h3>

                <label class="form-label" for="nomor_meja">Nomor Meja</label>
                <select class="form-control" name="nomor_meja" id="nomor_meja" required>
                    <option value="">Pilih meja</option>
                    @for($i = 1; $i <= 10; $i++)
                        <option value="{{ $i }}" @selected(old('nomor_meja') == $i)>Meja {{ $i }}</option>
                    @endfor
                </select>

                <label class="form-label" for="metode">Metode Pembayaran</label>
                <select class="form-control" name="metode" id="metode" required>
                    <option value="">Pilih pembayaran</option>
                    <option value="tunai" @selected(old('metode') === 'tunai')>Tunai</option>
                    <option value="qris" @selected(old('metode') === 'qris')>QRIS</option>
                </select>

                <p class="order-hint">Stok akan divalidasi dan dipotong otomatis setelah pesanan berhasil disimpan. Biaya service 5% dan pajak 10% dihitung oleh sistem.</p>

                <button type="submit" class="submit-order" @disabled($menu->isEmpty())>
                    Simpan Pesanan
                </button>
            </aside>
        </div>
    </form>
</div>
@endsection