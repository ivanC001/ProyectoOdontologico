<?php

use App\Enums\Permission;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

test('permissions are denied by default', function () {
    $user = User::factory()->create();

    foreach (Permission::cases() as $permission) {
        expect($user->hasPermission($permission))->toBeFalse();
    }

    expect($user->globalPermissions())->toBe([]);
});

test('a global assignment grants its permissions in every branch, also inactive ones', function () {
    $user = userWithRole('general_admin');
    $inactive = Branch::factory()->inactive()->create();

    expect($user->hasPermission(Permission::ClinicUpdate))->toBeTrue()
        ->and($user->hasPermission(Permission::BranchesUpdate, $inactive))->toBeTrue()
        ->and($user->hasPermission(Permission::RolesManage))->toBeFalse();
});

test('a branch assignment grants only branch-scopable permissions, only in that branch', function () {
    [$central, $norte] = Branch::factory()->count(2)->create();

    // Custom role with a global-only permission too: it must not apply.
    $user = userWithPermissions([Permission::BranchesUpdate, Permission::UsersView], branch: $central);
    $user->branches()->attach([$central->id, $norte->id]);

    expect($user->hasPermission(Permission::BranchesUpdate, $central))->toBeTrue()
        ->and($user->hasPermission(Permission::BranchesUpdate, $norte))->toBeFalse()
        ->and($user->hasPermission(Permission::BranchesUpdate))->toBeFalse()
        ->and($user->hasPermission(Permission::UsersView))->toBeFalse()
        ->and($user->hasPermission(Permission::UsersView, $central))->toBeFalse()
        ->and($user->globalPermissions())->toBe([])
        ->and($user->assignedPermissions())->toBe([Permission::BranchesUpdate, Permission::UsersView]);
});

test('a branch assignment stops applying when access is removed or the branch is deactivated', function () {
    $branch = Branch::factory()->create();
    $user = userWithRole('branch_admin', branch: $branch);
    $user->branches()->attach($branch);

    expect($user->hasPermission(Permission::BranchesUpdate, $branch))->toBeTrue();

    $user->branches()->detach($branch);
    expect($user->fresh()->hasPermission(Permission::BranchesUpdate, $branch))->toBeFalse();

    $user->forceFill(['all_branches' => true])->save();
    expect($user->fresh()->hasPermission(Permission::BranchesUpdate, $branch))->toBeTrue();

    $branch->forceFill(['is_active' => false])->save();
    expect($user->fresh()->hasPermission(Permission::BranchesUpdate, $branch->fresh()))->toBeFalse();
});

test('inactive or unverified accounts exercise no permission', function () {
    $inactive = userWithRole('owner', ['is_active' => false]);
    $unverified = userWithRole('owner', ['email_verified_at' => null]);

    expect($inactive->hasPermission(Permission::RolesManage))->toBeFalse()
        ->and($unverified->hasPermission(Permission::RolesManage))->toBeFalse()
        ->and($inactive->globalPermissions())->toBe([])
        // The assigned permissions still protect the account (dominance rule).
        ->and($unverified->assignedPermissions())->toHaveCount(count(Permission::cases()));
});

test('roles combine: the user holds the union of their permissions', function () {
    $user = userWithRole('auditor');
    assignRole($user, 'technical_admin');

    expect($user->hasPermission(Permission::AuditView))->toBeTrue()
        ->and($user->hasPermission(Permission::UsersChangeStatus))->toBeTrue()
        ->and($user->hasPermission(Permission::RolesAssign))->toBeFalse()
        ->and($user->hasGlobalPermissions([Permission::AuditView, Permission::UsersManage]))->toBeTrue()
        ->and($user->hasGlobalPermissions([Permission::AuditView, Permission::RolesAssign]))->toBeFalse();
});

test('there is no super-user bypass: undefined abilities are denied even to the owner', function () {
    $owner = userWithRole('owner');

    expect(Gate::forUser($owner)->allows('treat-patients'))->toBeFalse()
        ->and(Gate::forUser($owner)->allows('clinic.update'))->toBeFalse();
});

test('the transitional e-mail list no longer grants anything', function () {
    config(['system.admin_emails' => ['admin@clinica.pe']]);
    $user = User::factory()->create(['email' => 'admin@clinica.pe']);

    expect($user->hasPermission(Permission::ClinicUpdate))->toBeFalse()
        ->and($user->can('viewAny', User::class))->toBeFalse();
});
