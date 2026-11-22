<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $hasDuplicatePhoneNumbers = DB::table('users')
            ->select('no_hp')
            ->whereNotNull('no_hp')
            ->groupBy('no_hp')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasDuplicatePhoneNumbers) {
            throw new RuntimeException('Resolve duplicate user phone numbers before adding the unique index.');
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->unique('no_hp');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('users')->whereNull('email')->exists()) {
            throw new RuntimeException('Restore email addresses before rolling back customer API registration.');
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['no_hp']);
            $table->string('email')->nullable(false)->change();
        });
    }
};
