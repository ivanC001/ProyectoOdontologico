<?php

use App\Enums\AuditEvent;
use App\Enums\Permission;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

test('role routes require authentication and a verified e-mail', function () {
    foreach (['roles.index', 'roles.create', 'roles.store', 'roles.show', 'roles.update', 'roles.destroy'] as $name) {
        expect(Route::getRoutes()->getByName($name)->gatherMiddleware())->toContain('auth', 'verified');
    }

    $this->get(route('roles.index'))->assertRedirect(route('login'));
});

test('staff without roles.view cannot see roles', function () {
    $staff = userWithRole('dentist');
    $role = Role::query()->where('key', 'dentist')->firstOrFail();

    $this->actingAs($staff)->get(route('roles.index'))->assertForbidden();
    $this->actingAs($staff)->get(route('roles.show', $role))->assertForbidden();
    $this->actingAs($staff)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('auth.can.manageRoles', false)->where('auth.can.viewAudit', false));
});

test('the role list counts distinct users and marks predefined roles', function () {
    $owner = userWithRole('owner');
    [$central, $norte] = Branch::factory()->count(2)->create();
    $dentist = userWithRole('dentist', ['all_branches' => true], $central);
    assignRole($dentist, 'dentist', $norte);

    $this->actingAs($owner)->get(route('roles.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('roles/index')
            ->has('roles', 14)
            ->where('roles.0.key', 'owner')
            ->where('roles.0.is_owner', true)
            ->where('roles.0.users_count', 1)
            ->where('roles.0.permissions_count', count(Permission::cases()))
            ->where('roles.5.key', 'dentist')
            ->where('roles.5.users_count', 1)
            ->where('canCreate', true)
            ->where('auth.can.manageRoles', true));
});

test('an auditor sees roles read-only', function () {
    $auditor = userWithRole('auditor');
    $role = Role::query()->where('key', 'receptionist')->firstOrFail();

    $this->actingAs($auditor)->get(route('roles.index'))
        ->assertInertia(fn (Assert $page) => $page->where('canCreate', false));

    $this->actingAs($auditor)->get(route('roles.show', $role))
        ->assertInertia(fn (Assert $page) => $page
            ->component('roles/form')
            ->where('canUpdate', false)
            ->where('canDelete', false));

    $this->actingAs($auditor)->post(route('roles.store'), ['name' => 'X', 'permissions' => []])->assertForbidden();
    $this->actingAs($auditor)->put(route('roles.update', $role), ['permissions' => []])->assertForbidden();
});

test('the owner creates a custom role and the change is audited', function () {
    $owner = userWithRole('owner');

    $this->actingAs($owner)
        ->post(route('roles.store'), [
            'name' => '  Coordinación   de sede ',
            'description' => 'Apoyo administrativo.',
            'permissions' => ['users.view', 'branches.update'],
        ])
        ->assertSessionHasNoErrors();

    $role = Role::query()->where('name', 'Coordinación de sede')->firstOrFail();

    expect($role->key)->toBeNull()
        ->and($role->created_by)->toBe($owner->id)
        ->and(collect($role->permissionList())->map->value->sort()->values()->all())->toBe(['branches.update', 'users.view']);

    $log = AuditLog::query()->where('event', AuditEvent::RoleCreated)->firstOrFail();

    expect($log->actor_id)->toBe($owner->id)
        ->and($log->subject_type)->toBe('role')
        ->and($log->subject_id)->toBe($role->id)
        ->and($log->new_values['permissions'])->toBe(['users.view', 'branches.update']);
});

test('role creation is validated', function (array $payload, string $errorKey) {
    $owner = userWithRole('owner');
    Role::factory()->create(['name' => 'Existente']);

    $this->actingAs($owner)
        ->post(route('roles.store'), $payload + ['name' => 'Nuevo rol', 'permissions' => []])
        ->assertSessionHasErrors($errorKey);
})->with([
    'missing name' => [['name' => '   '], 'name'],
    'duplicate name regardless of case' => [['name' => 'EXISTENTE'], 'name'],
    'unknown permission' => [['permissions' => ['patients.delete']], 'permissions.0'],
]);

test('nobody grants a permission they do not hold globally', function () {
    // The general administrator lacks roles.manage, so they cannot create
    // roles at all; a custom role manager without audit.view cannot grant it.
    $manager = userWithPermissions([Permission::RolesView, Permission::RolesManage, Permission::UsersView]);

    $this->actingAs($manager)
        ->post(route('roles.store'), ['name' => 'Auditores', 'permissions' => ['audit.view']])
        ->assertSessionHasErrors('permissions');

    $this->actingAs(userWithRole('general_admin'))
        ->post(route('roles.store'), ['name' => 'Otro', 'permissions' => []])
        ->assertForbidden();

    expect(Role::query()->whereIn('name', ['Auditores', 'Otro'])->exists())->toBeFalse();
});

test('a permission held only for one branch cannot be granted', function () {
    $branch = Branch::factory()->create();
    $manager = userWithPermissions([Permission::RolesView, Permission::RolesManage]);
    assignRole($manager, 'branch_admin', $branch);
    $manager->forceFill(['all_branches' => true])->save();

    $this->actingAs($manager->fresh())
        ->post(route('roles.store'), ['name' => 'Sede', 'permissions' => ['branches.update']])
        ->assertSessionHasErrors('permissions');
});

test('updating a role audits the permission diff; predefined roles keep their name', function () {
    $owner = userWithRole('owner');
    // A predefined role that still has no permissions.
    $marketing = Role::query()->where('key', 'marketing')->firstOrFail();

    $this->actingAs($owner)
        ->put(route('roles.update', $marketing), [
            'name' => 'Otro nombre',
            'description' => 'Otra descripción',
            'permissions' => ['users.view'],
        ])
        ->assertSessionHasNoErrors();

    $marketing->refresh();

    expect($marketing->name)->toBe('Marketing')
        ->and(collect($marketing->permissionList())->map->value->all())->toBe(['users.view']);

    $log = AuditLog::query()->where('event', AuditEvent::RoleUpdated)->firstOrFail();

    expect($log->old_values)->toBe(['permissions' => []])
        ->and($log->new_values)->toBe(['permissions' => ['users.view']]);
});

test('the owner role is immutable', function () {
    $owner = userWithRole('owner');
    $role = Role::query()->where('key', 'owner')->firstOrFail();

    $this->actingAs($owner)->get(route('roles.show', $role))
        ->assertInertia(fn (Assert $page) => $page->where('canUpdate', false)->where('canDelete', false));

    $this->actingAs($owner)->put(route('roles.update', $role), ['permissions' => []])->assertForbidden();
    $this->actingAs($owner)->delete(route('roles.destroy', $role))->assertForbidden();

    expect($role->fresh()->permissionList())->toHaveCount(count(Permission::cases()));
});

test('nobody edits a role that grants more than they hold', function () {
    $manager = userWithPermissions([Permission::RolesView, Permission::RolesManage, Permission::UsersView]);
    $auditor = Role::query()->where('key', 'auditor')->with('permissions')->firstOrFail();
    $before = $auditor->permissionList();

    $this->actingAs($manager)->put(route('roles.update', $auditor), ['permissions' => ['users.view']])->assertForbidden();

    expect($auditor->fresh()->permissionList())->toBe($before);
});

test('a custom role without assignments is deleted; one in use or predefined is not', function () {
    $owner = userWithRole('owner');
    $unused = Role::factory()->withPermissions([Permission::UsersView])->create();
    $used = Role::factory()->create();
    User::factory()->create()->roleAssignments()->forceCreate(['role_id' => $used->id]);

    $this->actingAs($owner)->delete(route('roles.destroy', $used))->assertSessionHasErrors('role');
    $this->actingAs($owner)->delete(route('roles.destroy', Role::query()->where('key', 'dentist')->firstOrFail()))->assertForbidden();
    $this->actingAs($owner)->delete(route('roles.destroy', $unused))->assertRedirect(route('roles.index'));

    expect(Role::query()->find($unused->id))->toBeNull()
        ->and(Role::query()->find($used->id))->not->toBeNull()
        ->and(AuditLog::query()->where('event', AuditEvent::RoleDeleted)->value('old_values'))
        ->toMatchArray(['name' => $unused->name, 'permissions' => ['users.view']]);
});
