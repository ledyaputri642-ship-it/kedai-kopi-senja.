<?php

use App\Models\Bahan;
use App\Models\Menu;
use App\Models\Resep;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Schema::dropIfExists('resep');
    Schema::dropIfExists('bahan');
    Schema::dropIfExists('menu');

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
});

it('creates several ingredient compositions for one menu', function () {
    $menu = Menu::create([
        'kode' => 'MNU-T01',
        'nama' => 'Menu Uji',
        'harga' => 20000,
        'status' => 'tersedia',
    ]);
    $kopi = Bahan::create([
        'kode' => 'BHN-T01',
        'nama' => 'Bahan Kopi Uji',
        'satuan' => 'g',
        'harga_per_satuan' => 180,
    ]);
    $susu = Bahan::create([
        'kode' => 'BHN-T02',
        'nama' => 'Bahan Susu Uji',
        'satuan' => 'ml',
        'harga_per_satuan' => 18,
    ]);

    $formResponse = $this->actingAs(new User(['role' => 'manajer']))
        ->get(route('resep.create', ['menu_id' => $menu->id]));

    $formResponse->assertOk()
        ->assertSee('Menu Uji')
        ->assertSee('Komposisi bahan');

    $response = $this->actingAs(new User(['role' => 'manajer']))
        ->post(route('resep.store'), [
            'menu_id' => $menu->id,
            'komposisi' => [
                ['bahan_id' => $kopi->id, 'jumlah' => 18],
                ['bahan_id' => $susu->id, 'jumlah' => 150],
            ],
        ]);

    $response->assertRedirect(route('resep.index'));
    $this->assertDatabaseCount('resep', 2);
    $this->assertDatabaseHas('resep', [
        'menu_id' => $menu->id,
        'bahan_id' => $kopi->id,
        'jumlah' => 18,
    ]);
    $this->assertDatabaseHas('resep', [
        'menu_id' => $menu->id,
        'bahan_id' => $susu->id,
        'jumlah' => 150,
    ]);
});

it('rejects missing recipe input without saving compositions', function () {
    $response = $this->actingAs(new User(['role' => 'manajer']))
        ->from(route('resep.create'))
        ->post(route('resep.store'), []);

    $response->assertInvalid(['menu_id', 'komposisi']);
    $this->assertDatabaseCount('resep', 0);
});

it('rejects a missing amount for an ingredient composition', function () {
    $menu = Menu::create([
        'kode' => 'MNU-T03',
        'nama' => 'Menu Uji',
        'harga' => 20000,
        'status' => 'tersedia',
    ]);
    $bahan = Bahan::create([
        'kode' => 'BHN-T03',
        'nama' => 'Bahan Uji',
        'satuan' => 'g',
        'harga_per_satuan' => 100,
    ]);

    $response = $this->actingAs(new User(['role' => 'manajer']))
        ->from(route('resep.create'))
        ->post(route('resep.store'), [
            'menu_id' => $menu->id,
            'komposisi' => [['bahan_id' => $bahan->id, 'jumlah' => '']],
        ]);

    $response->assertInvalid(['komposisi.0.jumlah']);
    $this->assertDatabaseCount('resep', 0);
});

it('rejects nonpositive recipe amounts', function (float $jumlah) {
    $menu = Menu::create([
        'kode' => 'MNU-T04',
        'nama' => 'Menu Uji',
        'harga' => 20000,
        'status' => 'tersedia',
    ]);
    $bahan = Bahan::create([
        'kode' => 'BHN-T04',
        'nama' => 'Bahan Uji',
        'satuan' => 'g',
        'harga_per_satuan' => 100,
    ]);

    $response = $this->actingAs(new User(['role' => 'manajer']))
        ->from(route('resep.create'))
        ->post(route('resep.store'), [
            'menu_id' => $menu->id,
            'komposisi' => [['bahan_id' => $bahan->id, 'jumlah' => $jumlah]],
        ]);

    $response->assertInvalid(['komposisi.0.jumlah']);
    $this->assertDatabaseCount('resep', 0);
})->with([
    'zero' => 0,
    'negative' => -1,
]);

it('rejects duplicate ingredients in one recipe', function () {
    $menu = Menu::create([
        'kode' => 'MNU-T05',
        'nama' => 'Menu Uji',
        'harga' => 20000,
        'status' => 'tersedia',
    ]);
    $bahan = Bahan::create([
        'kode' => 'BHN-T05',
        'nama' => 'Bahan Uji',
        'satuan' => 'g',
        'harga_per_satuan' => 100,
    ]);

    $response = $this->actingAs(new User(['role' => 'manajer']))
        ->from(route('resep.create'))
        ->post(route('resep.store'), [
            'menu_id' => $menu->id,
            'komposisi' => [
                ['bahan_id' => $bahan->id, 'jumlah' => 1],
                ['bahan_id' => $bahan->id, 'jumlah' => 2],
            ],
        ]);

    $response->assertInvalid(['komposisi.1.bahan_id']);
    $this->assertDatabaseCount('resep', 0);
});

