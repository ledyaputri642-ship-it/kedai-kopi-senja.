<?php

use App\Http\Controllers\OfficialCsvImportAction;
use App\Models\Bahan;
use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\Resep;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

beforeEach(function () {
    Schema::disableForeignKeyConstraints();

    foreach (['stok_masuk', 'resep', 'menu', 'kategori_menu', 'bahan', 'users'] as $table) {
        Schema::dropIfExists($table);
    }

    Schema::enableForeignKeyConstraints();

    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('email')->unique();
        $table->timestamp('email_verified_at')->nullable();
        $table->string('password');
        $table->rememberToken();
        $table->string('no_hp', 20)->nullable();
        $table->string('role')->default('pelanggan');
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });

    Schema::create('kategori_menu', function (Blueprint $table) {
        $table->id();
        $table->string('kode_kategori', 20)->unique();
        $table->string('nama_kategori')->unique();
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
        $table->string('status')->default('tersedia');
        $table->foreignId('kategori_menu_id')
            ->nullable()
            ->constrained('kategori_menu')
            ->restrictOnDelete();
        $table->timestamps();
    });

    Schema::create('resep', function (Blueprint $table) {
        $table->id();
        $table->foreignId('menu_id')->constrained('menu')->cascadeOnDelete();
        $table->foreignId('bahan_id')->constrained('bahan')->cascadeOnDelete();
        $table->decimal('jumlah', 12, 2);
        $table->timestamps();
        $table->unique(['menu_id', 'bahan_id']);
    });

    Schema::create('stok_masuk', function (Blueprint $table) {
        $table->id();
        $table->foreignId('bahan_id')->constrained('bahan')->cascadeOnDelete();
        $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
        $table->decimal('jumlah', 12, 2);
        $table->date('tanggal');
        $table->text('keterangan')->nullable();
    });
});

it('imports official files with normalized units, mapped ingredients, and a summary', function () {
    $manager = User::factory()->create(['role' => 'manajer']);

    $this->actingAs($manager)
        ->get(route('import-csv.index'))
        ->assertOk()
        ->assertSee('bahan.csv')
        ->assertSee('seed_stok_demo.csv');

    $response = $this->post(route('import-csv.store'));

    $response->assertRedirect(route('import-csv.index'))
        ->assertSessionHas('success')
        ->assertSessionHas('import_summary');

    expect(session('import_summary.total'))->toBe([
        'berhasil' => 100,
        'dilewati' => 2,
        'gagal' => 0,
    ]);

    $this->assertDatabaseCount('kategori_menu', 2);
    $this->assertDatabaseCount('bahan', 20);
    $this->assertDatabaseCount('menu', 14);
    $this->assertDatabaseCount('resep', 63);
    $this->assertDatabaseCount('stok_masuk', 1);

    $this->assertDatabaseHas('bahan', [
        'kode' => 'BHN-001',
        'satuan' => 'g',
        'stok' => '5000.00',
        'stok_minimum' => '0.00',
        'harga_per_satuan' => '180.00',
    ]);
    $this->assertDatabaseHas('bahan', [
        'kode' => 'BHN-003',
        'satuan' => 'ml',
        'stok' => '20300.00',
        'stok_minimum' => '0.00',
        'harga_per_satuan' => '18.00',
    ]);
    $this->assertDatabaseHas('bahan', [
        'kode' => 'BHN-014',
        'satuan' => 'g',
        'stok' => '1000.00',
        'harga_per_satuan' => '60.00',
    ]);

    $flatWhite = Menu::where('kode', 'MNU-005')->firstOrFail();
    $arabika = Bahan::where('kode', 'BHN-001')->firstOrFail();
    $drinkCategory = KategoriMenu::where('kode_kategori', 'DRINK')->firstOrFail();

    $this->assertDatabaseHas('menu', [
        'kode' => 'MNU-001',
        'kategori_menu_id' => $drinkCategory->id,
        'harga' => '18000.00',
        'status' => 'tersedia',
    ]);
    $this->assertDatabaseHas('resep', [
        'menu_id' => $flatWhite->id,
        'bahan_id' => $arabika->id,
        'jumlah' => '18.00',
    ]);
    expect(Resep::where('menu_id', Menu::where('kode', 'MNU-003')->value('id'))->count())->toBe(4);
    expect(Resep::where('menu_id', Menu::where('kode', 'MNU-007')->value('id'))->count())->toBe(6);
    expect(Bahan::whereIn('nama', ['Susu oat', 'Sirup vanila'])->exists())->toBeFalse();

    $this->get(route('resep.index'))
        ->assertOk()
        ->assertSee('Rp 3.840,00');

    $this->assertDatabaseHas('stok_masuk', [
        'bahan_id' => Bahan::where('kode', 'BHN-003')->value('id'),
        'user_id' => $manager->id,
        'jumlah' => '300.00',
        'keterangan' => 'CSV resmi: seed_stok_demo.csv',
    ]);
});

