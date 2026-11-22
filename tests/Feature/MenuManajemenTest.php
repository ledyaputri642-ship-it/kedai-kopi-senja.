<?php

use App\Models\Bahan;
use App\Models\KategoriMenu;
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

    Schema::dropIfExists('pesanan');
    Schema::dropIfExists('resep');
    Schema::dropIfExists('bahan');
    Schema::dropIfExists('menu');
    Schema::dropIfExists('kategori_menu');

    Schema::create('kategori_menu', function (Blueprint $table) {
        $table->id();
        $table->string('kode_kategori', 20)->unique();
        $table->string('nama_kategori')->unique();
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    KategoriMenu::create([
        'kode_kategori' => 'DRINK',
        'nama_kategori' => 'Minuman',
    ]);
    KategoriMenu::create([
        'kode_kategori' => 'FOOD',
        'nama_kategori' => 'Makanan',
    ]);

    Schema::create('menu', function (Blueprint $table) {
        $table->id();
        $table->string('kode', 20)->unique();
        $table->string('nama');
        $table->text('deskripsi')->nullable();
        $table->decimal('harga', 12, 2);
        $table->string('gambar')->nullable();
        $table->boolean('is_active')->default(true);
        $table->string('status')->default('tersedia');
        $table->foreignId('kategori_menu_id')
            ->nullable()
            ->constrained('kategori_menu')
            ->restrictOnDelete();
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
        $table->unsignedBigInteger('user_id')->nullable();
        $table->string('status');
    });
});

it('lists menus and their official categories to managers', function () {
    $kategoriMenu = KategoriMenu::where('kode_kategori', 'DRINK')->firstOrFail();
    Menu::create([
        'kode' => 'MNU-T01',
        'nama' => 'Menu Uji',
        'kategori_menu_id' => $kategoriMenu->id,
        'harga' => 18000,
        'status' => 'tersedia',
    ]);

    $response = $this->actingAs(new User(['role' => 'manajer']))
        ->get(route('data-menu.index'));

    $response->assertOk()
        ->assertSee('MNU-T01')
        ->assertSee('Menu Uji')
        ->assertSee('DRINK')
        ->assertSee('Minuman')
        ->assertSee('Aktif')
        ->assertDontSee('Hapus');
});

it('creates a menu with a category from the official master', function () {
    $kategoriMenu = KategoriMenu::where('kode_kategori', 'FOOD')->firstOrFail();

    $formResponse = $this->actingAs(new User(['role' => 'manajer']))
        ->get(route('data-menu.create'));

    $formResponse->assertOk()
        ->assertSee('DRINK')
        ->assertSee('FOOD');

    $response = $this->actingAs(new User(['role' => 'manajer']))
        ->post(route('data-menu.store'), [
            'kode' => 'MNU-T02',
            'nama' => 'Menu Buatan Uji',
            'kategori_menu_id' => $kategoriMenu->id,
            'harga' => 25000,
            'is_active' => true,
        ]);

    $response->assertRedirect(route('data-menu.index'));
    $this->assertDatabaseHas('menu', [
        'kode' => 'MNU-T02',
        'nama' => 'Menu Buatan Uji',
        'kategori_menu_id' => $kategoriMenu->id,
        'harga' => 25000,
        'is_active' => true,
        'status' => 'tersedia',
    ]);
});

it('updates menu details and deactivates the menu without deleting it', function () {
    $kategoriDrink = KategoriMenu::where('kode_kategori', 'DRINK')->firstOrFail();
    $kategoriFood = KategoriMenu::where('kode_kategori', 'FOOD')->firstOrFail();
    $menu = Menu::create([
        'kode' => 'MNU-T03',
        'nama' => 'Menu Lama Uji',
        'kategori_menu_id' => $kategoriDrink->id,
        'harga' => 18000,
        'status' => 'tersedia',
    ]);

    $formResponse = $this->actingAs(new User(['role' => 'manajer']))
        ->get(route('data-menu.edit', $menu));

    $formResponse->assertOk()
        ->assertSee('Menu Lama Uji')
        ->assertSee('Nonaktif manual');

    $response = $this->actingAs(new User(['role' => 'manajer']))
        ->put(route('data-menu.update', $menu), [
            'kode' => 'MNU-T03',
            'nama' => 'Menu Diperbarui Uji',
            'kategori_menu_id' => $kategoriFood->id,
            'harga' => 27000,
            'is_active' => false,
        ]);

    $response->assertRedirect(route('data-menu.index'));
    $this->assertDatabaseHas('menu', [
        'id' => $menu->id,
        'nama' => 'Menu Diperbarui Uji',
        'kategori_menu_id' => $kategoriFood->id,
        'harga' => 27000,
        'is_active' => false,
        'status' => 'tersedia',
    ]);
    $this->assertModelExists($menu);
});

