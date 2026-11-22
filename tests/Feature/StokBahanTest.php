<?php

use App\Models\Bahan;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Schema::dropIfExists('bahan');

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
});

it('opens the stock page from the manager sidebar and filters ingredient stock', function () {
    Bahan::create([
        'kode' => 'BHN-ST1',
        'nama' => 'Bahan Tersedia Uji',
        'satuan' => 'g',
        'stok' => 20,
        'stok_minimum' => 5,
        'harga_diperbarui' => '2026-11-20',
    ]);
    Bahan::create([
        'kode' => 'BHN-ST2',
        'nama' => 'Bahan Menipis Uji',
        'satuan' => 'g',
        'stok' => 3,
        'stok_minimum' => 5,
        'harga_diperbarui' => null,
    ]);
    Bahan::create([
        'kode' => 'BHN-ST3',
        'nama' => 'Bahan Habis Uji',
        'satuan' => 'g',
        'stok' => 0,
        'stok_minimum' => 5,
    ]);

    $manager = new User(['role' => 'manajer']);
    $this->actingAs($manager)
        ->get(route('stok-bahan.index'))
        ->assertOk()
        ->assertSee(route('stok-bahan.index'))
        ->assertSee(route('stok.create', ['bahan_id' => 2]));

    $this->get(route('bahan.index'))
        ->assertOk()
        ->assertSee('20 November 2026')
        ->assertSee('Belum diperbarui');

    $this->get(route('stok-bahan.index', ['status' => 'menipis']))
        ->assertOk()
        ->assertSee('Bahan Menipis Uji')
        ->assertDontSee('Bahan Tersedia Uji')
        ->assertDontSee('Bahan Habis Uji');

    $this->get(route('stok-bahan.index', ['status' => 'habis']))
        ->assertOk()
        ->assertSee('Bahan Habis Uji')
        ->assertDontSee('Bahan Menipis Uji');
});
