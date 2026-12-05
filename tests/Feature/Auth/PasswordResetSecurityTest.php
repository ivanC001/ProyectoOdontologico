<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

const GENERIC_RESET_MESSAGE = 'Si el correo está registrado, recibirás un enlace para restablecer tu contraseña.';

test('the response is identical for registered and unknown e-mails', function () {
    Notification::fake();

    $user = User::factory()->create();

    $known = $this->from(route('password.request'))
        ->post(route('password.email'), ['email' => $user->email]);

    $unknown = $this->from(route('password.request'))
        ->post(route('password.email'), ['email' => 'no-existe@ejemplo.com']);

    foreach ([$known, $unknown] as $response) {
        $response->assertRedirect(route('password.request'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', GENERIC_RESET_MESSAGE);
    }

    Notification::assertSentTo($user, ResetPassword::class);
    Notification::assertCount(1);
});

test('reset link requests are rate limited by IP', function () {
    Notification::fake();

    foreach (range(1, 5) as $attempt) {
        $this->post(route('password.email'), ['email' => "persona{$attempt}@ejemplo.com"])
            ->assertRedirect();
    }

    $this->post(route('password.email'), ['email' => 'otra@ejemplo.com'])
        ->assertTooManyRequests();
});

test('password reset submissions are rate limited by IP', function () {
    foreach (range(1, 5) as $attempt) {
        $this->post(route('password.update'), [
            'token' => 'token-invalido',
            'email' => 'persona@ejemplo.com',
            'password' => 'nueva-clave-123',
            'password_confirmation' => 'nueva-clave-123',
        ]);
    }

    $this->post(route('password.update'), [
        'token' => 'token-invalido',
        'email' => 'persona@ejemplo.com',
        'password' => 'nueva-clave-123',
        'password_confirmation' => 'nueva-clave-123',
    ])->assertTooManyRequests();
});