it('rejects ingredients that are not in the master data', function () {
    $menu = Menu::create([
        'kode' => 'MNU-T17',
        'nama' => 'Menu Uji',
        'harga' => 20000,
        'status' => 'tersedia',
    ]);

    $response = $this->actingAs(new User(['role' => 'manajer']))
        ->from(route('resep.create'))
        ->post(route('resep.store'), [
            'menu_id' => $menu->id,
            'komposisi' => [['bahan_id' => 999, 'jumlah' => 1]],
        ]);

    $response->assertInvalid(['komposisi.0.bahan_id']);
    $this->assertDatabaseCount('resep', 0);
});

it('updates the amount and ingredient of a recipe composition', function () {
    $menu = Menu::create([
        'kode' => 'MNU-T06',
        'nama' => 'Menu Uji',
        'harga' => 20000,
        'status' => 'tersedia',
    ]);
    $bahanLama = Bahan::create([
        'kode' => 'BHN-T06',
        'nama' => 'Bahan Lama Uji',
        'satuan' => 'g',
        'harga_per_satuan' => 100,
    ]);
    $bahanBaru = Bahan::create([
        'kode' => 'BHN-T07',
        'nama' => 'Bahan Baru Uji',
        'satuan' => 'ml',
        'harga_per_satuan' => 50,
    ]);
    $resep = Resep::create([
        'menu_id' => $menu->id,
        'bahan_id' => $bahanLama->id,
        'jumlah' => 10,
    ]);

    $formResponse = $this->actingAs(new User(['role' => 'manajer']))
        ->get(route('resep.edit', $resep));

    $formResponse->assertOk()
        ->assertSee('Bahan Lama Uji')
        ->assertSee('Takaran');

    $response = $this->actingAs(new User(['role' => 'manajer']))
        ->put(route('resep.update', $resep), [
            'bahan_id' => $bahanBaru->id,
            'jumlah' => 25,
        ]);

    $response->assertRedirect(route('resep.index'));
    $this->assertDatabaseHas('resep', [
        'id' => $resep->id,
        'menu_id' => $menu->id,
        'bahan_id' => $bahanBaru->id,
        'jumlah' => 25,
    ]);
});

it('rejects an update that duplicates another ingredient in the same menu', function () {
    $menu = Menu::create([
        'kode' => 'MNU-T08',
        'nama' => 'Menu Uji',
        'harga' => 20000,
        'status' => 'tersedia',
    ]);
    $bahanSatu = Bahan::create([
        'kode' => 'BHN-T08',
        'nama' => 'Bahan Satu Uji',
        'satuan' => 'g',
        'harga_per_satuan' => 100,
    ]);
    $bahanDua = Bahan::create([
        'kode' => 'BHN-T09',
        'nama' => 'Bahan Dua Uji',
        'satuan' => 'g',
        'harga_per_satuan' => 100,
    ]);
    $resep = Resep::create([
        'menu_id' => $menu->id,
        'bahan_id' => $bahanSatu->id,
        'jumlah' => 10,
    ]);
    Resep::create([
        'menu_id' => $menu->id,
        'bahan_id' => $bahanDua->id,
        'jumlah' => 20,
    ]);

    $response = $this->actingAs(new User(['role' => 'manajer']))
        ->from(route('resep.edit', $resep))
        ->put(route('resep.update', $resep), [
            'bahan_id' => $bahanDua->id,
            'jumlah' => 25,
        ]);

    $response->assertInvalid(['bahan_id']);
    $this->assertDatabaseHas('resep', [
        'id' => $resep->id,
        'bahan_id' => $bahanSatu->id,
        'jumlah' => 10,
    ]);
});

it('deactivates a composition without deleting it', function () {
    $menu = Menu::create([
        'kode' => 'MNU-T10',
        'nama' => 'Menu Uji',
        'harga' => 20000,
        'status' => 'tersedia',
    ]);
    $bahanSatu = Bahan::create([
        'kode' => 'BHN-T10',
        'nama' => 'Bahan Satu Uji',
        'satuan' => 'g',
        'harga_per_satuan' => 100,
    ]);
    $bahanDua = Bahan::create([
        'kode' => 'BHN-T11',
        'nama' => 'Bahan Dua Uji',
        'satuan' => 'ml',
        'harga_per_satuan' => 50,
    ]);
    $resepDinonaktifkan = Resep::create([
        'menu_id' => $menu->id,
        'bahan_id' => $bahanSatu->id,
        'jumlah' => 10,
    ]);
    $resepTersisa = Resep::create([
        'menu_id' => $menu->id,
        'bahan_id' => $bahanDua->id,
        'jumlah' => 20,
    ]);

    $response = $this->actingAs(new User(['role' => 'manajer']))
        ->patch(route('resep.toggle-status', $resepDinonaktifkan));

    $response->assertRedirect(route('resep.index'));
    $this->assertModelExists($resepDinonaktifkan);
    $this->assertModelExists($resepTersisa);
    $this->assertModelExists($menu);
    $this->assertModelExists($bahanSatu);
    $this->assertDatabaseHas('resep', [
        'id' => $resepDinonaktifkan->id,
        'aktif' => false,
    ]);

    $this->delete('/resep/'.$resepDinonaktifkan->id)
        ->assertMethodNotAllowed();
});

