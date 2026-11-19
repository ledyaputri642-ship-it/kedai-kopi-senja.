<?php

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Schema::dropIfExists('pesanan');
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

    Schema::create('pesanan', function (Blueprint $table) {
        $table->id();
        $table->string('nomor_pesanan')->nullable();
        $table->unsignedBigInteger('user_id')->nullable();
        $table->integer('nomor_meja')->default(1);
        $table->string('status')->default('baru');
        $table->decimal('total', 12, 2)->default(0);
        $table->timestamps();
    });
});

it('shows a shared login page', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Silakan masuk dengan akun Anda')
        ->assertSee(route('login.store'));
});

it('authenticates and redirects users according to their stored role', function (string $role, string $dashboardRoute) {
    $user = User::factory()->create(['role' => $role]);

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route($dashboardRoute));

    $this->assertAuthenticatedAs($user);
})->with([
    'manager' => ['manajer', 'dashboard.manajer'],
    'cashier' => ['kasir', 'dashboard.kasir'],
    'customer' => ['pelanggan', 'dashboard.pelanggan'],
]);

it('does not allow a submitted role to override the stored role', function () {
    $user = User::factory()->create(['role' => 'pelanggan']);

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
        'role' => 'manajer',
    ])->assertRedirect(route('dashboard.pelanggan'));

    $this->assertAuthenticatedAs($user);
});

it('rejects invalid credentials', function () {
    $user = User::factory()->create(['role' => 'manajer']);

    $this->from(route('login'))
        ->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('validates required login fields', function () {
    $this->from(route('login'))
        ->post(route('login.store'), [])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['email', 'password']);

    $this->assertGuest();
});

it('allows each role to access only its dashboard and manager routes stay protected', function (string $role, string $dashboardRoute, array $forbiddenRoutes) {
    $user = User::factory()->create(['role' => $role]);

    $dashboardResponse = $this->actingAs($user)
        ->get(route($dashboardRoute))
        ->assertOk();

    if ($role === 'manajer') {
        $dashboardResponse->assertSee('Penjualan Selesai Hari Ini');
    }

    foreach ($forbiddenRoutes as $routeName) {
        $this->get(route($routeName))->assertForbidden();
    }

    if ($role !== 'manajer') {
        $this->get(route('data-menu.index'))->assertForbidden();
    }
})->with([
    'manager' => ['manajer', 'dashboard.manajer', ['dashboard.kasir', 'dashboard.pelanggan']],
    'cashier' => ['kasir', 'dashboard.kasir', ['dashboard.manajer', 'dashboard.pelanggan']],
    'customer' => ['pelanggan', 'dashboard.pelanggan', ['dashboard.manajer', 'dashboard.kasir']],
]);

it('redirects guests to the login page for protected routes', function () {
    $this->get(route('dashboard.manajer'))
        ->assertRedirect(route('login'));

    $this->get(route('data-menu.index'))
        ->assertRedirect(route('login'));
});

it('logs out securely and prevents further access to protected routes', function () {
    $user = User::factory()->create(['role' => 'kasir']);

    $this->actingAs($user)
        ->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();

    $this->get(route('dashboard.kasir'))
        ->assertRedirect(route('login'));
});
