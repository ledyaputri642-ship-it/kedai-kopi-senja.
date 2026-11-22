<?php

use App\Models\Bahan;
use App\Models\Menu;
use App\Models\Resep;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    expect(config('database.default'))->toBe('sqlite');
    expect(config('database.connections.sqlite.database'))->toBe(':memory:');
    expect(config('database.connections.sqlite.url'))->toBeEmpty();
    expect(DB::connection()->getDriverName())->toBe('sqlite');
    expect(DB::connection()->getDatabaseName())->toBe(':memory:');

    Schema::dropIfExists('pembayaran');
    Schema::dropIfExists('penggunaan_bahan_pesanan');
    Schema::dropIfExists('detail_pesanan');
    Schema::dropIfExists('pesanan');
    Schema::dropIfExists('resep');
    Schema::dropIfExists('menu');
    Schema::dropIfExists('bahan');
    Schema::dropIfExists('users');

    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->timestamp('email_verified_at')->nullable();
        $table->string('password');
        $table->string('remember_token')->nullable();
        $table->string('no_hp', 20)->nullable();
        $table->string('role')->default('pelanggan');
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('menu', function (Blueprint $table) {
        $table->id();
        $table->string('kode', 20)->unique();
        $table->string('nama');
        $table->text('deskripsi')->nullable();
        $table->decimal('harga', 12, 2);
        $table->string('gambar')->nullable();
        $table->boolean('is_active')->default(true);
        $table->string('status')->default('tersedia');
        $table->timestamps();
    });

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

    Schema::create('resep', function (Blueprint $table) {
        $table->id();
        $table->foreignId('menu_id')->constrained('menu')->cascadeOnDelete();
        $table->foreignId('bahan_id')->constrained('bahan')->cascadeOnDelete();
        $table->decimal('jumlah', 12, 2);
        $table->boolean('aktif')->default(true);
        $table->timestamps();
        $table->unique(['menu_id', 'bahan_id']);
    });

    Schema::create('pesanan', function (Blueprint $table) {
        $table->id();
        $table->string('nomor_pesanan', 30)->unique();
        $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
        $table->integer('nomor_meja');
        $table->string('status')->default('baru');
        $table->decimal('subtotal', 12, 2)->default(0);
        $table->decimal('service', 12, 2)->default(0);
        $table->decimal('pajak', 12, 2)->default(0);
        $table->decimal('total', 12, 2)->default(0);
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

    Schema::create('penggunaan_bahan_pesanan', function (Blueprint $table) {
        $table->id();
        $table->foreignId('pesanan_id')->constrained('pesanan')->cascadeOnDelete();
        $table->foreignId('bahan_id')->constrained('bahan')->restrictOnDelete();
        $table->decimal('jumlah', 12, 2);
        $table->timestamps();
        $table->unique(['pesanan_id', 'bahan_id']);
    });
});

function buatMenuTransaksi(string $kode, string $nama, int $harga, Bahan $bahan, float $takaran): Menu
{
    $menu = Menu::create([
        'kode' => $kode,
        'nama' => $nama,
        'harga' => $harga,
        'status' => 'tersedia',
    ]);

    Resep::create([
        'menu_id' => $menu->id,
        'bahan_id' => $bahan->id,
        'jumlah' => $takaran,
    ]);

    return $menu;
}

function buatPenggunaTransaksi(string $role, string $email): User
{
    return User::create([
        'name' => ucfirst($role).' Uji',
        'email' => $email,
        'password' => 'password',
        'role' => $role,
    ]);
}

