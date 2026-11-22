<?php

use App\Models\Bahan;
use App\Models\Menu;
use App\Models\Resep;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    foreach (['pembayaran', 'detail_pesanan', 'pesanan', 'resep', 'menu', 'bahan'] as $table) {
        Schema::dropIfExists($table);
    }

    Schema::create('bahan', function (Blueprint $table) {
        $table->id();
        $table->string('kode', 20)->unique();
        $table->string('nama');
        $table->string('satuan');
        $table->decimal('stok', 12, 2)->default(0);
        $table->decimal('stok_minimum', 12, 2)->default(0);
        $table->decimal('harga_per_satuan', 12, 2)->default(0);
        $table->date('harga_diperbarui')->nullable();
        $table->timestamps();
    });

    Schema::create('menu', function (Blueprint $table) {
        $table->id();
        $table->string('kode', 20)->unique();
        $table->string('nama');
        $table->text('deskripsi')->nullable();
        $table->decimal('harga', 12, 2);
        $table->string('gambar')->nullable();
        $table->string('status');
        $table->timestamps();
    });

    Schema::create('resep', function (Blueprint $table) {
        $table->id();
        $table->foreignId('menu_id')->constrained('menu')->cascadeOnDelete();
        $table->foreignId('bahan_id')->constrained('bahan')->cascadeOnDelete();
        $table->decimal('jumlah', 12, 2);
        $table->boolean('aktif')->default(true);
        $table->timestamps();
    });

    Schema::create('pesanan', function (Blueprint $table) {
        $table->id();
        $table->string('nomor_pesanan')->unique();
        $table->unsignedBigInteger('user_id')->nullable();
        $table->integer('nomor_meja');
        $table->string('status');
        $table->decimal('subtotal', 12, 2);
        $table->decimal('service', 12, 2);
        $table->decimal('pajak', 12, 2);
        $table->decimal('total', 12, 2);
        $table->timestamps();
    });

    Schema::create('detail_pesanan', function (Blueprint $table) {
        $table->id();
        $table->foreignId('pesanan_id')->constrained('pesanan')->cascadeOnDelete();
        $table->foreignId('menu_id')->constrained('menu')->cascadeOnDelete();
        $table->decimal('jumlah', 12, 2);
        $table->decimal('harga', 12, 2);
        $table->decimal('subtotal', 12, 2);
        $table->timestamps();
    });

    Schema::create('pembayaran', function (Blueprint $table) {
        $table->id();
        $table->foreignId('pesanan_id')->unique()->constrained('pesanan')->cascadeOnDelete();
        $table->string('metode');
        $table->decimal('jumlah_bayar', 12, 2);
        $table->decimal('kembalian', 12, 2)->default(0);
        $table->dateTime('tanggal_bayar')->nullable();
        $table->timestamps();
    });
});

it('reports completed paid sales by payment date and uses active recipe costs', function () {
    $menu = Menu::create([
        'kode' => 'MNU-LAP',
        'nama' => 'Menu Laporan Uji',
        'harga' => 10000,
        'status' => 'habis',
    ]);
    $bahanAktif = Bahan::create([
        'kode' => 'BHN-LAP1',
        'nama' => 'Bahan Laporan Aktif',
        'satuan' => 'g',
        'stok' => 0,
        'stok_minimum' => 3,
        'harga_per_satuan' => 100,
        'harga_diperbarui' => '2026-11-20',
    ]);
    $bahanNonaktif = Bahan::create([
        'kode' => 'BHN-LAP2',
        'nama' => 'Bahan Laporan Nonaktif',
        'satuan' => 'g',
        'stok' => 8,
        'stok_minimum' => 2,
        'harga_per_satuan' => 1000,
    ]);
    Bahan::create([
        'kode' => 'BHN-LAP3',
        'nama' => 'Bahan Tanpa Pembaruan',
        'satuan' => 'g',
        'stok' => 0,
        'stok_minimum' => 1,
    ]);
    Resep::create([
        'menu_id' => $menu->id,
        'bahan_id' => $bahanAktif->id,
        'jumlah' => 20,
    ]);
    Resep::create([
        'menu_id' => $menu->id,
        'bahan_id' => $bahanNonaktif->id,
        'jumlah' => 10,
        'aktif' => false,
    ]);

    $pesananSelesai = DB::table('pesanan')->insertGetId([
        'nomor_pesanan' => 'PSN-LAP-1',
        'nomor_meja' => 1,
        'status' => 'selesai',
        'subtotal' => 20000,
        'service' => 1000,
        'pajak' => 2100,
        'total' => 23100,
        'created_at' => '2026-10-25 10:00:00',
        'updated_at' => '2026-10-25 10:00:00',
    ]);
    DB::table('detail_pesanan')->insert([
        'pesanan_id' => $pesananSelesai,
        'menu_id' => $menu->id,
        'jumlah' => 2,
        'harga' => 10000,
        'subtotal' => 20000,
        'created_at' => '2026-10-25 10:00:00',
        'updated_at' => '2026-10-25 10:00:00',
    ]);
    DB::table('pembayaran')->insert([
        'pesanan_id' => $pesananSelesai,
        'metode' => 'tunai',
        'jumlah_bayar' => 23100,
        'kembalian' => 0,
        'tanggal_bayar' => '2026-11-19 10:00:00',
        'created_at' => '2026-10-25 10:00:00',
        'updated_at' => '2026-11-19 10:00:00',
    ]);

    foreach (['diproses', 'dibatalkan'] as $index => $status) {
        $pesananId = DB::table('pesanan')->insertGetId([
            'nomor_pesanan' => 'PSN-LAP-'.($index + 2),
            'nomor_meja' => 1,
            'status' => $status,
            'subtotal' => 50000,
            'service' => 2500,
            'pajak' => 5250,
            'total' => 57750,
            'created_at' => '2026-11-19 11:00:00',
            'updated_at' => '2026-11-19 11:00:00',
        ]);
        DB::table('detail_pesanan')->insert([
            'pesanan_id' => $pesananId,
            'menu_id' => $menu->id,
            'jumlah' => 5,
            'harga' => 10000,
            'subtotal' => 50000,
            'created_at' => '2026-11-19 11:00:00',
            'updated_at' => '2026-11-19 11:00:00',
        ]);
        DB::table('pembayaran')->insert([
            'pesanan_id' => $pesananId,
            'metode' => 'tunai',
            'jumlah_bayar' => 57750,
            'kembalian' => 0,
            'tanggal_bayar' => '2026-11-19 11:00:00',
            'created_at' => '2026-11-19 11:00:00',
            'updated_at' => '2026-11-19 11:00:00',
        ]);
    }

    $response = $this->actingAs(new User(['role' => 'manajer']))
        ->get(route('laporan.index', [
            'mulai' => '2026-11-19',
            'selesai' => '2026-11-19',
        ]));

    $response->assertOk()
        ->assertSee('Menu Laporan Uji')
        ->assertSee('Rp 20.000')
        ->assertSee('Bahan Laporan Aktif')
        ->assertSee('20 November 2026')
        ->assertSee('Belum diperbarui')
        ->assertSee('Rp 2.000')
        ->assertSee('Rp 8.000')
        ->assertDontSee('Bahan Laporan Nonaktif');
});

