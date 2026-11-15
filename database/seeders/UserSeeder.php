<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'pelanggan@kedaikopi.com'],
            [
                'name' => 'Pelanggan',
                'no_hp' => '081234567890',
                'password' => Hash::make('password123'),
                'role' => 'pelanggan',
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'kasir@kedaikopi.com'],
            [
                'name' => 'Kasir',
                'no_hp' => '081234567891',
                'password' => Hash::make('password123'),
                'role' => 'kasir',
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'manajer@kedaikopi.com'],
            [
                'name' => 'Manajer',
                'no_hp' => '081234567892',
                'password' => Hash::make('password123'),
                'role' => 'manajer',
                'is_active' => true,
            ]
        );
    }
}
