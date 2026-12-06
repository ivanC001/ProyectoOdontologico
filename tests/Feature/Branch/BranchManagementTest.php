<?php

use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

function branchAdmin(): User
{
    return userWithRole('owner', ['email' => 'admin@clinica.pe']);
}

/**
 * @return array<string, mixed>
 */
function validBranchPayload(array $overrides = []): array
{
    return [
        'code' => 'SEDE-01',
        'name' => 'Sede Miraflores',
        'address' => 'Av. Larco 123, Miraflores',
        'ubigeo' => '150122',
        'phone' => '01 445 5566',
        'email' => 'miraflores@ejemplo.com',
        'uses_clinic_schedule' => '1',
        ...$overrides,
    ];
}

test('branch routes require authentication and a verified e-mail', function () {
    foreach (['branches.index', 'branches.create', 'branches.store', 'branches.show', 'branches.update', 'branches.status.update', 'branches.schedule.copy'] as $name) {
        expect(Route::getRoutes()->getByName($name)->gatherMiddleware())->toContain('auth', 'verified');
    }

    $this->get(route('branches.index'))->assertRedirect(route('login'));
});

test('staff members can list and view branches in read-only mode', function () {
    $branch = Branch::factory()->main()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('branches.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('branches/index')
            ->has('branches', 1)
            ->where('canCreate', false)
        );

    $this->actingAs(User::factory()->create())
        ->get(route('branches.show', $branch))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('branches/form')
            ->where('branch.code', $branch->code)
            ->where('canUpdate', false)
            ->where('canChangeStatus', false)
        );
});

test('non-administrators cannot create, update or change the status of branches', function () {
    $user = User::factory()->create();
    $branch = Branch::factory()->create();

    $this->actingAs($user)->get(route('branches.create'))->assertForbidden();
    $this->actingAs($user)->post(route('branches.store'), validBranchPayload())->assertForbidden();
    $this->actingAs($user)->put(route('branches.update', $branch), validBranchPayload())->assertForbidden();
    $this->actingAs($user)->patch(route('branches.status.update', $branch), ['is_active' => false])->assertForbidden();

    expect(Branch::count())->toBe(1);
});

test('the first branch becomes the main branch automatically', function () {
    $admin = branchAdmin();

    $this->actingAs($admin)
        ->post(route('branches.store'), validBranchPayload())
        ->assertSessionHasNoErrors();

    $branch = Branch::first();

    expect($branch->is_main)->toBeTrue()
        ->and($branch->is_active)->toBeTrue()
        ->and($branch->created_by)->toBe($admin->id);
});

test('the main branch can be transferred to another branch', function () {
    $current = Branch::factory()->main()->create();
    $other = Branch::factory()->create();

    $this->actingAs(branchAdmin())
        ->put(route('branches.update', $other), validBranchPayload([
            'code' => $other->code,
            'name' => $other->name,
            'is_main' => '1',
        ]))
        ->assertSessionHasNoErrors();

    expect($other->fresh()->is_main)->toBeTrue()
        ->and($current->fresh()->is_main)->toBeFalse()
        ->and(Branch::where('is_main', true)->count())->toBe(1);
});

test('the main branch cannot be unset without designating another one', function () {
    $main = Branch::factory()->main()->create();

    $this->actingAs(branchAdmin())
        ->put(route('branches.update', $main), validBranchPayload([
            'code' => $main->code,
            'name' => $main->name,
            'is_main' => '0',
        ]))
        ->assertSessionHasNoErrors();

    expect($main->fresh()->is_main)->toBeTrue();
});

test('branches can be deactivated and reactivated, but not the main branch', function () {
    $admin = branchAdmin();
    $main = Branch::factory()->main()->create();
    $branch = Branch::factory()->create();

    $this->actingAs($admin)
        ->patch(route('branches.status.update', $branch), ['is_active' => false])
        ->assertSessionHasNoErrors();
    expect($branch->fresh()->is_active)->toBeFalse();

    $this->actingAs($admin)
        ->patch(route('branches.status.update', $branch), ['is_active' => true])
        ->assertSessionHasNoErrors();
    expect($branch->fresh()->is_active)->toBeTrue();

    $this->actingAs($admin)
        ->patch(route('branches.status.update', $main), ['is_active' => false])
        ->assertSessionHasErrors(['is_active' => 'No se puede desactivar la sede principal. Primero designa otra sucursal como sede principal.']);
    expect($main->fresh()->is_active)->toBeTrue();
});

