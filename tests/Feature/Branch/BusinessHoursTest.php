<?php

use App\Models\Branch;
use App\Models\BusinessHour;
use App\Models\User;
use App\Support\WeeklySchedule;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    config(['system.admin_emails' => ['admin@clinica.pe']]);
});

function scheduleAdmin(): User
{
    return User::factory()->create(['email' => 'admin@clinica.pe']);
}

/**
 * @param  array<int, array{0: int, 1: string, 2: string}>  $intervals
 * @return list<array{weekday: int, opens_at: string, closes_at: string}>
 */
function schedule(array $intervals): array
{
    return array_map(fn (array $i): array => ['weekday' => $i[0], 'opens_at' => $i[1], 'closes_at' => $i[2]], $intervals);
}

function branchPayload(Branch $branch, array $overrides = []): array
{
    return [
        'code' => $branch->code,
        'name' => $branch->name,
        'address' => $branch->address,
        'ubigeo' => $branch->ubigeo,
        ...$overrides,
    ];
}

test('an administrator can save the clinic general schedule with split shifts', function () {
    $this->actingAs(scheduleAdmin())
        ->put(route('clinic.schedule.update'), [
            'schedule' => schedule([[1, '09:00', '13:00'], [1, '15:00', '20:00'], [6, '09:00', '13:00']]),
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('clinic.edit'));

    expect(WeeklySchedule::toArray(BusinessHour::query()->clinicGeneral()->get()))
        ->toBe(schedule([[1, '09:00', '13:00'], [1, '15:00', '20:00'], [6, '09:00', '13:00']]));
});

test('non-administrators cannot change the clinic general schedule', function () {
    $this->actingAs(User::factory()->create())
        ->put(route('clinic.schedule.update'), ['schedule' => schedule([[1, '09:00', '13:00']])])
        ->assertForbidden();

    expect(BusinessHour::count())->toBe(0);
});

test('saving an empty general schedule closes every day', function () {
    $admin = scheduleAdmin();
    $this->actingAs($admin)->put(route('clinic.schedule.update'), ['schedule' => schedule([[1, '09:00', '13:00']])]);

    $this->actingAs($admin)->put(route('clinic.schedule.update'), [])->assertSessionHasNoErrors();

    expect(BusinessHour::count())->toBe(0);
});

test('invalid schedules are rejected', function (array $intervals, string $field, string $message) {
    $this->actingAs(scheduleAdmin())
        ->put(route('clinic.schedule.update'), ['schedule' => $intervals])
        ->assertSessionHasErrors([$field => $message]);

    expect(BusinessHour::count())->toBe(0);
})->with([
    'closing before opening' => [schedule([[1, '13:00', '09:00']]), 'schedule.0.closes_at', 'La hora de cierre debe ser posterior a la de apertura.'],
    'overlap' => [schedule([[2, '09:00', '13:00'], [2, '12:00', '18:00']]), 'schedule.1.opens_at', 'Este horario se cruza con otro del mismo día.'],
    'invalid weekday' => [schedule([[8, '09:00', '13:00']]), 'schedule.0.weekday', 'El campo día debe estar entre 1 y 7.'],
    'invalid time' => [schedule([[1, '9am', '13:00']]), 'schedule.0.opens_at', 'El campo hora de apertura debe coincidir con el formato H:i.'],
    'too many intervals' => [schedule([[3, '07:00', '08:00'], [3, '09:00', '10:00'], [3, '11:00', '12:00'], [3, '13:00', '14:00'], [3, '15:00', '16:00']]), 'schedule.0.opens_at', 'Se permiten como máximo 4 horarios por día.'],
]);

test('a branch inherits the clinic general schedule by default', function () {
    $this->actingAs(scheduleAdmin())->put(route('clinic.schedule.update'), ['schedule' => schedule([[1, '08:00', '17:00']])]);

    $branch = Branch::factory()->main()->create();

    expect($branch->uses_clinic_schedule)->toBeTrue()
        ->and(WeeklySchedule::toArray($branch->effectiveBusinessHours()))->toBe(schedule([[1, '08:00', '17:00']]));
});

test('a branch can define its own schedule and go back to the general one', function () {
    $admin = scheduleAdmin();
    $branch = Branch::factory()->main()->create();

    $this->actingAs($admin)
        ->put(route('branches.update', $branch), branchPayload($branch, [
            'uses_clinic_schedule' => '0',
            'schedule' => schedule([[2, '10:00', '19:00']]),
        ]))
        ->assertSessionHasNoErrors();

    $branch->refresh();
    expect($branch->uses_clinic_schedule)->toBeFalse()
        ->and(WeeklySchedule::toArray($branch->effectiveBusinessHours()))->toBe(schedule([[2, '10:00', '19:00']]));

    $this->actingAs($admin)
        ->put(route('branches.update', $branch), branchPayload($branch, ['uses_clinic_schedule' => '1']))
        ->assertSessionHasNoErrors();

    expect($branch->fresh()->uses_clinic_schedule)->toBeTrue()
        ->and($branch->businessHours()->count())->toBe(0);
});

test('own schedule intervals are validated when the branch does not inherit', function () {
    $branch = Branch::factory()->main()->create();

    $this->actingAs(scheduleAdmin())
        ->put(route('branches.update', $branch), branchPayload($branch, [
            'uses_clinic_schedule' => '0',
            'schedule' => schedule([[2, '18:00', '10:00']]),
        ]))
        ->assertSessionHasErrors('schedule.0.closes_at');
});

test('a branch can copy the schedule of another branch', function () {
    $admin = scheduleAdmin();
    $source = Branch::factory()->main()->create(['uses_clinic_schedule' => false]);
    $source->businessHours()->createMany(schedule([[1, '09:00', '13:00'], [1, '15:00', '19:00']]));
    $target = Branch::factory()->create();

    $this->actingAs($admin)
        ->post(route('branches.schedule.copy', $target), ['source_branch_id' => $source->id])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('branches.show', $target));

    $target->refresh();
    expect($target->uses_clinic_schedule)->toBeFalse()
        ->and(WeeklySchedule::toArray($target->businessHours()->get()))->toBe(schedule([[1, '09:00', '13:00'], [1, '15:00', '19:00']]))
        // The source keeps its own schedule untouched.
        ->and($source->businessHours()->count())->toBe(2);
});

