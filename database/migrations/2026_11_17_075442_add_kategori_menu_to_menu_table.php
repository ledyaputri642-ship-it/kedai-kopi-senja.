<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kategori_menu', function (Blueprint $table) {
            $table->id();
            $table->string('kode_kategori', 20)->unique();
            $table->string('nama_kategori')->unique();
            $table->timestamps();
        });

        // These are the official Varian C master_kategori_menu.csv entries.
        DB::table('kategori_menu')->insert([
            [
                'kode_kategori' => 'DRINK',
                'nama_kategori' => 'Minuman',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'kode_kategori' => 'FOOD',
                'nama_kategori' => 'Makanan',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        Schema::table('menu', function (Blueprint $table) {
            $table->foreignId('kategori_menu_id')
                ->nullable()
                ->constrained('kategori_menu')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('menu', function (Blueprint $table) {
            $table->dropForeign(['kategori_menu_id']);
            $table->dropColumn('kategori_menu_id');
        });

        Schema::dropIfExists('kategori_menu');
    }
};