test('codes are normalized and codes and names are unique regardless of case', function () {
    $admin = branchAdmin();

    $this->actingAs($admin)
        ->post(route('branches.store'), validBranchPayload(['code' => ' sede-01 ']))
        ->assertSessionHasNoErrors();
    expect(Branch::first()->code)->toBe('SEDE-01');

    $this->actingAs($admin)
        ->post(route('branches.store'), validBranchPayload(['code' => 'sede-01', 'name' => 'Otra sede']))
        ->assertSessionHasErrors(['code' => 'El valor de código ya está registrado.']);

    $this->actingAs($admin)
        ->post(route('branches.store'), validBranchPayload(['code' => 'SEDE-02', 'name' => 'SEDE MIRAFLORES']))
        ->assertSessionHasErrors(['name' => 'Ya existe una sucursal con este nombre.']);

    expect(Branch::count())->toBe(1);
});

test('invalid branch data is rejected with Spanish messages', function (array $overrides, string $field) {
    $this->actingAs(branchAdmin())
        ->post(route('branches.store'), validBranchPayload($overrides))
        ->assertSessionHasErrors($field);

    expect(Branch::count())->toBe(0);
})->with([
    'code format' => [['code' => 'SEDE 01!'], 'code'],
    'code length' => [['code' => 'SEDE-PRINCIPAL-01'], 'code'],
    'missing name' => [['name' => '  '], 'name'],
    'ubigeo' => [['ubigeo' => '990101'], 'ubigeo'],
    'phone' => [['phone' => 'llamar'], 'phone'],
    'email' => [['email' => 'no-es-correo'], 'email'],
]);

test('the database enforces a single main branch that must be active', function () {
    $main = Branch::factory()->main()->create();

    // Each failing statement runs in a savepoint so PostgreSQL does not abort
    // the surrounding test transaction.
    expect(fn () => DB::transaction(fn () => Branch::factory()->main()->create()))
        ->toThrow(QueryException::class);

    expect(fn () => DB::transaction(fn () => DB::table('branches')->where('id', $main->id)->update(['is_active' => false])))
        ->toThrow(QueryException::class);

    expect(Branch::where('is_main', true)->count())->toBe(1)
        ->and($main->fresh()->is_active)->toBeTrue();
});

test('the dashboard reports real branch figures', function () {
    Branch::factory()->main()->create(['name' => 'Sede Central']);
    Branch::factory()->create();
    Branch::factory()->inactive()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('branches.total', 3)
            ->where('branches.active', 2)
            ->where('branches.main', 'Sede Central')
        );
});

test('a branch administrator edits only the branch where the role is assigned', function () {
    $main = Branch::factory()->main()->create(['name' => 'Sede Central']);
    $miraflores = Branch::factory()->create(['code' => 'MIR', 'name' => 'Sede Miraflores']);
    $manager = userWithRole('branch_admin', branch: $miraflores);
    $manager->branches()->attach([$main->id, $miraflores->id]);

    $this->actingAs($manager)->get(route('branches.show', $miraflores))
        ->assertInertia(fn (Assert $page) => $page
            ->where('canUpdate', true)
            ->where('canChangeStatus', false)
            ->where('canDesignateMain', false));

    $this->actingAs($manager)
        ->put(route('branches.update', $miraflores), validBranchPayload(['code' => 'MIR', 'name' => 'Sede Miraflores Renovada']))
        ->assertSessionHasNoErrors();

    expect($miraflores->fresh()->name)->toBe('Sede Miraflores Renovada');

    $this->actingAs($manager)->put(route('branches.update', $main), validBranchPayload(['code' => 'CEN', 'name' => 'Otra']))->assertForbidden();
    $this->actingAs($manager)->post(route('branches.store'), validBranchPayload(['code' => 'NUE']))->assertForbidden();
    $this->actingAs($manager)->patch(route('branches.status.update', $miraflores), ['is_active' => false])->assertForbidden();
});

test('a branch administrator cannot designate the main branch', function () {
    $main = Branch::factory()->main()->create(['name' => 'Sede Central']);
    $miraflores = Branch::factory()->create(['code' => 'MIR', 'name' => 'Sede Miraflores']);
    $manager = userWithRole('branch_admin', ['all_branches' => true], $miraflores);

    $this->actingAs($manager)
        ->put(route('branches.update', $miraflores), validBranchPayload(['code' => 'MIR', 'name' => 'Sede Miraflores', 'is_main' => '1']))
        ->assertSessionHasErrors('is_main');

    expect($main->fresh()->is_main)->toBeTrue()
        ->and($miraflores->fresh()->is_main)->toBeFalse();
});

test('a branch administrator loses the permission when the branch access is removed', function () {
    $miraflores = Branch::factory()->create(['code' => 'MIR']);
    $manager = userWithRole('branch_admin', branch: $miraflores);
    $manager->branches()->attach($miraflores);

    $this->actingAs($manager)->get(route('branches.show', $miraflores))
        ->assertInertia(fn (Assert $page) => $page->where('canUpdate', true));

    $manager->branches()->detach($miraflores);

    $this->actingAs($manager->fresh())->get(route('branches.show', $miraflores))
        ->assertInertia(fn (Assert $page) => $page->where('canUpdate', false));
});