it('rejects a report period whose start date is after its end date', function () {
    $this->actingAs(new User(['role' => 'manajer']))
        ->from(route('laporan.index'))
        ->get(route('laporan.index', [
            'mulai' => '2026-11-20',
            'selesai' => '2026-11-19',
        ]))
        ->assertRedirect(route('laporan.index'))
        ->assertSessionHasErrors('periode');
});

it('requests the configured full supplier endpoint with its API key and saves matching prices', function () {
    $endpoint = 'https://ukksmkn1katapang.next-it.co.id/kafe/harga-bahan';
    config([
        'layanan.url' => $endpoint,
        'layanan.api_key' => 'test-api-key',
    ]);

    $bahan = Bahan::create([
        'kode' => 'BHN-LAP-API',
        'nama' => 'Bahan Supplier',
        'satuan' => 'g',
        'harga_per_satuan' => 100,
    ]);

    Http::preventStrayRequests();
    Http::fake([
        $endpoint => Http::response([
            ['kode_bahan' => $bahan->kode, 'harga_per_satuan' => 275],
        ]),
    ]);

    $this->actingAs(new User(['role' => 'manajer']))
        ->from(route('laporan.index'))
        ->post(route('laporan.supplier.sync'))
        ->assertRedirect(route('laporan.index'))
        ->assertSessionHas('success', 'Sinkronisasi selesai: 1 harga diperbarui, 0 data dilewati.');

    Http::assertSent(fn (ClientRequest $request): bool => $request->url() === $endpoint
        && $request->hasHeader('X-API-Key', 'test-api-key'));
    $this->assertDatabaseHas('bahan', [
        'id' => $bahan->id,
        'harga_per_satuan' => '275.00',
    ]);
});

it('keeps the saved price when the supplier endpoint is unavailable', function () {
    $endpoint = 'https://ukksmkn1katapang.next-it.co.id/kafe/harga-bahan';
    config([
        'layanan.url' => $endpoint,
        'layanan.api_key' => 'test-api-key',
    ]);

    $bahan = Bahan::create([
        'kode' => 'BHN-LAP-OFFLINE',
        'nama' => 'Bahan Supplier Offline',
        'satuan' => 'g',
        'harga_per_satuan' => 125,
        'harga_diperbarui' => '2026-11-20',
    ]);

    Http::preventStrayRequests();
    Http::fake([
        $endpoint => function () {
            throw new ConnectionException('Supplier API unavailable.');
        },
    ]);

    $this->actingAs(new User(['role' => 'manajer']))
        ->from(route('laporan.index'))
        ->post(route('laporan.supplier.sync'))
        ->assertRedirect(route('laporan.index'))
        ->assertSessionHasErrors('supplier');

    $this->assertDatabaseHas('bahan', [
        'id' => $bahan->id,
        'harga_per_satuan' => '125.00',
        'harga_diperbarui' => '2026-11-20',
    ]);
});
