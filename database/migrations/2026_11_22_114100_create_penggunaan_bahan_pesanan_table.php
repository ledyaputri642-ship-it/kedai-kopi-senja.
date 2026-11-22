<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('penggunaan_bahan_pesanan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pesanan_id')
                ->constrained('pesanan')
                ->cascadeOnDelete();
            $table->foreignId('bahan_id')
                ->constrained('bahan')
                ->restrictOnDelete();
            $table->decimal('jumlah', 12, 2);
            $table->timestamps();
            $table->unique(['pesanan_id', 'bahan_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penggunaan_bahan_pesanan');
    }
};
