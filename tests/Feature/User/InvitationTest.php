<?php

use App\Actions\User\SendUserInvitation;
use App\Models\User;
use App\Notifications\UserInvitation;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia as Assert;

function invitedUser(): array
{
    $user = User::factory()->unverified()->create(['email' => 'invitada@clinica.pe']);
    $token = Password::broker('invitations')->createToken($user);

    return [$user, $token];
}

test('the invitation e-mail links to the acceptance page', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create();

    app(SendUserInvitation::class)->handle($user);

    Notification::assertSentTo($user, UserInvitation::class, function (UserInvitation $notification) use ($user) {
        $mail = $notification->toMail($user);

        return str_contains((string) $mail->actionUrl, '/invitacion/')
            && $mail->actionText === 'Crear mi contraseña'
            && str_contains(implode(' ', $mail->introLines), 'creó una cuenta para ti');
    });
});

test('the acceptance page renders for guests', function () {
    [, $token] = invitedUser();

    $this->get(route('invitation.show', ['token' => $token, 'email' => 'invitada@clinica.pe']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/accept-invitation')
            ->where('token', $token)
            ->where('email', 'invitada@clinica.pe')
        );
});

test('an invited user creates their password and the e-mail becomes verified', function () {
    [$user, $token] = invitedUser();

    $this->post(route('invitation.store'), [
        'token' => $token,
        'email' => 'invitada@clinica.pe',
        'password' => 'una-clave-segura-123',
        'password_confirmation' => 'una-clave-segura-123',
    ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('login'))
        ->assertSessionHas('status', 'Tu contraseña fue creada. Ya puedes iniciar sesión.');

    $user->refresh();
    expect(Hash::check('una-clave-segura-123', $user->password))->toBeTrue()
        ->and($user->hasVerifiedEmail())->toBeTrue();

    $this->post(route('login.store'), ['email' => 'invitada@clinica.pe', 'password' => 'una-clave-segura-123']);
    $this->assertAuthenticatedAs($user);
});

test('invalid and expired invitations are rejected', function () {
    [$user, $token] = invitedUser();

    $this->post(route('invitation.store'), [
        'token' => 'token-falso',
        'email' => 'invitada@clinica.pe',
        'password' => 'una-clave-segura-123',
        'password_confirmation' => 'una-clave-segura-123',
    ])->assertSessionHasErrors(['email' => 'El enlace de invitación no es válido o ha vencido. Solicita una nueva invitación a la administración.']);

    $this->travel(49)->hours();

    $this->post(route('invitation.store'), [
        'token' => $token,
        'email' => 'invitada@clinica.pe',
        'password' => 'una-clave-segura-123',
        'password_confirmation' => 'una-clave-segura-123',
    ])->assertSessionHasErrors('email');

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('a new invitation invalidates the previous link', function () {
    [$user, $oldToken] = invitedUser();
    Password::broker('invitations')->createToken($user);

    $this->post(route('invitation.store'), [
        'token' => $oldToken,
        'email' => 'invitada@clinica.pe',
        'password' => 'una-clave-segura-123',
        'password_confirmation' => 'una-clave-segura-123',
    ])->assertSessionHasErrors('email');
});

test('signed-in users cannot open invitation links', function () {
    [, $token] = invitedUser();

    $this->actingAs(User::factory()->create())
        ->get(route('invitation.show', ['token' => $token]))
        ->assertRedirect(route('dashboard'));
});

test('invitation acceptance is rate limited by IP', function () {
    foreach (range(1, 5) as $attempt) {
        $this->post(route('invitation.store'), ['token' => 'x', 'email' => "p{$attempt}@ejemplo.com", 'password' => 'una-clave-segura-123', 'password_confirmation' => 'una-clave-segura-123']);
    }

    $this->post(route('invitation.store'), ['token' => 'x', 'email' => 'otra@ejemplo.com', 'password' => 'una-clave-segura-123', 'password_confirmation' => 'una-clave-segura-123'])
        ->assertTooManyRequests();
});