it('does not expose a menu deletion endpoint', function () {
    $kategoriMenu = KategoriMenu::where('kode_kategori', 'DRINK')->firstOrFail();
    $menu = Menu::create([
        'kode' => 'MNU-T04',
        'nama' => 'Menu Tidak Dihapus Uji',
        'kategori_menu_id' => $kategoriMenu->id,
        'harga' => 18000,
        'status' => 'tersedia',
    ]);

    $response = $this->actingAs(new User(['role' => 'manajer']))
        ->delete('/data-menu/'.$menu->id);

    $response->assertStatus(405);
    $this->assertModelExists($menu);
});

it('requires menu code, name, category, price, and manual activation state', function () {
    $response = $this->actingAs(new User(['role' => 'manajer']))
        ->from(route('data-menu.create'))
        ->post(route('data-menu.store'), []);

    $response->assertInvalid([
        'kode',
        'nama',
        'kategori_menu_id',
        'harga',
        'is_active',
    ]);
    $this->assertDatabaseCount('menu', 0);
});

it('rejects duplicate menu codes', function () {
    $kategoriMenu = KategoriMenu::where('kode_kategori', 'DRINK')->firstOrFail();
    Menu::create([
        'kode' => 'MNU-T05',
        'nama' => 'Menu Pertama Uji',
        'kategori_menu_id' => $kategoriMenu->id,
        'harga' => 18000,
        'status' => 'tersedia',
    ]);

    $response = $this->actingAs(new User(['role' => 'manajer']))
        ->from(route('data-menu.create'))
        ->post(route('data-menu.store'), [
            'kode' => 'MNU-T05',
            'nama' => 'Menu Duplikat Uji',
            'kategori_menu_id' => $kategoriMenu->id,
            'harga' => 20000,
            'is_active' => true,
        ]);

    $response->assertInvalid(['kode']);
    $this->assertDatabaseCount('menu', 1);
});

it('rejects categories outside the DRINK and FOOD master', function () {
    $kategoriLain = KategoriMenu::create([
        'kode_kategori' => 'OTHER',
        'nama_kategori' => 'Kategori Uji Tidak Resmi',
    ]);

    $response = $this->actingAs(new User(['role' => 'manajer']))
        ->from(route('data-menu.create'))
        ->post(route('data-menu.store'), [
            'kode' => 'MNU-T06',
            'nama' => 'Menu Kategori Invalid Uji',
            'kategori_menu_id' => $kategoriLain->id,
            'harga' => 20000,
            'is_active' => true,
        ]);

    $response->assertInvalid(['kategori_menu_id']);
    $this->assertDatabaseCount('menu', 0);
});

it('does not offer or accept an inactive category for a new menu', function () {
    $kategoriMenu = KategoriMenu::where('kode_kategori', 'DRINK')->firstOrFail();
    $kategoriMenu->update(['is_active' => false]);

    $this->actingAs(new User(['role' => 'manajer']))
        ->get(route('data-menu.create'))
        ->assertOk()
        ->assertDontSee('DRINK');

    $this->actingAs(new User(['role' => 'manajer']))
        ->from(route('data-menu.create'))
        ->post(route('data-menu.store'), [
            'kode' => 'MNU-T10',
            'nama' => 'Menu Kategori Nonaktif Uji',
            'kategori_menu_id' => $kategoriMenu->id,
            'harga' => 18000,
            'is_active' => true,
        ])
        ->assertInvalid('kategori_menu_id');

    $this->assertDatabaseCount('menu', 0);
});

it('rejects nonpositive selling prices', function (float $harga) {
    $kategoriMenu = KategoriMenu::where('kode_kategori', 'DRINK')->firstOrFail();

    $response = $this->actingAs(new User(['role' => 'manajer']))
        ->from(route('data-menu.create'))
        ->post(route('data-menu.store'), [
            'kode' => 'MNU-T07',
            'nama' => 'Menu Harga Invalid Uji',
            'kategori_menu_id' => $kategoriMenu->id,
            'harga' => $harga,
            'is_active' => true,
        ]);

    $response->assertInvalid(['harga']);
    $this->assertDatabaseCount('menu', 0);
})->with([
    'zero' => 0,
    'negative' => -1,
]);

it('rejects an invalid manual activation state', function () {
    $kategoriMenu = KategoriMenu::where('kode_kategori', 'DRINK')->firstOrFail();

    $response = $this->actingAs(new User(['role' => 'manajer']))
        ->from(route('data-menu.create'))
        ->post(route('data-menu.store'), [
            'kode' => 'MNU-T08',
            'nama' => 'Menu Status Invalid Uji',
            'kategori_menu_id' => $kategoriMenu->id,
            'harga' => 20000,
            'is_active' => 'pending',
        ]);

    $response->assertInvalid(['is_active']);
    $this->assertDatabaseCount('menu', 0);
});

it('forbids non-managers from listing or changing menus', function (string $role) {
    $kategoriMenu = KategoriMenu::where('kode_kategori', 'DRINK')->firstOrFail();
    $user = new User(['role' => $role]);

    $listResponse = $this->actingAs($user)->get(route('data-menu.index'));
    $listResponse->assertForbidden();

    $storeResponse = $this->actingAs($user)->post(route('data-menu.store'), [
        'kode' => 'MNU-T09',
        'nama' => 'Menu Akses Ditolak Uji',
        'kategori_menu_id' => $kategoriMenu->id,
        'harga' => 20000,
        'is_active' => true,
    ]);

    $storeResponse->assertForbidden();
    $this->assertDatabaseCount('menu', 0);
})->with([
    'kasir' => 'kasir',
    'pelanggan' => 'pelanggan',
]);

