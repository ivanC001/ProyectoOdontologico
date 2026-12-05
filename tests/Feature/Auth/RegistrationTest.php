<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

/*
| Public registration of administrative users is disabled. Accounts are
| created by authorized operators (php artisan app:create-user).
*/

test('the registration feature is disabled', function () {
    expect(Features::enabled(Features::registration()))->toBeFalse();
    expect(Route::has('register'))->toBeFalse();
    expect(Route::has('register.store'))->toBeFalse();
});

test('the registration screen does not exist', function () {
    $this->get('/register')->assertNotFound();
});

test('users cannot self register', function () {
    $this->post('/register', [
        'name' => 'Usuario Prueba',
        'email' => 'prueba@ejemplo.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertNotFound();

    $this->assertGuest();
    expect(User::where('email', 'prueba@ejemplo.com')->exists())->toBeFalse();
});
