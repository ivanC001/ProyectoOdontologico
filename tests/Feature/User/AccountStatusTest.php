<?php

use App\Http\Middleware\EnsureUserIsActive;
use App\Models\User;

test('a deactivated account cannot sign in, even with the right password', function () {
    User::factory()->inactive()->create(['email' => 'inactiva@clinica.pe']);

    $this->post(route('login.store'), ['email' => 'inactiva@clinica.pe', 'password' => 'password'])
        ->assertSessionHasErrors(['email' => EnsureUserIsActive::MESSAGE]);

    $this->assertGuest();
});

test('a wrong password for a deactivated account shows the generic message', function () {
    User::factory()->inactive()->create(['email' => 'inactiva@clinica.pe']);

    $this->post(route('login.store'), ['email' => 'inactiva@clinica.pe', 'password' => 'incorrecta'])
        ->assertSessionHasErrors(['email' => 'Estas credenciales no coinciden con nuestros registros.']);
});

test('an open session ends on the next request once the account is deactivated', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('dashboard'))->assertOk();

    $user->forceFill(['is_active' => false])->save();

    $this->actingAs($user->fresh())
        ->get(route('dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['email' => EnsureUserIsActive::MESSAGE]);

    $this->assertGuest();
});

test('the last sign-in is recorded without touching updated_at', function () {
    $user = User::factory()->create(['email' => 'activa@clinica.pe', 'updated_at' => now()->subWeek()]);
    $updatedAt = $user->updated_at->toIso8601String();

    $this->post(route('login.store'), ['email' => 'activa@clinica.pe', 'password' => 'password']);

    $user->refresh();
    expect($user->last_login_at)->not->toBeNull()
        ->and($user->updated_at->toIso8601String())->toBe($updatedAt);
});
