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

    Schema::dropIfExists('stok_masuk');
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
        $table->rememberToken();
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

    Schema::create('stok_masuk', function (Blueprint $table) {
        $table->id();
        $table->foreignId('bahan_id')->constrained('bahan')->cascadeOnDelete();
        $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
        $table->decimal('jumlah', 12, 2);
        $table->date('tanggal');
        $table->text('keterangan')->nullable();
    });
});

it('records stock received and updates the ingredient balance', function () {
    $manager = User::factory()->create(['role' => 'manajer']);
    $ingredient = Bahan::create([
        'kode' => 'BHN-IN1',
        'nama' => 'Bahan Stok Masuk',
        'satuan' => 'g',
        'stok' => 4,
    ]);
    $menu = Menu::create([
        'kode' => 'MNU-IN1',
        'nama' => 'Menu Stok Masuk',
        'harga' => 15000,
        'status' => 'habis',
    ]);
    $menuNonaktifManual = Menu::create([
        'kode' => 'MNU-IN2',
        'nama' => 'Menu Nonaktif Manual',
        'harga' => 15000,
        'is_active' => false,
        'status' => 'habis',
    ]);
    Resep::create([
        'menu_id' => $menu->id,
        'bahan_id' => $ingredient->id,
        'jumlah' => 6,
    ]);
    Resep::create([
        'menu_id' => $menuNonaktifManual->id,
        'bahan_id' => $ingredient->id,
        'jumlah' => 6,
    ]);

    $this->actingAs($manager)
        ->post(route('stok.store'), [
            'bahan_id' => $ingredient->id,
            'jumlah' => 3.5,
            'tanggal' => '2026-11-19',
            'keterangan' => 'Pembelian bahan',
        ])
        ->assertRedirect(route('stok.index'));

    $this->assertDatabaseHas('stok_masuk', [
        'bahan_id' => $ingredient->id,
        'user_id' => $manager->id,
        'jumlah' => 3.5,
        'tanggal' => '2026-11-19',
        'keterangan' => 'Pembelian bahan',
    ]);
    expect((float) $ingredient->fresh()->stok)->toBe(7.5);
    $this->assertDatabaseHas('menu', [
        'id' => $menu->id,
        'is_active' => true,
        'status' => 'tersedia',
    ]);
    $this->assertDatabaseHas('menu', [
        'id' => $menuNonaktifManual->id,
        'is_active' => false,
        'status' => 'tersedia',
    ]);
});

it('rejects invalid stock amounts and prevents non-managers from changing stock', function () {
    $manager = User::factory()->create(['role' => 'manajer']);
    $customer = User::factory()->create(['role' => 'pelanggan']);
    $ingredient = Bahan::create([
        'kode' => 'BHN-IN2',
        'nama' => 'Bahan Stok Tetap',
        'satuan' => 'g',
        'stok' => 10,
    ]);
    $payload = [
        'bahan_id' => $ingredient->id,
        'jumlah' => 0,
        'tanggal' => '2026-11-19',
    ];

    $this->actingAs($manager)
        ->from(route('stok.create'))
        ->post(route('stok.store'), $payload)
        ->assertInvalid('jumlah');

    $this->actingAs($customer)
        ->post(route('stok.store'), array_merge($payload, ['jumlah' => 1]))
        ->assertForbidden();

    $this->assertDatabaseCount('stok_masuk', 0);
    expect((float) $ingredient->fresh()->stok)->toBe(10.0);
});
