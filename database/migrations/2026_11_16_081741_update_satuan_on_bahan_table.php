<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            ALTER TABLE bahan
            MODIFY satuan ENUM('kg', 'g', 'liter', 'ml', 'pcs')
            NOT NULL
        ");
    }

    public function down(): void
    {
        DB::statement("
            ALTER TABLE bahan
            MODIFY satuan ENUM('g', 'ml', 'pcs', 'liter')
            NOT NULL
        ");
    }
};