it('excludes inactive compositions from the displayed HPP', function () {
    $menu = Menu::create([
        'kode' => 'MNU-T18',
        'nama' => 'Menu HPP Aktif Uji',
        'harga' => 20000,
        'status' => 'tersedia',
    ]);
    $bahanAktif = Bahan::create([
        'kode' => 'BHN-T18',
        'nama' => 'Bahan Aktif Uji',
        'satuan' => 'g',
        'harga_per_satuan' => 100,
    ]);
    $bahanNonaktif = Bahan::create([
        'kode' => 'BHN-T19',
        'nama' => 'Bahan Nonaktif Uji',
        'satuan' => 'g',
        'harga_per_satuan' => 100,
    ]);
    Resep::create([
        'menu_id' => $menu->id,
        'bahan_id' => $bahanAktif->id,
        'jumlah' => 10,
    ]);
    Resep::create([
        'menu_id' => $menu->id,
        'bahan_id' => $bahanNonaktif->id,
        'jumlah' => 5,
        'aktif' => false,
    ]);

    $this->actingAs(new User(['role' => 'manajer']))
        ->get(route('resep.index'))
        ->assertOk()
        ->assertSee('Bahan Nonaktif Uji')
        ->assertSee('(Nonaktif)')
        ->assertSee('Rp 1.000,00');
});

it('shows recipe HPP using the base unit equivalent of ingredient prices', function () {
    $menu = Menu::create([
        'kode' => 'MNU-T12',
        'nama' => 'Menu HPP Uji',
        'harga' => 20000,
        'status' => 'tersedia',
    ]);
    $kopi = Bahan::create([
        'kode' => 'BHN-T12',
        'nama' => 'Bahan Kopi Uji',
        'satuan' => 'kg',
        'harga_per_satuan' => 180000,
    ]);
    $susu = Bahan::create([
        'kode' => 'BHN-T13',
        'nama' => 'Bahan Susu Uji',
        'satuan' => 'liter',
        'harga_per_satuan' => 18000,
    ]);
    Resep::create([
        'menu_id' => $menu->id,
        'bahan_id' => $kopi->id,
        'jumlah' => 18,
    ]);
    Resep::create([
        'menu_id' => $menu->id,
        'bahan_id' => $susu->id,
        'jumlah' => 150,
    ]);

    $response = $this->actingAs(new User(['role' => 'manajer']))
        ->get(route('resep.index'));

    $response->assertOk()
        ->assertSee('18,00 g')
        ->assertSee('150,00 ml')
        ->assertSee('Rp 5.940,00');
});

it('rounds HPP after summing ingredient costs', function () {
    $menu = Menu::create([
        'kode' => 'MNU-T15',
        'nama' => 'Menu HPP Pecahan Uji',
        'harga' => 20000,
        'status' => 'tersedia',
    ]);

    foreach (['BHN-T15', 'BHN-T16'] as $kode) {
        $bahan = Bahan::create([
            'kode' => $kode,
            'nama' => 'Bahan Pecahan Uji '.$kode,
            'satuan' => 'kg',
            'harga_per_satuan' => 0.28,
        ]);
        Resep::create([
            'menu_id' => $menu->id,
            'bahan_id' => $bahan->id,
            'jumlah' => 18,
        ]);
    }

    $response = $this->actingAs(new User(['role' => 'manajer']))
        ->get(route('resep.index'));

    $response->assertOk()
        ->assertSee('Rp 0,01');
});

it('forbids cashiers from managing recipes through direct URLs', function () {
    $menu = Menu::create([
        'kode' => 'MNU-T14',
        'nama' => 'Menu Uji',
        'harga' => 20000,
        'status' => 'tersedia',
    ]);
    $bahan = Bahan::create([
        'kode' => 'BHN-T14',
        'nama' => 'Bahan Uji',
        'satuan' => 'g',
        'harga_per_satuan' => 100,
    ]);

    $response = $this->actingAs(new User(['role' => 'kasir']))
        ->post(route('resep.store'), [
            'menu_id' => $menu->id,
            'komposisi' => [['bahan_id' => $bahan->id, 'jumlah' => 1]],
        ]);

    $response->assertForbidden();
    $this->assertDatabaseCount('resep', 0);
});

it('forbids customers from viewing recipes and HPP through direct URLs', function () {
    $response = $this->actingAs(new User(['role' => 'pelanggan']))
        ->get(route('resep.index'));

    $response->assertForbidden();
});