it('rejects a combined order that exceeds shared ingredient stock without decrementing it', function () {
    $pelanggan = buatPenggunaTransaksi('pelanggan', 'pelanggan-gabungan@example.test');
    $bahan = Bahan::create([
        'kode' => 'BHN-GAB',
        'nama' => 'Bahan Gabungan',
        'satuan' => 'g',
        'stok' => 50,
    ]);
    $menuA = buatMenuTransaksi('MNU-GAB-A', 'Menu Gabungan A', 10000, $bahan, 20);
    $menuB = buatMenuTransaksi('MNU-GAB-B', 'Menu Gabungan B', 12000, $bahan, 20);

    $response = $this->actingAs($pelanggan)
        ->from(route('pesanan.create'))
        ->post(route('pesanan.store'), [
            'nomor_meja' => 1,
            'metode' => 'tunai',
            'jumlah' => [$menuA->id => 2, $menuB->id => 1],
        ]);

    $response->assertInvalid('stok');
    $this->assertDatabaseCount('pesanan', 0);
    $this->assertDatabaseCount('detail_pesanan', 0);
    expect((float) $bahan->fresh()->stok)->toBe(50.0);
    $this->assertDatabaseHas('menu', ['id' => $menuA->id, 'status' => 'tersedia']);
    $this->assertDatabaseHas('menu', ['id' => $menuB->id, 'status' => 'tersedia']);
});

it('saves historical prices and correct charges while decrementing shared stock once', function () {
    $pelanggan = buatPenggunaTransaksi('pelanggan', 'pelanggan-struk@example.test');
    $bahan = Bahan::create([
        'kode' => 'BHN-STR',
        'nama' => 'Bahan Struk',
        'satuan' => 'g',
        'stok' => 50,
    ]);
    $menuA = buatMenuTransaksi('MNU-STR-A', 'Menu Struk A', 10000, $bahan, 20);
    $menuB = buatMenuTransaksi('MNU-STR-B', 'Menu Struk B', 20000, $bahan, 10);
    $menuC = buatMenuTransaksi('MNU-STR-C', 'Menu Stok Habis', 15000, $bahan, 15);

    $response = $this->actingAs($pelanggan)
        ->post(route('pesanan.store'), [
            'nomor_meja' => 3,
            'metode' => 'qris',
            'jumlah' => [$menuA->id => 2, $menuB->id => 1],
        ]);

    $response->assertRedirect(route('pesanan.create'));
    $pesanan = DB::table('pesanan')->first();
    $this->assertDatabaseHas('penggunaan_bahan_pesanan', [
        'pesanan_id' => $pesanan->id,
        'bahan_id' => $bahan->id,
        'jumlah' => 50,
    ]);

    $this->assertDatabaseHas('pesanan', [
        'id' => $pesanan->id,
        'status' => 'baru',
        'subtotal' => 40000,
        'service' => 2000,
        'pajak' => 4200,
        'total' => 46200,
    ]);
    $this->assertDatabaseHas('detail_pesanan', [
        'pesanan_id' => $pesanan->id,
        'menu_id' => $menuA->id,
        'jumlah' => 2,
        'harga' => 10000,
        'subtotal' => 20000,
    ]);
    $this->assertDatabaseHas('pembayaran', [
        'pesanan_id' => $pesanan->id,
        'metode' => 'qris',
        'jumlah_bayar' => 46200,
        'kembalian' => 0,
        'tanggal_bayar' => null,
    ]);
    expect((float) $bahan->fresh()->stok)->toBe(0.0);
    $this->assertDatabaseHas('menu', ['id' => $menuA->id, 'status' => 'habis']);
    $this->assertDatabaseHas('menu', ['id' => $menuB->id, 'status' => 'habis']);
    $this->assertDatabaseHas('menu', ['id' => $menuC->id, 'status' => 'habis']);

    $menuA->update(['harga' => 12000]);
    $kasir = buatPenggunaTransaksi('kasir', 'kasir-struk@example.test');

    $this->actingAs($kasir)
        ->get(route('kasir.pesanan.show', $pesanan->id))
        ->assertOk()
        ->assertSee('Rp 10.000')
        ->assertDontSee('Rp 12.000');
});

