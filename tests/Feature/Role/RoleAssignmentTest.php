<?php

use App\Enums\AuditEvent;
use App\Enums\Permission;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Role;
use App\Models\RoleAssignment;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

function roleId(string $key): int
{
    return Role::query()->where('key', $key)->valueOrFail('id');
}

test('assignment routes require authentication and a verified e-mail', function () {
    foreach (['users.roles.store', 'users.roles.destroy'] as $name) {
        expect(Route::getRoutes()->getByName($name)->gatherMiddleware())->toContain('auth', 'verified');
    }
});

test('the owner assigns a role globally and the assignment is audited', function () {
    $owner = userWithRole('owner');
    $user = User::factory()->create();

    $this->actingAs($owner)
        ->post(route('users.roles.store', $user), ['role_id' => roleId('auditor')])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('users.show', $user));

    $assignment = $user->roleAssignments()->firstOrFail();

    expect($assignment->branch_id)->toBeNull()
        ->and($assignment->assigned_by)->toBe($owner->id)
        ->and($user->fresh()->hasPermission(Permission::AuditView))->toBeTrue();

    $log = AuditLog::query()->where('event', AuditEvent::RoleAssigned)->firstOrFail();

    expect($log->subject_type)->toBe('user')
        ->and($log->subject_id)->toBe($user->id)
        ->and($log->branch_id)->toBeNull()
        ->and($log->new_values)->toMatchArray(['role' => 'Auditor', 'scope' => 'global']);
});

test('a role is assigned for a branch the account can access', function () {
    $owner = userWithRole('owner');
    [$central, $norte] = Branch::factory()->count(2)->create();
    $user = User::factory()->create();
    $user->branches()->attach($central);

    $this->actingAs($owner)
        ->post(route('users.roles.store', $user), ['role_id' => roleId('branch_admin'), 'branch_id' => $central->id])
        ->assertSessionHasNoErrors();

    $this->actingAs($owner)
        ->post(route('users.roles.store', $user), ['role_id' => roleId('branch_admin'), 'branch_id' => $norte->id])
        ->assertSessionHasErrors('branch_id');

    expect($user->fresh()->hasPermission(Permission::BranchesUpdate, $central))->toBeTrue()
        ->and(AuditLog::query()->where('event', AuditEvent::RoleAssigned)->value('branch_id'))->toBe($central->id);
});

test('assignments are validated', function (Closure $payload, string $errorKey) {
    $owner = userWithRole('owner');
    $inactive = Branch::factory()->inactive()->create();
    $user = userWithRole('dentist', ['all_branches' => true]);

    $this->actingAs($owner)
        ->post(route('users.roles.store', $user), $payload($inactive))
        ->assertSessionHasErrors($errorKey);
})->with([
    'missing role' => [fn () => [], 'role_id'],
    'unknown role' => [fn () => ['role_id' => 999999], 'role_id'],
    'inactive branch' => [fn (Branch $inactive) => ['role_id' => roleId('dentist'), 'branch_id' => $inactive->id], 'branch_id'],
    'duplicate role with the same scope' => [fn () => ['role_id' => roleId('dentist')], 'role_id'],
]);

test('nobody changes their own roles', function () {
    $owner = userWithRole('owner');
    $assignment = $owner->roleAssignments()->firstOrFail();

    $this->actingAs($owner)->post(route('users.roles.store', $owner), ['role_id' => roleId('auditor')])->assertForbidden();
    $this->actingAs($owner)->delete(route('users.roles.destroy', [$owner, $assignment]))->assertForbidden();

    expect($owner->roleAssignments()->count())->toBe(1);
});

test('nobody assigns or revokes a role that grants more than they hold', function () {
    $generalAdmin = userWithRole('general_admin');
    $user = User::factory()->create();
    $owner = userWithRole('owner');
    userWithRole('owner'); // a second owner, so the last-owner rule is not what stops it

    // Owner has roles.manage, which the general administrator lacks.
    $this->actingAs($generalAdmin)->post(route('users.roles.store', $user), ['role_id' => roleId('owner')])->assertForbidden();
    $this->actingAs($generalAdmin)
        ->delete(route('users.roles.destroy', [$owner, $owner->roleAssignments()->firstOrFail()]))
        ->assertForbidden();

    // Lesser roles are fine.
    $this->actingAs($generalAdmin)->post(route('users.roles.store', $user), ['role_id' => roleId('auditor')])->assertSessionHasNoErrors();

    expect($user->roleAssignments()->count())->toBe(1)
        ->and($owner->roleAssignments()->count())->toBe(1);
});

