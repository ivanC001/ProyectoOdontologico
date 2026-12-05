<?php

use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

test('the application is configured for Peru', function () {
    expect(config('app.locale'))->toBe('es')
        ->and(config('app.timezone'))->toBe('UTC')
        ->and(config('regional.country_code'))->toBe('PE')
        ->and(config('regional.display_locale'))->toBe('es-PE')
        ->and(config('regional.display_timezone'))->toBe('America/Lima')
        ->and(config('regional.currency'))->toBe('PEN')
        ->and(config('regional.currency_symbol'))->toBe('S/')
        ->and(config('regional.date_format'))->toBe('dd/MM/yyyy')
        ->and(config('regional.time_format'))->toBe('HH:mm');
});

test('validation messages are shown in Spanish', function () {
    $this->post(route('login.store'), ['email' => '', 'password' => ''])
        ->assertSessionHasErrors([
            'email' => 'El campo correo electrónico es obligatorio.',
            'password' => 'El campo contraseña es obligatorio.',
        ]);
});

test('failed logins show a generic Spanish message', function () {
    $this->post(route('login.store'), [
        'email' => 'nadie@ejemplo.com',
        'password' => 'incorrecta',
    ])->assertSessionHasErrors([
        'email' => 'Estas credenciales no coinciden con nuestros registros.',
    ]);
});

test('relative dates are rendered in Spanish', function () {
    expect(Date::now()->subDays(2)->diffForHumans())->toBe('hace 2 días');
});

test('the database session stores instants in UTC', function () {
    expect(DB::selectOne('show timezone')->TimeZone)->toBe('UTC');
});