it('does not duplicate records or add stock again when imported repeatedly', function () {
    $manager = User::factory()->create(['role' => 'manajer']);
    $this->actingAs($manager)->post(route('import-csv.store'))->assertRedirect(route('import-csv.index'));

    $this->post(route('import-csv.store'))
        ->assertRedirect(route('import-csv.index'))
        ->assertSessionHas('import_summary');

    expect(session('import_summary.total'))->toBe([
        'berhasil' => 0,
        'dilewati' => 102,
        'gagal' => 0,
    ]);

    $this->assertDatabaseCount('kategori_menu', 2);
    $this->assertDatabaseCount('bahan', 20);
    $this->assertDatabaseCount('menu', 14);
    $this->assertDatabaseCount('resep', 63);
    $this->assertDatabaseCount('stok_masuk', 1);
    $this->assertDatabaseHas('bahan', [
        'kode' => 'BHN-003',
        'stok' => '20300.00',
    ]);
});

it('preserves existing records matched by code or normalized name', function () {
    $category = KategoriMenu::create([
        'kode_kategori' => 'DRINK',
        'nama_kategori' => 'Minuman',
    ]);
    $arabika = Bahan::create([
        'kode' => 'BHN-001',
        'nama' => 'Arabika Tersimpan',
        'satuan' => 'g',
        'stok' => 42,
        'stok_minimum' => 7,
        'harga_per_satuan' => 999,
    ]);
    $lemon = Bahan::create([
        'kode' => 'B005',
        'nama' => '  LEMON ',
        'satuan' => 'pcs',
        'stok' => 30,
        'stok_minimum' => 5,
        'harga_per_satuan' => 2500,
    ]);
    $espresso = Menu::create([
        'kode' => 'MNU-001',
        'nama' => 'Espresso Tersimpan',
        'kategori_menu_id' => $category->id,
        'harga' => 19000,
        'status' => 'habis',
    ]);
    $americano = Menu::create([
        'kode' => 'M002',
        'nama' => ' AMERICANO ',
        'kategori_menu_id' => $category->id,
        'harga' => 21000,
        'status' => 'tersedia',
    ]);

    $manager = User::factory()->create(['role' => 'manajer']);

    $this->actingAs($manager)
        ->post(route('import-csv.store'))
        ->assertRedirect(route('import-csv.index'));

    $this->assertDatabaseCount('bahan', 20);
    $this->assertDatabaseCount('menu', 14);
    $this->assertDatabaseHas('bahan', [
        'id' => $arabika->id,
        'nama' => 'Arabika Tersimpan',
        'stok' => '42.00',
        'stok_minimum' => '7.00',
        'harga_per_satuan' => '999.00',
    ]);
    $this->assertDatabaseHas('bahan', [
        'id' => $lemon->id,
        'nama' => '  LEMON ',
        'stok' => '30.00',
        'harga_per_satuan' => '2500.00',
    ]);
    $this->assertDatabaseHas('menu', [
        'id' => $espresso->id,
        'nama' => 'Espresso Tersimpan',
        'harga' => '19000.00',
        'status' => 'habis',
    ]);
    $this->assertDatabaseHas('menu', [
        'id' => $americano->id,
        'nama' => ' AMERICANO ',
        'harga' => '21000.00',
    ]);
    $this->assertDatabaseHas('resep', [
        'menu_id' => $espresso->id,
        'bahan_id' => $arabika->id,
        'jumlah' => '18.00',
    ]);
    expect(Bahan::whereRaw('LOWER(TRIM(nama)) = ?', ['lemon'])->count())->toBe(1);
    expect(Menu::whereRaw('LOWER(TRIM(nama)) = ?', ['americano'])->count())->toBe(1);
    expect(Resep::where('menu_id', $americano->id)->exists())->toBeFalse();
});

