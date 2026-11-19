<?php

use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Schema::dropIfExists('menu');
    Schema::dropIfExists('kategori_menu');

    Schema::create('kategori_menu', function (Blueprint $table) {
        $table->id();
        $table->string('kode_kategori', 20)->unique();
        $table->string('nama_kategori')->unique();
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
        $table->string('status');
        $table->foreignId('kategori_menu_id')
            ->nullable()
            ->constrained('kategori_menu')
            ->restrictOnDelete();
        $table->timestamps();
    });
});

it('shows categories and their menus to managers', function () {
    $kategoriMenu = KategoriMenu::create([
        'kode_kategori' => 'DRINK',
        'nama_kategori' => 'Minuman',
    ]);

    Menu::create([
        'kode' => 'M001',
        'nama' => 'Cappuccino',
        'harga' => 25000,
        'status' => 'tersedia',
        'kategori_menu_id' => $kategoriMenu->id,
    ]);

    Menu::create([
        'kode' => 'M002',
        'nama' => 'Hot Chocolate',
        'harga' => 22000,
        'status' => 'tersedia',
    ]);

    $response = $this->actingAs(new User(['role' => 'manajer']))
        ->get(route('kategori-menu.index'));

    $response->assertOk()
        ->assertSee('Minuman')
        ->assertSee('Cappuccino')
        ->assertSee('Menu Belum Dikategorikan')
        ->assertSee('Hot Chocolate');
});

it('rejects categories outside the master and duplicate categories', function () {
    KategoriMenu::create([
        'kode_kategori' => 'DRINK',
        'nama_kategori' => 'Minuman',
    ]);

    $manager = new User(['role' => 'manajer']);

    $duplicateResponse = $this->actingAs($manager)
        ->from(route('kategori-menu.create'))
        ->post(route('kategori-menu.store'), ['kode_kategori' => 'DRINK']);

    $duplicateResponse->assertInvalid(['kode_kategori']);

    $invalidMasterResponse = $this->actingAs($manager)
        ->from(route('kategori-menu.create'))
        ->post(route('kategori-menu.store'), ['kode_kategori' => 'DESSERT']);

    $invalidMasterResponse->assertInvalid(['kode_kategori']);
    $this->assertDatabaseCount('kategori_menu', 1);
});

it('creates and updates menu assignments with a category', function () {
    $menuSatu = Menu::create([
        'kode' => 'M001',
        'nama' => 'Cappuccino',
        'harga' => 25000,
        'status' => 'tersedia',
    ]);

    $menuDua = Menu::create([
        'kode' => 'M002',
        'nama' => 'Americano',
        'harga' => 20000,
        'status' => 'tersedia',
    ]);

    $manager = new User(['role' => 'manajer']);

    $createResponse = $this->actingAs($manager)
        ->post(route('kategori-menu.store'), [
            'kode_kategori' => 'DRINK',
            'menu_ids' => [$menuSatu->id],
        ]);

    $createResponse->assertRedirect(route('kategori-menu.index'));

    $kategoriMenu = KategoriMenu::where('kode_kategori', 'DRINK')->firstOrFail();
    $this->assertDatabaseHas('menu', [
        'id' => $menuSatu->id,
        'kategori_menu_id' => $kategoriMenu->id,
    ]);

    $updateResponse = $this->put(route('kategori-menu.update', $kategoriMenu), [
        'kode_kategori' => 'DRINK',
        'menu_ids' => [$menuSatu->id, $menuDua->id],
    ]);

    $updateResponse->assertRedirect(route('kategori-menu.index'));
    $this->assertDatabaseHas('menu', [
        'id' => $menuDua->id,
        'kategori_menu_id' => $kategoriMenu->id,
    ]);
});

it('deactivates and reactivates a category without deleting it or its menus', function () {
    $kategoriMenu = KategoriMenu::create([
        'kode_kategori' => 'DRINK',
        'nama_kategori' => 'Minuman',
    ]);

    Menu::create([
        'kode' => 'M001',
        'nama' => 'Cappuccino',
        'harga' => 25000,
        'status' => 'tersedia',
        'kategori_menu_id' => $kategoriMenu->id,
    ]);

    $response = $this->actingAs(new User(['role' => 'manajer']))
        ->patch(route('kategori-menu.toggle-status', $kategoriMenu));

    $response->assertRedirect(route('kategori-menu.index'));
    $this->assertModelExists($kategoriMenu);
    $this->assertDatabaseHas('kategori_menu', [
        'id' => $kategoriMenu->id,
        'is_active' => false,
    ]);
    $this->assertDatabaseHas('menu', [
        'kategori_menu_id' => $kategoriMenu->id,
    ]);

    $this->actingAs(new User(['role' => 'manajer']))
        ->patch(route('kategori-menu.toggle-status', $kategoriMenu))
        ->assertRedirect(route('kategori-menu.index'));

    $this->assertDatabaseHas('kategori_menu', [
        'id' => $kategoriMenu->id,
        'is_active' => true,
    ]);
});

it('does not expose a category deletion endpoint', function () {
    $kategoriMenu = KategoriMenu::create([
        'kode_kategori' => 'FOOD',
        'nama_kategori' => 'Makanan',
    ]);

    $response = $this->actingAs(new User(['role' => 'manajer']))
        ->delete('/kategori-menu/'.$kategoriMenu->id);

    $response->assertMethodNotAllowed();
    $this->assertModelExists($kategoriMenu);
});

it('forbids customers from accessing category management', function () {
    $response = $this->actingAs(new User(['role' => 'pelanggan']))
        ->get(route('kategori-menu.index'));

    $response->assertForbidden();
});
