<?php

use App\Enums\Permission;
use App\Models\Branch;
use App\Models\Role;
use App\Models\RoleAssignment;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

test('the 14 internal roles of the specification exist, without the patient role', function () {
    expect(Role::query()->whereNotNull('key')->orderBy('id')->pluck('name', 'key')->all())->toBe([
        'owner' => 'Propietario',
        'general_admin' => 'Administrador general',
        'technical_admin' => 'Superadministrador técnico',
        'branch_admin' => 'Administrador de sede',
        'clinical_director' => 'Director clínico',
        'dentist' => 'Odontólogo',
        'specialist' => 'Especialista',
        'dental_assistant' => 'Asistente dental',
        'receptionist' => 'Recepcionista',
        'cashier' => 'Cajero',
        'accountant' => 'Contador',
        'storekeeper' => 'Almacenero',
        'marketing' => 'Marketing',
        'auditor' => 'Auditor',
    ]);
});

test('predefined roles get the approved module 04 permissions', function (string $key, array $expected) {
    $role = Role::query()->where('key', $key)->with('permissions')->firstOrFail();

    expect(collect($role->permissionList())->map->value->sort()->values()->all())
        ->toBe(collect($expected)->sort()->values()->all());
})->with([
    'owner: all' => ['owner', array_map(fn (Permission $permission) => $permission->value, Permission::cases())],
    'general administrator: all but managing roles' => ['general_admin', [
        'clinic.update', 'branches.create', 'branches.update', 'branches.change_status',
        'users.view', 'users.manage', 'users.change_status', 'roles.view', 'roles.assign', 'audit.view',
        'staff.view', 'staff.manage', 'staff.documents_view', 'staff.documents_manage',
        'staff.commissions_view', 'staff.commissions_manage',
        'resources.view', 'resources.manage',
        'patients.view', 'patients.manage', 'patients.merge',
    ]],
    'technical administrator: accounts, no role assignment, no staff, no resources, no patients' => ['technical_admin', [
        'users.view', 'users.manage', 'users.change_status', 'roles.view', 'audit.view',
    ]],
    'branch administrator: its branch, staff, rooms and patients, no commissions, no merging' => ['branch_admin', [
        'branches.update', 'staff.view', 'staff.manage', 'staff.documents_view', 'staff.documents_manage',
        'resources.view', 'resources.manage', 'patients.view', 'patients.manage',
    ]],
    'clinical director: views staff, rooms and patients (clinical permissions arrive later)' => ['clinical_director', ['staff.view', 'resources.view', 'patients.view']],
    'accountant: views staff and commissions' => ['accountant', ['staff.view', 'staff.commissions_view']],
    'auditor: read only' => ['auditor', ['audit.view', 'roles.view', 'users.view', 'staff.view', 'staff.commissions_view']],
    'dentist: consults patients (no clinical access implied)' => ['dentist', ['patients.view']],
    'specialist: consults patients' => ['specialist', ['patients.view']],
    'dental assistant: consults patients' => ['dental_assistant', ['patients.view']],
    'cashier: consults patients' => ['cashier', ['patients.view']],
    'receptionist: views rooms, registers and edits patients' => ['receptionist', ['resources.view', 'patients.view', 'patients.manage']],
    'storekeeper and marketing: none yet' => ['marketing', []],
]);

test('every stored permission belongs to the catalog', function () {
    $stored = DB::table('role_permissions')->distinct()->pluck('permission')->all();

    foreach ($stored as $value) {
        expect(Permission::tryFrom($value))->not->toBeNull("Unknown permission [{$value}]");
    }
});

test('role names are unique regardless of case and never blank', function () {
    expect(fn () => DB::transaction(fn () => DB::table('roles')->insert(['name' => 'propietario'])))
        ->toThrow(QueryException::class);

    expect(fn () => DB::transaction(fn () => DB::table('roles')->insert(['name' => '   '])))
        ->toThrow(QueryException::class);

    expect(fn () => DB::transaction(fn () => DB::table('roles')->insert(['name' => 'Rol válido', 'key' => 'Mayúsculas'])))
        ->toThrow(QueryException::class);
});

test('stored permissions must follow the module.action format', function () {
    $role = Role::factory()->create();

    expect(fn () => DB::transaction(fn () => DB::table('role_permissions')->insert(['role_id' => $role->id, 'permission' => 'sin formato'])))
        ->toThrow(QueryException::class);
});

test('the same role cannot be assigned twice with the same scope, including globally', function () {
    $user = User::factory()->create();
    $branch = Branch::factory()->main()->create();
    $roleId = Role::query()->where('key', 'dentist')->value('id');

    $insert = fn (?int $branchId) => DB::transaction(fn () => DB::table('role_assignments')->insert([
        'user_id' => $user->id, 'role_id' => $roleId, 'branch_id' => $branchId,
    ]));

    $insert(null);
    $insert($branch->id);

    expect(fn () => $insert(null))->toThrow(QueryException::class)
        ->and(fn () => $insert($branch->id))->toThrow(QueryException::class)
        ->and(RoleAssignment::query()->count())->toBe(2);
});

test('a role with assignments cannot be deleted from the database', function () {
    $user = userWithRole('dentist');
    $role = Role::query()->where('key', 'dentist')->firstOrFail();

    expect(fn () => DB::transaction(fn () => $role->delete()))->toThrow(QueryException::class)
        ->and($user->roleAssignments()->count())->toBe(1);
});