it('rejects guests and non-managers without importing data', function () {
    $this->get(route('import-csv.index'))
        ->assertRedirect(route('login'));

    $this->post(route('import-csv.store'))
        ->assertRedirect(route('login'));

    $cashier = User::factory()->create(['role' => 'kasir']);
    $this->actingAs($cashier)
        ->get(route('import-csv.index'))
        ->assertForbidden();
    $this->post(route('import-csv.store'))
        ->assertForbidden();

    $this->assertDatabaseCount('kategori_menu', 0);
    $this->assertDatabaseCount('bahan', 0);
    $this->assertDatabaseCount('menu', 0);
    $this->assertDatabaseCount('resep', 0);
    $this->assertDatabaseCount('stok_masuk', 0);
});

it('reports a missing official source file without changing data', function () {
    $missingDirectory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'missing-ukk-csv-'.Str::uuid();
    $this->app->instance(OfficialCsvImportAction::class, new OfficialCsvImportAction($missingDirectory));
    $manager = User::factory()->create(['role' => 'manajer']);

    $response = $this->actingAs($manager)->post(route('import-csv.store'));

    $response->assertRedirect(route('import-csv.index'))
        ->assertSessionHas('import_error');
    expect(session('import_summary.total.gagal'))->toBe(1);
    $this->assertDatabaseCount('bahan', 0);
    $this->assertDatabaseCount('menu', 0);
});

it('rejects an official CSV with an invalid header before importing', function () {
    $sourceDirectory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'ukk-csv-'.Str::uuid();
    $dataDirectory = $sourceDirectory.DIRECTORY_SEPARATOR.'Data_Awal';
    $filePath = $dataDirectory.DIRECTORY_SEPARATOR.'bahan.csv';

    mkdir($dataDirectory, 0777, true);
    file_put_contents($filePath, "kode,nama_salah\nBHN-001,Data\n");
    $this->app->instance(OfficialCsvImportAction::class, new OfficialCsvImportAction($sourceDirectory));
    $manager = User::factory()->create(['role' => 'manajer']);

    try {
        $response = $this->actingAs($manager)->post(route('import-csv.store'));

        $response->assertRedirect(route('import-csv.index'))
            ->assertSessionHas('import_error', 'Header CSV tidak sesuai format resmi: bahan.csv.');
        expect(session('import_summary.total.gagal'))->toBe(1);
        $this->assertDatabaseCount('kategori_menu', 0);
        $this->assertDatabaseCount('bahan', 0);
        $this->assertDatabaseCount('menu', 0);
    } finally {
        if (is_file($filePath)) {
            unlink($filePath);
        }

        if (is_dir($dataDirectory)) {
            rmdir($dataDirectory);
        }

        if (is_dir($sourceDirectory)) {
            rmdir($sourceDirectory);
        }
    }
});

it('rolls back every imported entity when a database write fails', function () {
    $manager = User::factory()->create(['role' => 'manajer']);
    DB::unprepared(
        'CREATE TRIGGER fail_recipe_import BEFORE INSERT ON resep '
        ."BEGIN SELECT RAISE(ABORT, 'forced import failure'); END"
    );

    $response = $this->actingAs($manager)->post(route('import-csv.store'));

    $response->assertRedirect(route('import-csv.index'))
        ->assertSessionHas('import_error', 'Impor gagal. Seluruh perubahan telah dibatalkan.');
    expect(session('import_summary.total.gagal'))->toBe(102);
    $this->assertDatabaseCount('kategori_menu', 0);
    $this->assertDatabaseCount('bahan', 0);
    $this->assertDatabaseCount('menu', 0);
    $this->assertDatabaseCount('resep', 0);
    $this->assertDatabaseCount('stok_masuk', 0);
});