it('marks a menu sold out when its stock cannot cover one serving', function () {
    $pelanggan = buatPenggunaTransaksi('pelanggan', 'pelanggan-habis@example.test');
    $bahan = Bahan::create([
        'kode' => 'BHN-HAB',
        'nama' => 'Bahan Tidak Cukup',
        'satuan' => 'g',
        'stok' => 9,
    ]);
    $menu = buatMenuTransaksi('MNU-HAB', 'Menu Satu Porsi', 10000, $bahan, 10);

    $this->actingAs($pelanggan)
        ->get(route('pesanan.create'))
        ->assertOk()
        ->assertDontSee('Menu Satu Porsi');

    $this->assertDatabaseHas('menu', [
        'id' => $menu->id,
        'status' => 'habis',
    ]);
});

it('allows only a cashier to cancel a new order and restores stock only once', function () {
    $kasir = buatPenggunaTransaksi('kasir', 'kasir-batal@example.test');
    $pelanggan = buatPenggunaTransaksi('pelanggan', 'pelanggan-batal@example.test');
    $bahan = Bahan::create([
        'kode' => 'BHN-BTL',
        'nama' => 'Bahan Batal',
        'satuan' => 'g',
        'stok' => 40,
    ]);
    $menu = buatMenuTransaksi('MNU-BTL', 'Menu Batal', 10000, $bahan, 20);

    $this->actingAs($kasir)
        ->post(route('kasir.pesanan.store'), [
            'nomor_meja' => 2,
            'metode' => 'tunai',
            'jumlah' => [$menu->id => 2],
        ])
        ->assertRedirect();

    $pesanan = DB::table('pesanan')->first();
    expect((float) $bahan->fresh()->stok)->toBe(0.0);
    $this->assertDatabaseHas('menu', ['id' => $menu->id, 'status' => 'habis']);
    $this->assertDatabaseHas('penggunaan_bahan_pesanan', [
        'pesanan_id' => $pesanan->id,
        'bahan_id' => $bahan->id,
        'jumlah' => 40,
    ]);

    $this->actingAs($pelanggan)
        ->patch(route('kasir.pesanan.cancel', $pesanan->id))
        ->assertForbidden();

    expect((float) $bahan->fresh()->stok)->toBe(0.0);
    $this->assertDatabaseHas('pesanan', ['id' => $pesanan->id, 'status' => 'baru']);

    $this->actingAs($kasir)
        ->patch(route('kasir.pesanan.cancel', $pesanan->id))
        ->assertRedirect(route('kasir.pesanan.index'));

    expect((float) $bahan->fresh()->stok)->toBe(40.0);
    $this->assertDatabaseHas('pesanan', ['id' => $pesanan->id, 'status' => 'dibatalkan']);
    $this->assertDatabaseHas('menu', ['id' => $menu->id, 'status' => 'tersedia']);

    $this->actingAs($kasir)
        ->from(route('kasir.pesanan.show', $pesanan->id))
        ->patch(route('kasir.pesanan.cancel', $pesanan->id))
        ->assertInvalid('pesanan');

    expect((float) $bahan->fresh()->stok)->toBe(40.0);
});

it('restores the recorded ingredient amount when the recipe changes after order creation', function () {
    $kasir = buatPenggunaTransaksi('kasir', 'kasir-resep-diubah@example.test');
    $bahanAwal = Bahan::create([
        'kode' => 'BHN-RUBAH-A',
        'nama' => 'Bahan Resep Awal',
        'satuan' => 'g',
        'stok' => 100,
    ]);
    $bahanBaru = Bahan::create([
        'kode' => 'BHN-RUBAH-B',
        'nama' => 'Bahan Resep Baru',
        'satuan' => 'g',
        'stok' => 50,
    ]);
    $menu = buatMenuTransaksi('MNU-RUBAH', 'Menu Resep Berubah', 10000, $bahanAwal, 20);

    $this->actingAs($kasir)
        ->post(route('kasir.pesanan.store'), [
            'nomor_meja' => 2,
            'metode' => 'tunai',
            'jumlah' => [$menu->id => 2],
        ])
        ->assertRedirect();

    $pesanan = DB::table('pesanan')->first();
    expect((float) $bahanAwal->fresh()->stok)->toBe(60.0);

    Resep::where('menu_id', $menu->id)->update([
        'bahan_id' => $bahanBaru->id,
        'jumlah' => 30,
    ]);

    $this->actingAs($kasir)
        ->patch(route('kasir.pesanan.cancel', $pesanan->id))
        ->assertRedirect(route('kasir.pesanan.index'));

    expect((float) $bahanAwal->fresh()->stok)->toBe(100.0);
    expect((float) $bahanBaru->fresh()->stok)->toBe(50.0);
});

