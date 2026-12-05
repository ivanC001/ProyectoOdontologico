<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

test('the application boots and the health check responds', function () {
    $this->get('/up')->assertOk();
});

test('unknown routes return a Spanish 404 page', function () {
    $this->get('/ruta-que-no-existe')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page
            ->component('error')
            ->where('status', 404)
        );
});

test('web responses include the baseline security headers', function () {
    $response = $this->get(route('home'));

    $response->assertHeader('X-Content-Type-Options', 'nosniff');
    $response->assertHeader('X-Frame-Options', 'DENY');
    $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    $response->assertHeader('Cross-Origin-Opener-Policy', 'same-origin');
    expect($response->headers->get('Permissions-Policy'))->toContain('camera=()');
});

test('every response carries a correlation id', function () {
    $first = $this->get(route('home'))->headers->get('X-Request-Id');
    $second = $this->get(route('home'))->headers->get('X-Request-Id');

    expect($first)->toBeString()->not->toBeEmpty()
        ->and($second)->not->toBe($first);
});

test('private routes require authentication', function (string $routeName) {
    $this->get(route($routeName))->assertRedirect(route('login'));
})->with([
    'dashboard',
    'profile.edit',
    'security.edit',
    'appearance.edit',
]);

test('the routes used by the navigation exist', function () {
    foreach (['home', 'login', 'logout', 'dashboard', 'profile.edit', 'security.edit', 'appearance.edit', 'password.request'] as $name) {
        expect(Route::has($name))->toBeTrue("Missing route [{$name}]");
    }
});

test('authenticated pages render with the shared regional settings', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/profile')
            ->where('regional.locale', 'es-PE')
            ->where('regional.timezone', 'America/Lima')
            ->where('regional.currency', 'PEN')
            ->where('regional.currencySymbol', 'S/')
        );
});
