<?php

use App\Enums\Permission;
use App\Models\Branch;
use App\Models\User;
use App\Notifications\UserInvitation;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Notification::fake();
});

function usersAdmin(): User
{
    // Fixed name: the users list is sorted alphabetically.
    return userWithRole('owner', ['name' => 'Administración Sistema', 'email' => 'admin@clinica.pe', 'all_branches' => true]);
}

test('user routes require authentication and a verified e-mail', function () {
    foreach (['users.index', 'users.create', 'users.store', 'users.show', 'users.update', 'users.status.update', 'users.invitation.store'] as $name) {
        expect(Route::getRoutes()->getByName($name)->gatherMiddleware())->toContain('auth', 'verified');
    }

    $this->get(route('users.index'))->assertRedirect(route('login'));
});

test('staff members who are not administrators cannot access user management', function () {
    $staff = User::factory()->create();
    $other = User::factory()->create();

    $this->actingAs($staff)->get(route('users.index'))->assertForbidden();
    $this->actingAs($staff)->get(route('users.create'))->assertForbidden();
    $this->actingAs($staff)->get(route('users.show', $other))->assertForbidden();
    $this->actingAs($staff)->post(route('users.store'), ['name' => 'X', 'email' => 'x@ejemplo.com', 'branch_access' => 'all'])->assertForbidden();
    $this->actingAs($staff)->put(route('users.update', $other), ['name' => 'X', 'email' => $other->email, 'branch_access' => 'all'])->assertForbidden();
    $this->actingAs($staff)->patch(route('users.status.update', $other), ['is_active' => false])->assertForbidden();

    $this->actingAs($staff)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('auth.can.manageUsers', false));
});

test('an administrator invites a user with access to specific branches', function () {
    $admin = usersAdmin();
    [$central, $norte] = Branch::factory()->count(2)->create();

    $this->actingAs($admin)
        ->post(route('users.store'), [
            'name' => '  Ana   Torres ',
            'email' => 'Ana.Torres@Clinica.PE',
            'branch_access' => 'selected',
            'branch_ids' => [$central->id],
        ])
        ->assertSessionHasNoErrors();

    $user = User::where('email', 'ana.torres@clinica.pe')->firstOrFail();

    expect($user->name)->toBe('Ana Torres')
        ->and($user->is_active)->toBeTrue()
        ->and($user->all_branches)->toBeFalse()
        ->and($user->hasVerifiedEmail())->toBeFalse()
        ->and($user->created_by)->toBe($admin->id)
        ->and($user->branches()->pluck('branches.id')->all())->toBe([$central->id]);

    Notification::assertSentTo($user, UserInvitation::class);
    Notification::assertCount(1);
});

test('an invited user can be given access to every branch', function () {
    $this->actingAs(usersAdmin())
        ->post(route('users.store'), [
            'name' => 'Luis Pérez',
            'email' => 'luis@clinica.pe',
            'branch_access' => 'all',
            'branch_ids' => [999],
        ])
        ->assertSessionHasNoErrors();

    $user = User::where('email', 'luis@clinica.pe')->firstOrFail();

    expect($user->all_branches)->toBeTrue()
        ->and($user->branches()->count())->toBe(0);
});

test('invalid user data is rejected', function (array $payload, string $field) {
    User::factory()->create(['email' => 'repetido@clinica.pe']);
    $inactive = Branch::factory()->inactive()->create();

    $payload = array_map(fn ($value) => $value === 'INACTIVE' ? [$inactive->id] : $value, $payload);

    $this->actingAs(usersAdmin())
        ->post(route('users.store'), [
            'name' => 'Persona',
            'email' => 'nueva@clinica.pe',
            'branch_access' => 'selected',
            ...$payload,
        ])
        ->assertSessionHasErrors($field);
})->with([
    'duplicate e-mail regardless of case' => [['email' => 'REPETIDO@clinica.pe'], 'email'],
    'invalid e-mail' => [['email' => 'no-es-correo'], 'email'],
    'missing name' => [['name' => ''], 'name'],
    'invalid access type' => [['branch_access' => 'algunas'], 'branch_access'],
    'unknown branch' => [['branch_ids' => [999]], 'branch_ids.0'],
    'inactive branch' => [['branch_ids' => 'INACTIVE'], 'branch_ids.0'],
]);

test('an administrator updates the name and branch access of a user', function () {
    $user = User::factory()->withAllBranches()->create();
    $branch = Branch::factory()->create();

    $this->actingAs(usersAdmin())
        ->put(route('users.update', $user), [
            'name' => 'Nombre Nuevo',
            'email' => $user->email,
            'branch_access' => 'selected',
            'branch_ids' => [$branch->id],
        ])
        ->assertSessionHasNoErrors();

    $user->refresh();
    expect($user->name)->toBe('Nombre Nuevo')
        ->and($user->all_branches)->toBeFalse()
        ->and($user->branches()->pluck('branches.id')->all())->toBe([$branch->id])
        ->and($user->hasVerifiedEmail())->toBeTrue();

    Notification::assertNothingSent();
});

test('changing the e-mail of an active account requires verifying it again', function () {
    $user = User::factory()->create(['last_login_at' => now()->subDay()]);

    $this->actingAs(usersAdmin())
        ->put(route('users.update', $user), [
            'name' => $user->name,
            'email' => 'nuevo@clinica.pe',
            'branch_access' => 'all',
        ])
        ->assertSessionHasNoErrors();

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
    Notification::assertSentTo($user->fresh(), VerifyEmail::class);
});

