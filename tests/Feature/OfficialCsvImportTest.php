<?php

use App\Http\Controllers\OfficialCsvImportAction;
use App\Models\Bahan;
use App\Models\KategoriMenu;
use App\Models\Menu;
use App\Models\Resep;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

function seedOfficialMenuCategories(): void
{
    $path = database_path('data/UKK_RPL_2026-2027_CSV_Siswa/Varian_C_Kafe/Data_Seeder_CSV/master_kategori_menu.csv');
    $handle = fopen($path, 'rb');

    if ($handle === false) {
        throw new RuntimeException('File master_kategori_menu.csv tidak dapat dibuka.');
    }

    try {
        fgetcsv($handle, 0, ',', '"', '\\');

        while (($row = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
            KategoriMenu::create([
                'kode_kategori' => $row[0],
                'nama_kategori' => $row[1],
            ]);
        }
    } finally {
        fclose($handle);
    }
}

function copyOfficialSourceFiles(string $targetDirectory): void
{
    $sourceDirectory = database_path('data/UKK_RPL_2026-2027_CSV_Siswa/Varian_C_Kafe/Data_Awal');
    $targetDataDirectory = $targetDirectory.DIRECTORY_SEPARATOR.'Data_Awal';
    mkdir($targetDataDirectory, 0777, true);

    foreach (['bahan.csv', 'menu.csv', 'resep.csv'] as $filename) {
        if (! copy($sourceDirectory.DIRECTORY_SEPARATOR.$filename, $targetDataDirectory.DIRECTORY_SEPARATOR.$filename)) {
            throw new RuntimeException("File {$filename} tidak dapat disalin untuk test.");
        }
    }
}

function removeOfficialSourceFiles(string $directory): void
{
    $dataDirectory = $directory.DIRECTORY_SEPARATOR.'Data_Awal';

    foreach (glob($dataDirectory.DIRECTORY_SEPARATOR.'*.csv') ?: [] as $filePath) {
        unlink($filePath);
    }

    rmdir($dataDirectory);
    rmdir($directory);
}

beforeEach(function () {
    expect(config('database.default'))->toBe('sqlite');
    expect(config('database.connections.sqlite.database'))->toBe(':memory:');
    expect(config('database.connections.sqlite.url'))->toBeEmpty();
    expect(DB::connection()->getDriverName())->toBe('sqlite');
    expect(DB::connection()->getDatabaseName())->toBe(':memory:');

    Schema::disableForeignKeyConstraints();

    foreach (['resep', 'menu', 'kategori_menu', 'bahan'] as $table) {
        Schema::dropIfExists($table);
    }

    Schema::enableForeignKeyConstraints();

    Schema::create('kategori_menu', function (Blueprint $table) {
        $table->id();
        $table->string('kode_kategori', 20)->unique();
        $table->string('nama_kategori')->unique();
        $table->boolean('is_active')->default(true);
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
        $table->boolean('aktif')->default(true);
        $table->timestamps();
        $table->unique(['menu_id', 'bahan_id']);
    });
});

it('imports the three official CSV files and maps recipes to existing ingredients', function () {
    seedOfficialMenuCategories();

    $exitCode = Artisan::call('ukk:import-csv');

    expect($exitCode)->toBe(0);
    expect(Artisan::output())->toContain('Impor tiga CSV resmi berhasil diproses.');

    $this->assertDatabaseCount('kategori_menu', 2);
    $this->assertDatabaseCount('bahan', 20);
    $this->assertDatabaseCount('menu', 14);
    $this->assertDatabaseCount('resep', 63);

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
        'stok' => '20000.00',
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
        'menu_id' => Menu::where('kode', 'MNU-001')->value('id'),
        'bahan_id' => $arabika->id,
        'jumlah' => '18.00',
    ]);
    expect($flatWhite->kategori_menu_id)->toBe($drinkCategory->id);
    expect(Resep::where('menu_id', Menu::where('kode', 'MNU-003')->value('id'))->count())->toBe(4);
    expect(Resep::where('menu_id', Menu::where('kode', 'MNU-007')->value('id'))->count())->toBe(6);
    expect(Bahan::whereIn('nama', ['Susu oat', 'Sirup vanila'])->exists())->toBeFalse();
});

it('does not duplicate imported records when the official CSV files are imported again', function () {
    seedOfficialMenuCategories();

    $import = app(OfficialCsvImportAction::class);
    $import->handle();
    $summary = $import->handle();

    expect($summary['total'])->toBe([
        'berhasil' => 0,
        'dilewati' => 99,
        'gagal' => 0,
    ]);

    $this->assertDatabaseCount('kategori_menu', 2);
    $this->assertDatabaseCount('bahan', 20);
    $this->assertDatabaseCount('menu', 14);
    $this->assertDatabaseCount('resep', 63);
    $this->assertDatabaseHas('bahan', [
        'kode' => 'BHN-003',
        'stok' => '20000.00',
    ]);
});

