<?php

use App\Enums\AuditEvent;
use App\Enums\Permission;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\User;

test('the first owner is appointed from the console and audited without an actor', function () {
    $user = User::factory()->create(['email' => 'ana@clinica.pe']);

    $this->artisan('app:assign-role', ['email' => 'ANA@clinica.pe', 'role' => 'owner'])
        ->expectsOutputToContain('Rol Propietario asignado a ana@clinica.pe en todas las sucursales.')
        ->assertSuccessful();

    expect($user->fresh()->hasPermission(Permission::RolesManage))->toBeTrue();

    expect(AuditLog::query()->where('event', AuditEvent::RoleAssigned)->firstOrFail())
        ->actor_id->toBeNull()
        ->subject_id->toBe($user->id);
});

test('a role can be assigned for one accessible branch by its code', function () {
    $branch = Branch::factory()->create(['code' => 'CEN']);
    $user = User::factory()->create();
    $user->branches()->attach($branch);

    $this->artisan('app:assign-role', ['email' => $user->email, 'role' => 'branch_admin', '--branch' => 'cen'])->assertSuccessful();

    expect($user->fresh()->hasPermission(Permission::BranchesUpdate, $branch))->toBeTrue();
});

test('unknown accounts, roles or branches fail without changes', function (array $arguments) {
    $user = User::factory()->create(['email' => 'ana@clinica.pe']);
    Branch::factory()->create(['code' => 'NOR']);

    $this->artisan('app:assign-role', $arguments)->assertFailed();

    expect($user->roleAssignments()->count())->toBe(0);
})->with([
    'unknown e-mail' => [['email' => 'nadie@clinica.pe', 'role' => 'owner']],
    'unknown role' => [['email' => 'ana@clinica.pe', 'role' => 'superman']],
    'branch without access' => [['email' => 'ana@clinica.pe', 'role' => 'branch_admin', '--branch' => 'NOR']],
]);

test('an existing assignment is reported and not duplicated', function () {
    $user = userWithRole('owner');

    $this->artisan('app:assign-role', ['email' => $user->email, 'role' => 'owner'])
        ->expectsOutputToContain('ya tiene el rol Propietario')
        ->assertSuccessful();

    expect($user->roleAssignments()->count())->toBe(1);
});

test('production asks for confirmation', function () {
    $user = User::factory()->create();
    app()->detectEnvironment(fn () => 'production');

    $this->artisan('app:assign-role', ['email' => $user->email, 'role' => 'owner'])
        ->expectsConfirmation("Estás en PRODUCCIÓN. ¿Asignar el rol Propietario a {$user->email}?", 'no')
        ->assertFailed();

    expect($user->roleAssignments()->count())->toBe(0);
});
