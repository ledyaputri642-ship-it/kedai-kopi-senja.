<?php

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Schema::dropIfExists('personal_access_tokens');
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

    Schema::create('personal_access_tokens', function (Blueprint $table) {
        $table->id();
        $table->morphs('tokenable');
        $table->text('name');
        $table->string('token', 64)->unique();
        $table->text('abilities')->nullable();
        $table->timestamp('last_used_at')->nullable();
        $table->timestamp('expires_at')->nullable()->index();
        $table->timestamps();
    });
});

it('logs in customers by phone and returns a hashed bearer token without credentials', function () {
    $user = User::create([
        'name' => 'Pelanggan API',
        'no_hp' => '081234567890',
        'password' => 'password-rahasia',
        'role' => 'pelanggan',
        'is_active' => true,
    ]);

    $response = $this->postJson('/api/pelanggan/login', [
        'no_hp' => '081234567890',
        'password' => 'password-rahasia',
    ]);

    $response->assertOk()
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonPath('user.id', $user->id)
        ->assertJsonPath('user.no_hp', '081234567890')
        ->assertJsonMissingPath('user.password');

    $token = $response->json('token');
    expect($token)->toBeString()->not->toBeEmpty();

    $tokenSecret = explode('|', $token, 2)[1];
    expect(DB::table('personal_access_tokens')->value('token'))
        ->toBe(hash('sha256', $tokenSecret));
});

it('returns 401 when the customer password is incorrect', function () {
    User::create([
        'name' => 'Pelanggan API',
        'no_hp' => '081234567890',
        'password' => 'password-benar',
        'role' => 'pelanggan',
    ]);

    $this->postJson('/api/pelanggan/login', [
        'no_hp' => '081234567890',
        'password' => 'password-salah',
    ])
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Nomor HP atau password salah.');

    $this->assertDatabaseCount('personal_access_tokens', 0);
});

it('returns 401 when the phone number is not registered', function () {
    $this->postJson('/api/pelanggan/login', [
        'no_hp' => '081234567890',
        'password' => 'password-rahasia',
    ])
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Nomor HP atau password salah.');

    $this->assertDatabaseCount('personal_access_tokens', 0);
});

it('returns 401 when the phone number belongs to a non-customer role', function () {
    User::create([
        'name' => 'Kasir API',
        'no_hp' => '081234567890',
        'password' => 'password-rahasia',
        'role' => 'kasir',
    ]);

    $this->postJson('/api/pelanggan/login', [
        'no_hp' => '081234567890',
        'password' => 'password-rahasia',
    ])
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Nomor HP atau password salah.');

    $this->assertDatabaseCount('personal_access_tokens', 0);
});

it('returns 401 when the customer account is inactive', function () {
    User::create([
        'name' => 'Pelanggan Nonaktif',
        'no_hp' => '081234567890',
        'password' => 'password-rahasia',
        'role' => 'pelanggan',
        'is_active' => false,
    ]);

    $this->postJson('/api/pelanggan/login', [
        'no_hp' => '081234567890',
        'password' => 'password-rahasia',
    ])->assertUnauthorized();

    $this->assertDatabaseCount('personal_access_tokens', 0);
});

it('revokes the current bearer token on logout', function () {
    $user = User::create([
        'name' => 'Pelanggan API',
        'no_hp' => '081234567890',
        'password' => 'password-rahasia',
        'role' => 'pelanggan',
    ]);
    $token = $user->createToken('customer-mobile', ['customer'])->plainTextToken;

    $this->withToken($token)
        ->postJson('/api/pelanggan/logout')
        ->assertOk()
        ->assertJsonPath('message', 'Logout berhasil.');

    $this->assertDatabaseCount('personal_access_tokens', 0);

    Auth::forgetGuards();

    $this->withToken($token)
        ->postJson('/api/pelanggan/logout')
        ->assertUnauthorized();
});
