<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Schema::dropIfExists('password_reset_tokens');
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

    Schema::create('password_reset_tokens', function (Blueprint $table) {
        $table->string('email')->primary();
        $table->string('token');
        $table->timestamp('created_at')->nullable();
    });
});

it('sends password reset notifications only for customer accounts', function () {
    $customer = User::factory()->create(['role' => 'pelanggan']);
    $manager = User::factory()->create(['role' => 'manajer']);
    Notification::fake();

    $this->get(route('login'))
        ->assertOk()
        ->assertSee(route('password.request'));

    $this->actingAs($customer)
        ->from(route('password.request'))
        ->post(route('password.email'), ['email' => $customer->email])
        ->assertRedirect(route('password.request'))
        ->assertSessionHas('status');

    $this->post(route('password.email'), ['email' => $manager->email])
        ->assertRedirect()
        ->assertSessionHas('status');

    Notification::assertSentTo($customer, ResetPassword::class);
    Notification::assertNotSentTo($manager, ResetPassword::class);
});

it('resets a customer password with a valid token', function () {
    $customer = User::factory()->create(['role' => 'pelanggan']);
    $token = Password::createToken($customer);

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $customer->email,
        'password' => 'new-password-123',
        'password_confirmation' => 'new-password-123',
    ])->assertRedirect(route('login'))
        ->assertSessionHas('success');

    expect(Hash::check('new-password-123', $customer->fresh()->password))->toBeTrue();
    $this->assertDatabaseMissing('password_reset_tokens', [
        'email' => $customer->email,
    ]);
});

it('does not reset passwords for non-customer accounts', function () {
    $manager = User::factory()->create(['role' => 'manajer']);
    $token = Password::createToken($manager);
    $passwordLama = $manager->password;

    $this->from(route('password.reset', [
        'token' => $token,
        'email' => $manager->email,
    ]))
        ->post(route('password.update'), [
            'token' => $token,
            'email' => $manager->email,
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])
        ->assertRedirect()
        ->assertSessionHasErrors('email');

    expect($manager->fresh()->password)->toBe($passwordLama);
});