test('changing the e-mail of a pending account sends a new invitation', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs(usersAdmin())
        ->put(route('users.update', $user), [
            'name' => $user->name,
            'email' => 'corregido@clinica.pe',
            'branch_access' => 'all',
        ])
        ->assertSessionHasNoErrors();

    Notification::assertSentTo($user->fresh(), UserInvitation::class);
});

test('deactivating a user ends their sessions and remember token', function () {
    $admin = usersAdmin();
    $user = User::factory()->create(['remember_token' => 'token-anterior']);
    DB::table('sessions')->insert([
        'id' => 'sesion-de-prueba',
        'user_id' => $user->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'pruebas',
        'payload' => base64_encode('x'),
        'last_activity' => now()->getTimestamp(),
    ]);

    $this->actingAs($admin)
        ->patch(route('users.status.update', $user), ['is_active' => false])
        ->assertSessionHasNoErrors();

    $user->refresh();
    expect($user->is_active)->toBeFalse()
        ->and($user->remember_token)->not->toBe('token-anterior')
        ->and(DB::table('sessions')->where('user_id', $user->id)->exists())->toBeFalse();

    $this->actingAs($admin)
        ->patch(route('users.status.update', $user), ['is_active' => true])
        ->assertSessionHasNoErrors();

    expect($user->fresh()->is_active)->toBeTrue();
});

test('administrators cannot deactivate their own account', function () {
    $admin = usersAdmin();

    $this->actingAs($admin)
        ->patch(route('users.status.update', $admin), ['is_active' => false])
        ->assertForbidden();

    expect($admin->fresh()->is_active)->toBeTrue();

    $this->actingAs($admin)
        ->get(route('users.show', $admin))
        ->assertInertia(fn (Assert $page) => $page
            ->where('user.is_self', true)
            ->where('canChangeStatus', false)
        );
});

test('invitations can be re-sent only while the account is pending', function () {
    $admin = usersAdmin();
    $pending = User::factory()->unverified()->create();
    $active = User::factory()->create();

    $this->actingAs($admin)
        ->post(route('users.invitation.store', $pending))
        ->assertSessionHasNoErrors();
    Notification::assertSentTo($pending, UserInvitation::class);

    $this->actingAs($admin)
        ->post(route('users.invitation.store', $active))
        ->assertForbidden();
});

test('the users list exposes account status without sensitive fields', function () {
    $admin = usersAdmin();
    $branch = Branch::factory()->create();
    $pending = User::factory()->unverified()->create(['name' => 'Persona Pendiente']);
    $pending->branches()->attach($branch);

    $this->actingAs($admin)
        ->get(route('users.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('users/index')
            ->has('users', 2)
            ->where('users.1.name', 'Persona Pendiente')
            ->where('users.1.pending_invitation', true)
            ->where('users.1.branches_count', 1)
            ->missing('users.1.password')
            ->missing('users.1.two_factor_secret')
        );
});

test('nobody changes an account that holds more permissions than they do (dominance)', function () {
    $generalAdmin = userWithRole('general_admin', ['all_branches' => true]);
    $owner = userWithRole('owner', ['email' => 'duena@clinica.pe']);
    userWithRole('owner'); // another owner: the last-owner rule is not what stops it

    $this->actingAs($generalAdmin)->get(route('users.show', $owner))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('canUpdate', false)
            ->where('canChangeStatus', false)
            ->where('canResendInvitation', false));

    // Changing the owner's e-mail would allow taking over the account.
    $this->actingAs($generalAdmin)
        ->put(route('users.update', $owner), ['name' => $owner->name, 'email' => 'atacante@ejemplo.com', 'branch_access' => 'all'])
        ->assertForbidden();
    $this->actingAs($generalAdmin)->patch(route('users.status.update', $owner), ['is_active' => false])->assertForbidden();

    $owner->forceFill(['email_verified_at' => null])->save();
    $this->actingAs($generalAdmin)->post(route('users.invitation.store', $owner))->assertForbidden();

    expect($owner->fresh()->email)->toBe('duena@clinica.pe')
        ->and($owner->fresh()->is_active)->toBeTrue();
});

test('an auditor sees staff accounts read-only', function () {
    $auditor = userWithRole('auditor');
    $other = User::factory()->create();

    $this->actingAs($auditor)->get(route('users.index'))->assertOk();
    $this->actingAs($auditor)->get(route('users.show', $other))
        ->assertInertia(fn (Assert $page) => $page
            ->component('users/form')
            ->where('canUpdate', false)
            ->where('canChangeStatus', false)
            ->where('canAssign', false));

    $this->actingAs($auditor)->get(route('users.create'))->assertForbidden();
    $this->actingAs($auditor)
        ->put(route('users.update', $other), ['name' => 'X', 'email' => $other->email, 'branch_access' => 'all'])
        ->assertForbidden();
});

test('the last active owner cannot be deactivated', function () {
    // An actor holding every permission (custom role), so only the
    // last-owner rule can stop it.
    $actor = userWithPermissions(Permission::cases());
    $owner = userWithRole('owner');

    $this->actingAs($actor)
        ->patch(route('users.status.update', $owner), ['is_active' => false])
        ->assertSessionHasErrors('is_active');

    expect($owner->fresh()->is_active)->toBeTrue();

    userWithRole('owner');

    $this->actingAs($actor)
        ->patch(route('users.status.update', $owner), ['is_active' => false])
        ->assertSessionHasNoErrors();

    expect($owner->fresh()->is_active)->toBeFalse();
});