it('offers only active menus with recipes on the order form', function () {
    $kategoriMenu = KategoriMenu::where('kode_kategori', 'DRINK')->firstOrFail();
    $menuBisaDipesan = Menu::create([
        'kode' => 'MNU-T10',
        'nama' => 'Menu Aktif Ber-resep Uji',
        'kategori_menu_id' => $kategoriMenu->id,
        'harga' => 18000,
        'status' => 'tersedia',
    ]);
    $menuTanpaResep = Menu::create([
        'kode' => 'MNU-T11',
        'nama' => 'Menu Aktif Tanpa Resep Uji',
        'kategori_menu_id' => $kategoriMenu->id,
        'harga' => 18000,
        'status' => 'tersedia',
    ]);
    $menuNonaktif = Menu::create([
        'kode' => 'MNU-T12',
        'nama' => 'Menu Nonaktif Uji',
        'kategori_menu_id' => $kategoriMenu->id,
        'harga' => 18000,
        'is_active' => false,
        'status' => 'tersedia',
    ]);
    $bahan = Bahan::create([
        'kode' => 'BHN-T01',
        'nama' => 'Bahan Menu Uji',
        'satuan' => 'g',
        'stok' => 100,
        'harga_per_satuan' => 100,
    ]);
    Resep::create([
        'menu_id' => $menuBisaDipesan->id,
        'bahan_id' => $bahan->id,
        'jumlah' => 10,
    ]);
    Resep::create([
        'menu_id' => $menuNonaktif->id,
        'bahan_id' => $bahan->id,
        'jumlah' => 10,
    ]);

    $response = $this->actingAs(new User(['role' => 'pelanggan']))
        ->get(route('pesanan.create'));

    $response->assertOk()
        ->assertSee('Menu Aktif Ber-resep Uji')
        ->assertDontSee('Menu Aktif Tanpa Resep Uji')
        ->assertDontSee('Menu Nonaktif Uji');

    $this->actingAs(new User(['role' => 'kasir']))
        ->get(route('kasir.pesanan.create'))
        ->assertOk()
        ->assertSee('Menu Aktif Ber-resep Uji')
        ->assertDontSee('Menu Nonaktif Uji');

    $this->actingAs(new User(['role' => 'pelanggan']))
        ->get(route('menu.pelanggan'))
        ->assertOk()
        ->assertSee('Menu Nonaktif Uji')
        ->assertSee('Nonaktif');

    $this->actingAs(new User(['role' => 'kasir']))
        ->get(route('kasir.menu.index'))
        ->assertOk()
        ->assertSee('Menu Nonaktif Uji')
        ->assertSee('Nonaktif manual');

    $this->assertDatabaseHas('menu', [
        'id' => $menuNonaktif->id,
        'is_active' => false,
        'status' => 'tersedia',
    ]);
});

it('rejects direct orders for inactive menus and menus without recipes', function () {
    $kategoriMenu = KategoriMenu::where('kode_kategori', 'DRINK')->firstOrFail();
    $menuNonaktif = Menu::create([
        'kode' => 'MNU-T13',
        'nama' => 'Menu Nonaktif Uji',
        'kategori_menu_id' => $kategoriMenu->id,
        'harga' => 18000,
        'is_active' => false,
        'status' => 'tersedia',
    ]);
    $menuTanpaResep = Menu::create([
        'kode' => 'MNU-T14',
        'nama' => 'Menu Tanpa Resep Uji',
        'kategori_menu_id' => $kategoriMenu->id,
        'harga' => 18000,
        'status' => 'tersedia',
    ]);
    $bahan = Bahan::create([
        'kode' => 'BHN-T02',
        'nama' => 'Bahan Menu Uji',
        'satuan' => 'g',
        'harga_per_satuan' => 100,
    ]);
    Resep::create([
        'menu_id' => $menuNonaktif->id,
        'bahan_id' => $bahan->id,
        'jumlah' => 10,
    ]);

    $pelanggan = new User(['role' => 'pelanggan']);
    $inactiveResponse = $this->actingAs($pelanggan)
        ->from(route('pesanan.create'))
        ->post(route('pesanan.store'), [
            'nomor_meja' => 1,
            'metode' => 'tunai',
            'jumlah' => [$menuNonaktif->id => 1],
        ]);

    $inactiveResponse->assertInvalid(['menu']);

    $missingRecipeResponse = $this->actingAs($pelanggan)
        ->from(route('pesanan.create'))
        ->post(route('pesanan.store'), [
            'nomor_meja' => 1,
            'metode' => 'tunai',
            'jumlah' => [$menuTanpaResep->id => 1],
        ]);

    $missingRecipeResponse->assertInvalid(['menu']);
    $this->assertDatabaseCount('pesanan', 0);
});
