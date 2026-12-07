<?php

use App\Enums\AuditEvent;
use App\Enums\Permission;

test('the catalog has the permissions of modules 04 to 07', function () {
    expect(array_map(fn (Permission $permission) => $permission->value, Permission::cases()))->toBe([
        'clinic.update',
        'branches.create', 'branches.update', 'branches.change_status',
        'users.view', 'users.manage', 'users.change_status',
        'roles.view', 'roles.manage', 'roles.assign',
        'audit.view',
        'staff.view', 'staff.manage',
        'staff.documents_view', 'staff.documents_manage',
        'staff.commissions_view', 'staff.commissions_manage',
        'resources.view', 'resources.manage',
        'patients.view', 'patients.manage', 'patients.merge',
    ]);
});

test('every permission has a Spanish label, description and module, and a valid stored format', function () {
    foreach (Permission::cases() as $permission) {
        expect($permission->value)->toMatch('/^[a-z][a-z_]*\.[a-z][a-z_]*$/')
            ->and($permission->label())->not->toBeEmpty()
            ->and($permission->description())->not->toBeEmpty()
            ->and($permission->module())->not->toBeEmpty();
    }
});

test('only editing a branch, staff, resources and patient (not merging) permissions can be granted per branch', function () {
    $scopable = array_values(array_filter(Permission::cases(), fn (Permission $permission) => $permission->isBranchScopable()));

    expect($scopable)->toBe([
        Permission::BranchesUpdate,
        Permission::StaffView, Permission::StaffManage,
        Permission::StaffDocumentsView, Permission::StaffDocumentsManage,
        Permission::StaffCommissionsView, Permission::StaffCommissionsManage,
        Permission::ResourcesView, Permission::ResourcesManage,
        Permission::PatientsView, Permission::PatientsManage,
    ]);
});

test('unknown stored values are ignored and duplicates removed', function () {
    expect(Permission::fromValues(['users.view', 'removed.permission', 'users.view', 'audit.view']))
        ->toBe([Permission::UsersView, Permission::AuditView]);
});

test('the catalog exposes plain data for the interface', function () {
    expect(Permission::catalog()[2])->toBe([
        'value' => 'branches.update',
        'label' => 'Editar sucursales',
        'description' => 'Datos y horario de atención. Asignado por sucursal, solo vale en esa sucursal.',
        'module' => 'Sucursales',
        'branchScopable' => true,
    ]);
});

test('every audit event has a Spanish label', function () {
    foreach (AuditEvent::cases() as $event) {
        expect($event->label())->not->toBeEmpty()
            ->and($event->value)->toMatch('/^[a-z]+\.[a-z_]+$/');
    }

    expect(AuditEvent::options())->toHaveCount(count(AuditEvent::cases()));
});