it('restores the recorded ingredient amount when the recipe is deactivated after order creation', function () {
    $kasir = buatPenggunaTransaksi('kasir', 'kasir-resep-nonaktif-batal@example.test');
    $bahan = Bahan::create([
        'kode' => 'BHN-NONAKTIF-BATAL',
        'nama' => 'Bahan Resep Dinonaktifkan',
        'satuan' => 'g',
        'stok' => 100,
    ]);
    $menu = buatMenuTransaksi('MNU-NONAKTIF-BATAL', 'Menu Resep Dinonaktifkan', 10000, $bahan, 20);

    $this->actingAs($kasir)
        ->post(route('kasir.pesanan.store'), [
            'nomor_meja' => 2,
            'metode' => 'tunai',
            'jumlah' => [$menu->id => 2],
        ])
        ->assertRedirect();

    $pesanan = DB::table('pesanan')->first();
    expect((float) $bahan->fresh()->stok)->toBe(60.0);

    Resep::where('menu_id', $menu->id)->update(['aktif' => false]);

    $this->actingAs($kasir)
        ->patch(route('kasir.pesanan.cancel', $pesanan->id))
        ->assertRedirect(route('kasir.pesanan.index'));

    expect((float) $bahan->fresh()->stok)->toBe(100.0);
});

it('does not infer stock usage from the current recipe when a legacy order has no snapshot', function () {
    $kasir = buatPenggunaTransaksi('kasir', 'kasir-snapshot-hilang@example.test');
    $bahan = Bahan::create([
        'kode' => 'BHN-SNAPSHOT-HILANG',
        'nama' => 'Bahan Snapshot Hilang',
        'satuan' => 'g',
        'stok' => 100,
    ]);
    $menu = buatMenuTransaksi('MNU-SNAPSHOT-HILANG', 'Menu Snapshot Hilang', 10000, $bahan, 20);

    $this->actingAs($kasir)
        ->post(route('kasir.pesanan.store'), [
            'nomor_meja' => 2,
            'metode' => 'tunai',
            'jumlah' => [$menu->id => 2],
        ])
        ->assertRedirect();

    $pesanan = DB::table('pesanan')->first();
    DB::table('penggunaan_bahan_pesanan')
        ->where('pesanan_id', $pesanan->id)
        ->delete();

    $this->actingAs($kasir)
        ->from(route('kasir.pesanan.show', $pesanan->id))
        ->patch(route('kasir.pesanan.cancel', $pesanan->id))
        ->assertInvalid('pesanan');

    expect((float) $bahan->fresh()->stok)->toBe(60.0);
    $this->assertDatabaseHas('pesanan', ['id' => $pesanan->id, 'status' => 'baru']);
});

