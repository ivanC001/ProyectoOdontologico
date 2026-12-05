<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('an authorized operator can create a verified user interactively', function () {
    $this->artisan('app:create-user')
        ->expectsQuestion('Nombre completo', 'Ana Torres')
        ->expectsQuestion('Correo electrónico', 'Ana.Torres@Clinica.PE')
        ->expectsQuestion('Contraseña', 'una-clave-segura-123')
        ->expectsQuestion('Confirmar contraseña', 'una-clave-segura-123')
        ->assertSuccessful();

    $user = User::where('email', 'ana.torres@clinica.pe')->first();

    expect($user)->not->toBeNull()
        ->and($user->name)->toBe('Ana Torres')
        ->and($user->hasVerifiedEmail())->toBeTrue()
        ->and($user->all_branches)->toBeTrue()
        ->and(Hash::check('una-clave-segura-123', $user->password))->toBeTrue();
});

test('the user can be created without verifying the e-mail', function () {
    $this->artisan('app:create-user', ['--unverified' => true])
        ->expectsQuestion('Nombre completo', 'Luis Pérez')
        ->expectsQuestion('Correo electrónico', 'luis@clinica.pe')
        ->expectsQuestion('Contraseña', 'una-clave-segura-123')
        ->expectsQuestion('Confirmar contraseña', 'una-clave-segura-123')
        ->assertSuccessful();

    expect(User::where('email', 'luis@clinica.pe')->first()->hasVerifiedEmail())->toBeFalse();
});

test('invalid data is rejected and no user is created', function () {
    User::factory()->create(['email' => 'repetido@clinica.pe']);

    $this->artisan('app:create-user')
        ->expectsQuestion('Nombre completo', 'Otra Persona')
        ->expectsQuestion('Correo electrónico', 'REPETIDO@clinica.pe')
        ->expectsQuestion('Contraseña', 'una-clave-segura-123')
        ->expectsQuestion('Confirmar contraseña', 'otra-clave-distinta')
        ->assertFailed();

    expect(User::count())->toBe(1);
});