test('copying from a branch that inherits makes the target inherit too', function () {
    $source = Branch::factory()->main()->create();
    $target = Branch::factory()->create(['uses_clinic_schedule' => false]);
    $target->businessHours()->create(['weekday' => 3, 'opens_at' => '08:00', 'closes_at' => '12:00']);

    $this->actingAs(scheduleAdmin())
        ->post(route('branches.schedule.copy', $target), ['source_branch_id' => $source->id])
        ->assertSessionHasNoErrors();

    expect($target->fresh()->uses_clinic_schedule)->toBeTrue()
        ->and($target->businessHours()->count())->toBe(0);
});

test('a branch cannot copy its own schedule and staff cannot copy schedules', function () {
    $branch = Branch::factory()->main()->create();
    $other = Branch::factory()->create();

    $this->actingAs(scheduleAdmin())
        ->post(route('branches.schedule.copy', $branch), ['source_branch_id' => $branch->id])
        ->assertSessionHasErrors('source_branch_id');

    $this->actingAs(User::factory()->create())
        ->post(route('branches.schedule.copy', $branch), ['source_branch_id' => $other->id])
        ->assertForbidden();
});

test('the branch page exposes its schedule, the general schedule and copy sources', function () {
    $admin = scheduleAdmin();
    $this->actingAs($admin)->put(route('clinic.schedule.update'), ['schedule' => schedule([[5, '09:00', '18:00']])]);
    $branch = Branch::factory()->main()->create();
    Branch::factory()->create(['name' => 'Sede Norte']);

    $this->actingAs($admin)
        ->get(route('branches.show', $branch))
        ->assertInertia(fn (Assert $page) => $page
            ->component('branches/form')
            ->where('clinicSchedule', schedule([[5, '09:00', '18:00']]))
            ->where('schedule', [])
            ->has('otherBranches', 1)
            ->where('otherBranches.0.name', 'Sede Norte')
        );
});

test('the database rejects invalid intervals', function (int $weekday, string $opens, string $closes) {
    expect(fn () => DB::transaction(fn () => BusinessHour::query()->create(['weekday' => $weekday, 'opens_at' => $opens, 'closes_at' => $closes])))
        ->toThrow(QueryException::class);
})->with([
    'weekday out of range' => [0, '09:00', '10:00'],
    'closing before opening' => [1, '10:00', '09:00'],
]);