it('enforces only the new to processing to completed order transitions', function () {
    $kasir = buatPenggunaTransaksi('kasir', 'kasir-status@example.test');
    $bahan = Bahan::create([
        'kode' => 'BHN-STS',
        'nama' => 'Bahan Status',
        'satuan' => 'g',
        'stok' => 50,
    ]);
    $menu = buatMenuTransaksi('MNU-STS', 'Menu Status', 10000, $bahan, 1);

    $this->actingAs($kasir)
        ->post(route('kasir.pesanan.store'), [
            'nomor_meja' => 4,
            'metode' => 'tunai',
            'jumlah' => [$menu->id => 1],
        ])
        ->assertRedirect();

    $pesanan = DB::table('pesanan')->first();

    $this->actingAs($kasir)
        ->patch(route('kasir.pesanan.status', $pesanan->id), ['status' => 'selesai'])
        ->assertInvalid('status');

    $this->assertDatabaseHas('pesanan', ['id' => $pesanan->id, 'status' => 'baru']);

    $this->actingAs($kasir)
        ->patch(route('kasir.pesanan.status', $pesanan->id), ['status' => 'diproses'])
        ->assertRedirect(route('kasir.pesanan.show', $pesanan->id));

    $this->actingAs($kasir)
        ->patch(route('kasir.pesanan.status', $pesanan->id), ['status' => 'diproses'])
        ->assertInvalid('status');

    $this->actingAs($kasir)
        ->patch(route('kasir.pesanan.status', $pesanan->id), ['status' => 'selesai'])
        ->assertRedirect(route('kasir.pesanan.show', $pesanan->id));

    $this->assertDatabaseHas('pesanan', ['id' => $pesanan->id, 'status' => 'selesai']);
    expect(DB::table('pembayaran')->where('pesanan_id', $pesanan->id)->value('tanggal_bayar'))
        ->not->toBeNull();

    $this->actingAs($kasir)
        ->from(route('kasir.pesanan.show', $pesanan->id))
        ->patch(route('kasir.pesanan.cancel', $pesanan->id))
        ->assertInvalid('pesanan');

    expect((float) $bahan->fresh()->stok)->toBe(49.0);
});

it('keeps a customer from creating a second new order', function () {
    $pelanggan = buatPenggunaTransaksi('pelanggan', 'pelanggan-pending@example.test');
    $bahan = Bahan::create([
        'kode' => 'BHN-PND',
        'nama' => 'Bahan Pesanan Aktif',
        'satuan' => 'g',
        'stok' => 50,
    ]);
    $menu = buatMenuTransaksi('MNU-PND', 'Menu Pesanan Aktif', 10000, $bahan, 1);
    $payload = [
        'nomor_meja' => 5,
        'metode' => 'tunai',
        'jumlah' => [$menu->id => 1],
    ];

    $this->actingAs($pelanggan)
        ->post(route('pesanan.store'), $payload)
        ->assertRedirect(route('pesanan.create'));

    $this->actingAs($pelanggan)
        ->from(route('pesanan.create'))
        ->post(route('pesanan.store'), $payload)
        ->assertInvalid('pesanan');

    $this->assertDatabaseCount('pesanan', 1);
    expect((float) $bahan->fresh()->stok)->toBe(49.0);
});

it('ignores inactive recipe compositions when validating and deducting order stock', function () {
    $pelanggan = buatPenggunaTransaksi('pelanggan', 'pelanggan-resep-nonaktif@example.test');
    $bahanAktif = Bahan::create([
        'kode' => 'BHN-RA1',
        'nama' => 'Bahan Resep Aktif',
        'satuan' => 'g',
        'stok' => 20,
    ]);
    $bahanNonaktif = Bahan::create([
        'kode' => 'BHN-RA2',
        'nama' => 'Bahan Resep Nonaktif',
        'satuan' => 'g',
        'stok' => 0,
    ]);
    $menu = buatMenuTransaksi('MNU-RA1', 'Menu Resep Aktif', 10000, $bahanAktif, 10);
    $resepNonaktif = Resep::create([
        'menu_id' => $menu->id,
        'bahan_id' => $bahanNonaktif->id,
        'jumlah' => 5,
        'aktif' => false,
    ]);

    $this->actingAs($pelanggan)
        ->post(route('pesanan.store'), [
            'nomor_meja' => 6,
            'metode' => 'tunai',
            'jumlah' => [$menu->id => 1],
        ])
        ->assertRedirect(route('pesanan.create'));

    expect((float) $bahanAktif->fresh()->stok)->toBe(10.0);
    expect((float) $bahanNonaktif->fresh()->stok)->toBe(0.0);
    $this->assertModelExists($resepNonaktif);
});
