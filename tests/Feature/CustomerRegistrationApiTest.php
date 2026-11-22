<?php

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Schema::dropIfExists('users');

    Schema::create('users', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('email')->nullable()->unique();
        $table->timestamp('email_verified_at')->nullable();
        $table->string('password');
        $table->rememberToken();
        $table->string('no_hp', 20)->nullable()->unique();
        $table->string('role')->default('pelanggan');
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });
});

it('registers a mobile customer with a unique phone and a hashed password', function () {
    $response = $this->postJson('/api/pelanggan/registrasi', [
        'name' => 'Pelanggan API',
        'no_hp' => '081234567890',
        'password' => 'rahasia123',
        'role' => 'manajer',
        'is_active' => false,
    ]);

    $response->assertCreated()
        ->assertJsonPath('message', 'Akun pelanggan berhasil didaftarkan.')
        ->assertJsonPath('data.name', 'Pelanggan API')
        ->assertJsonPath('data.no_hp', '081234567890')
        ->assertJsonPath('data.role', 'pelanggan')
        ->assertJsonMissingPath('data.password');

    $this->assertDatabaseHas('users', [
        'id' => $response->json('data.id'),
        'name' => 'Pelanggan API',
        'email' => null,
        'no_hp' => '081234567890',
        'role' => 'pelanggan',
        'is_active' => true,
    ]);

    $user = User::findOrFail($response->json('data.id'));
    expect(Hash::check('rahasia123', $user->password))->toBeTrue();
});

it('returns 422 when the phone number is already registered', function () {
    User::create([
        'name' => 'Pelanggan Lama',
        'no_hp' => '081234567890',
        'password' => 'rahasia123',
        'role' => 'pelanggan',
    ]);

    $this->postJson('/api/pelanggan/registrasi', [
        'name' => 'Pelanggan Baru',
        'no_hp' => '081234567890',
        'password' => 'rahasia123',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('no_hp');

    $this->assertDatabaseCount('users', 1);
});

it('returns 422 when the registration password is shorter than eight characters', function () {
    $this->postJson('/api/pelanggan/registrasi', [
        'name' => 'Pelanggan API',
        'no_hp' => '081234567890',
        'password' => 'singkat',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('password');

    $this->assertDatabaseCount('users', 0);
});

it('rejects a duplicate phone number through web registration', function () {
    User::create([
        'name' => 'Pelanggan Lama',
        'email' => 'lama@example.test',
        'no_hp' => '081234567890',
        'password' => 'rahasia123',
        'role' => 'pelanggan',
    ]);

    $this->from(route('register'))
        ->post(route('register.store'), [
            'name' => 'Pelanggan Baru',
            'email' => 'baru@example.test',
            'no_hp' => '081234567890',
            'password' => 'rahasia456',
            'password_confirmation' => 'rahasia456',
        ])
        ->assertRedirect(route('register'))
        ->assertSessionHasErrors('no_hp');

    $this->assertDatabaseCount('users', 1);
});