it('preserves nonidentity differences and matches existing records by normalized name', function () {
    seedOfficialMenuCategories();
    $category = KategoriMenu::where('kode_kategori', 'DRINK')->firstOrFail();
    $arabika = Bahan::create([
        'kode' => 'BHN-001',
        'nama' => 'Biji kopi arabika',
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
        'nama' => 'Espresso',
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

    $summary = app(OfficialCsvImportAction::class)->handle();

    $this->assertDatabaseCount('bahan', 20);
    $this->assertDatabaseCount('menu', 14);
    $this->assertDatabaseHas('bahan', [
        'id' => $arabika->id,
        'nama' => 'Biji kopi arabika',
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
        'nama' => 'Espresso',
        'harga' => '19000.00',
        'status' => 'habis',
    ]);
    $this->assertDatabaseHas('menu', [
        'id' => $americano->id,
        'nama' => ' AMERICANO ',
        'harga' => '21000.00',
    ]);
    $informationMessages = implode("\n", $summary['informasi']);
    expect($informationMessages)->toContain(
        'Bahan Biji kopi arabika: harga CSV 180.00, tersimpan 999; harga tersimpan dipertahankan.'
    );
    expect($informationMessages)->toContain(
        'Menu Espresso: harga CSV 18000.00, tersimpan 19000; harga tersimpan dipertahankan.'
    );
    $this->assertDatabaseHas('resep', [
        'menu_id' => $espresso->id,
        'bahan_id' => $arabika->id,
        'jumlah' => '18.00',
    ]);
    expect(Bahan::whereRaw('LOWER(TRIM(nama)) = ?', ['lemon'])->count())->toBe(1);
    expect(Menu::whereRaw('LOWER(TRIM(nama)) = ?', ['americano'])->count())->toBe(1);
    $this->assertDatabaseHas('resep', [
        'menu_id' => $americano->id,
        'bahan_id' => Bahan::where('kode', 'BHN-001')->value('id'),
        'jumlah' => '18.00',
    ]);
});

it('matches a recipe ingredient alias with a common spelling typo', function () {
    seedOfficialMenuCategories();
    $sourceDirectory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'ukk-csv-alias-'.Str::uuid();
    copyOfficialSourceFiles($sourceDirectory);
    $recipePath = $sourceDirectory.DIRECTORY_SEPARATOR.'Data_Awal'.DIRECTORY_SEPARATOR.'resep.csv';
    $recipeCsv = file_get_contents($recipePath);
    $recipeCsvWithTypo = str_replace(
        'MNU-001,Biji kopi arabika,18,g',
        'MNU-001,Biji kopi arabica,18,g',
        $recipeCsv,
        $replacementCount
    );

    try {
        expect($replacementCount)->toBe(1);
        file_put_contents($recipePath, $recipeCsvWithTypo);

        app(OfficialCsvImportAction::class, ['sourceDirectory' => $sourceDirectory])->handle();

        $this->assertDatabaseHas('resep', [
            'menu_id' => Menu::where('kode', 'MNU-001')->value('id'),
            'bahan_id' => Bahan::where('kode', 'BHN-001')->value('id'),
            'jumlah' => '18.00',
        ]);
        $this->assertDatabaseCount('bahan', 20);
    } finally {
        removeOfficialSourceFiles($sourceDirectory);
    }
});

it('skips and reports recipe ingredients that are absent from the ingredient master', function () {
    seedOfficialMenuCategories();

    $summary = app(OfficialCsvImportAction::class)->handle();
    $reviewMessages = implode("\n", $summary['perlu_ditinjau']);

    expect($summary['resep']['dilewati'])->toBe(2);
    expect($reviewMessages)->toContain('bahan susu oat tidak terdaftar di bahan.csv');
    expect($reviewMessages)->toContain('bahan sirup vanila tidak terdaftar di bahan.csv');
    expect(Bahan::whereIn('nama', ['Susu oat', 'Sirup vanila'])->exists())->toBeFalse();
    $this->assertDatabaseCount('resep', 63);
});

it('aborts before writing when official ingredient and menu codes conflict with existing identities', function () {
    seedOfficialMenuCategories();
    $category = KategoriMenu::where('kode_kategori', 'DRINK')->firstOrFail();
    Bahan::create([
        'kode' => 'BHN-001',
        'nama' => 'Bahan Dengan Kode Bentrok',
        'satuan' => 'g',
    ]);
    Menu::create([
        'kode' => 'MNU-001',
        'nama' => 'Menu Dengan Kode Bentrok',
        'harga' => 10000,
        'kategori_menu_id' => $category->id,
    ]);

    $exitCode = Artisan::call('ukk:import-csv');

    expect($exitCode)->toBe(1);
    expect(Artisan::output())->toContain('Kode bahan BHN-001 sudah digunakan');
    $this->assertDatabaseCount('kategori_menu', 2);
    $this->assertDatabaseCount('bahan', 1);
    $this->assertDatabaseCount('menu', 1);
    $this->assertDatabaseCount('resep', 0);
});

it('reports a missing official source file without changing data', function () {
    $missingDirectory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'missing-ukk-csv-'.Str::uuid();
    $this->app->instance(OfficialCsvImportAction::class, new OfficialCsvImportAction($missingDirectory));

    $exitCode = Artisan::call('ukk:import-csv');

    expect($exitCode)->toBe(1);
    expect(Artisan::output())->toContain('File CSV tidak ditemukan atau tidak dapat dibaca: bahan.csv.');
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

    try {
        $exitCode = Artisan::call('ukk:import-csv');

        expect($exitCode)->toBe(1);
        expect(Artisan::output())->toContain('Header CSV tidak sesuai format resmi: bahan.csv.');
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
    seedOfficialMenuCategories();
    DB::unprepared(
        'CREATE TRIGGER fail_recipe_import BEFORE INSERT ON resep '
        ."BEGIN SELECT RAISE(ABORT, 'forced import failure'); END"
    );

    $exitCode = Artisan::call('ukk:import-csv');

    expect($exitCode)->toBe(1);
    expect(Artisan::output())->toContain('Impor gagal. Seluruh perubahan telah dibatalkan.');
    $this->assertDatabaseCount('kategori_menu', 2);
    $this->assertDatabaseCount('bahan', 0);
    $this->assertDatabaseCount('menu', 0);
    $this->assertDatabaseCount('resep', 0);
});