test('the technical administrator cannot assign roles at all', function () {
    $technical = userWithRole('technical_admin');
    $user = User::factory()->create();

    $this->actingAs($technical)->post(route('users.roles.store', $user), ['role_id' => roleId('dentist')])->assertForbidden();
});

test('the last active owner keeps the role, even against an actor holding every permission', function () {
    // Only someone holding all of the owner's permissions could revoke it:
    // for example a custom role with the whole catalog.
    $actor = userWithPermissions(Permission::cases());
    $owner = userWithRole('owner');
    userWithRole('owner', ['is_active' => false]);            // does not count
    userWithRole('owner', ['email_verified_at' => null]);     // does not count
    $assignment = $owner->roleAssignments()->firstOrFail();

    $this->actingAs($actor)
        ->delete(route('users.roles.destroy', [$owner, $assignment]))
        ->assertSessionHasErrors('role');

    expect(RoleAssignment::query()->find($assignment->id))->not->toBeNull();

    // With a second active owner, the revocation goes through.
    userWithRole('owner');

    $this->actingAs($actor)
        ->delete(route('users.roles.destroy', [$owner, $assignment]))
        ->assertSessionHasNoErrors();

    expect(RoleAssignment::query()->find($assignment->id))->toBeNull();
});

test('another user\'s assignment id returns 404 (scoped binding)', function () {
    $owner = userWithRole('owner');
    $user = User::factory()->create();
    $other = userWithRole('dentist');

    $this->actingAs($owner)
        ->delete(route('users.roles.destroy', [$user, $other->roleAssignments()->firstOrFail()]))
        ->assertNotFound();

    expect($other->roleAssignments()->count())->toBe(1);
});

test('a pending account can receive roles, without effect until it is verified', function () {
    $owner = userWithRole('owner');
    $pending = User::factory()->unverified()->create();

    $this->actingAs($owner)->post(route('users.roles.store', $pending), ['role_id' => roleId('auditor')])->assertSessionHasNoErrors();

    $this->actingAs($owner)->get(route('users.show', $pending))
        ->assertInertia(fn (Assert $page) => $page
            ->where('roleAssignments.0.role.key', 'auditor')
            ->where('roleAssignments.0.effective', false));
});

test('revoking a role is audited with the affected branch', function () {
    $owner = userWithRole('owner');
    $branch = Branch::factory()->create();
    $user = userWithRole('branch_admin', ['all_branches' => true], $branch);
    $assignment = $user->roleAssignments()->firstOrFail();

    $this->actingAs($owner)->delete(route('users.roles.destroy', [$user, $assignment]))->assertSessionHasNoErrors();

    expect(RoleAssignment::query()->find($assignment->id))->toBeNull();

    $log = AuditLog::query()->where('event', AuditEvent::RoleRevoked)->firstOrFail();

    expect($log->branch_id)->toBe($branch->id)
        ->and($log->old_values)->toMatchArray(['role' => 'Administrador de sede', 'scope' => 'branch']);
});

test('the user detail page offers only the roles the viewer may grant', function () {
    $generalAdmin = userWithRole('general_admin');
    $branch = Branch::factory()->create();
    $user = User::factory()->create();
    $user->branches()->attach($branch);

    $this->actingAs($generalAdmin)->get(route('users.show', $user))
        ->assertInertia(fn (Assert $page) => $page
            ->where('canAssign', true)
            ->where('assignableRoles', fn ($roles) => collect($roles)->pluck('key')->doesntContain('owner')
                && collect($roles)->pluck('key')->contains('general_admin')
                && collect($roles)->firstWhere('key', 'branch_admin')['hasBranchScopablePermissions'] === true
                && collect($roles)->firstWhere('key', 'marketing')['hasBranchScopablePermissions'] === false)
            ->has('assignmentBranches', 1)
            ->where('assignmentBranches.0.id', $branch->id));

    $this->actingAs($generalAdmin)->get(route('users.show', $generalAdmin))
        ->assertInertia(fn (Assert $page) => $page->where('canAssign', false)->where('assignableRoles', []));
});
