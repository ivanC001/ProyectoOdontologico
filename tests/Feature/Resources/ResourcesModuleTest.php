<?php

use App\Enums\AuditEvent;
use App\Enums\Permission;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\BusinessHour;
use App\Models\DentalChair;
use App\Models\DentalRoom;
use App\Models\Equipment;
use App\Models\MaintenanceRecord;
use App\Models\ResourceBlock;
use App\Services\ResourceAvailability;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * A UTC instant from a local date-time of the clinic (America/Lima).
 */
function limaInstant(string $local): CarbonImmutable
{
    return CarbonImmutable::parse($local, 'America/Lima')->utc();
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function blockPayload(array $overrides = []): array
{
    return ['kind' => 'maintenance', 'starts_at_local' => '2026-12-08T09:00', 'ends_at_local' => '2026-12-08T11:00', 'reason' => 'Revisión ficticia', ...$overrides];
}

beforeEach(function () {
    $this->withoutVite();
    // Monday 2026-12-07 08:00 in Lima.
    $this->travelTo(limaInstant('2026-12-07 08:00'));
    $this->branch = Branch::factory()->main()->create();
    $this->otherBranch = Branch::factory()->create();
    foreach (range(1, 6) as $weekday) {
        BusinessHour::query()->create(['branch_id' => null, 'weekday' => $weekday, 'opens_at' => '08:00', 'closes_at' => '18:00']);
    }
    $this->manager = userWithRole('general_admin', ['all_branches' => true]);
    $this->actingAs($this->manager);
});

test('guests and roles without resources permissions are denied', function () {
    $room = DentalRoom::factory()->for($this->branch)->create();

    $this->app['auth']->forgetGuards();
    $this->get(route('rooms.index'))->assertRedirect(route('login'));

    // Administration does not imply access: the technical administrator
    // manages accounts but holds no resources.* permission.
    $technical = userWithRole('technical_admin', ['all_branches' => true]);
    $this->actingAs($technical)->get(route('rooms.index'))->assertForbidden();
    $this->get(route('equipment.index'))->assertForbidden();
    $this->get(route('rooms.show', $room))->assertForbidden();
    $this->post(route('rooms.store'), ['branch_id' => $this->branch->id, 'code' => 'C9', 'name' => 'Consultorio 9'])->assertForbidden();
    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page->where('auth.can.viewResources', false));
});

test('a room is created with a normalized code, is unique per branch and is audited', function () {
    $this->post(route('rooms.store'), ['branch_id' => $this->branch->id, 'code' => 'c-1', 'name' => ' Consultorio Uno ', 'description' => 'Primer piso'])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $room = DentalRoom::query()->sole();
    expect($room->code)->toBe('C-1')
        ->and($room->name)->toBe('Consultorio Uno')
        ->and($room->branch_id)->toBe($this->branch->id)
        ->and($room->created_by)->toBe($this->manager->id);

    // Same code or name (case-insensitive) in the same branch is rejected...
    $this->post(route('rooms.store'), ['branch_id' => $this->branch->id, 'code' => 'C-1', 'name' => 'consultorio uno'])
        ->assertSessionHasErrors(['code', 'name']);
    // ...but allowed in another branch.
    $this->post(route('rooms.store'), ['branch_id' => $this->otherBranch->id, 'code' => 'C-1', 'name' => 'Consultorio Uno'])
        ->assertSessionHasNoErrors();

    $log = AuditLog::query()->where('event', AuditEvent::ResourceRoomCreated)->where('subject_id', $room->id)->sole();
    expect($log->subject_type)->toBe('dental_room')
        ->and($log->branch_id)->toBe($this->branch->id)
        ->and($log->actor_id)->toBe($this->manager->id);

    $this->put(route('rooms.update', $room), ['code' => 'C-1', 'name' => 'Consultorio Principal'])->assertSessionHasNoErrors();
    expect($room->fresh()->name)->toBe('Consultorio Principal');
    // The branch of an existing room cannot be changed.
    $this->put(route('rooms.update', $room), ['branch_id' => $this->otherBranch->id, 'code' => 'C-1', 'name' => 'Consultorio Principal'])
        ->assertSessionHasErrors('branch_id');
});

test('the room list shows capacity from active chairs and current blocks, filtered by branch', function () {
    $room = DentalRoom::factory()->for($this->branch)->create(['code' => 'C1']);
    DentalChair::factory()->for($room, 'room')->count(2)->create();
    DentalChair::factory()->for($room, 'room')->inactive()->create();
    ResourceBlock::query()->forceCreate(['branch_id' => $this->branch->id, 'dental_room_id' => $room->id, 'kind' => 'cleaning', 'starts_at' => limaInstant('2026-12-07 09:00'), 'ends_at' => limaInstant('2026-12-07 10:00')]);
    // Ended and cancelled blocks are not current.
    ResourceBlock::query()->forceCreate(['branch_id' => $this->branch->id, 'dental_room_id' => $room->id, 'kind' => 'cleaning', 'starts_at' => limaInstant('2026-12-06 09:00'), 'ends_at' => limaInstant('2026-12-06 10:00')]);
    ResourceBlock::query()->forceCreate(['branch_id' => $this->branch->id, 'dental_room_id' => $room->id, 'kind' => 'cleaning', 'starts_at' => limaInstant('2026-12-09 09:00'), 'ends_at' => limaInstant('2026-12-09 10:00'), 'cancelled_at' => now()]);
    DentalRoom::factory()->for($this->otherBranch)->create();

    $this->get(route('rooms.index'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('rooms/index')
        ->where('filters.branch_id', $this->branch->id)
        ->has('rooms', 1)
        ->where('rooms.0.id', $room->id)
        ->where('rooms.0.chairs_count', 3)
        ->where('rooms.0.capacity', 2)
        ->where('rooms.0.current_blocks_count', 1)
        ->where('canCreate', true)
    );

    $this->get(route('rooms.index', ['branch_id' => $this->otherBranch->id]))
        ->assertInertia(fn (Assert $page) => $page->has('rooms', 1)->where('filters.branch_id', $this->otherBranch->id));

    $this->get(route('rooms.show', $room))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('rooms/form')
        ->where('room.capacity', 2)
        ->has('chairs', 3)
        ->has('blocks', 3)
        ->where('canUpdate', true)
    );
});

test('chairs are created, edited and deactivated within their room only', function () {
    $room = DentalRoom::factory()->for($this->branch)->create();
    $otherRoom = DentalRoom::factory()->for($this->branch)->create();

    $this->post(route('rooms.chairs.store', $room), ['code' => 's1', 'name' => 'Sillón ventana'])->assertSessionHasNoErrors()->assertRedirect(route('rooms.show', $room));
    $chair = DentalChair::query()->sole();
    expect($chair->code)->toBe('S1')->and($chair->dental_room_id)->toBe($room->id);

    // The code is unique per room, not per branch.
    $this->post(route('rooms.chairs.store', $room), ['code' => 'S1', 'name' => 'Otro'])->assertSessionHasErrors('code');
    $this->post(route('rooms.chairs.store', $otherRoom), ['code' => 'S1', 'name' => 'Otro'])->assertSessionHasNoErrors();

    $this->put(route('rooms.chairs.update', [$room, $chair]), ['code' => 'S1', 'name' => 'Sillón pasillo', 'notes' => 'Ficticio'])->assertSessionHasNoErrors();
    expect($chair->fresh()->name)->toBe('Sillón pasillo');

    // Scoped bindings: a chair of another room is not found through this room.
    $this->put(route('rooms.chairs.update', [$otherRoom, $chair]), ['code' => 'S1', 'name' => 'X'])->assertNotFound();
    $this->patch(route('rooms.chairs.status.update', [$otherRoom, $chair]), ['is_active' => false])->assertNotFound();

    $this->patch(route('rooms.chairs.status.update', [$room, $chair]), ['is_active' => false])->assertSessionHasNoErrors();
    expect($chair->fresh()->is_active)->toBeFalse();

    $log = AuditLog::query()->where('event', AuditEvent::ResourceChairStatusChanged)->sole();
    expect($log->subject_type)->toBe('dental_chair')
        ->and($log->old_values)->toEqual(['is_active' => true])
        ->and($log->new_values)->toEqual(['is_active' => false])
        ->and($log->branch_id)->toBe($this->branch->id);
});

test('rooms are deactivated, never deleted, and the change is audited once', function () {
    $room = DentalRoom::factory()->for($this->branch)->create();

    $this->patch(route('rooms.status.update', $room), ['is_active' => false])->assertSessionHasNoErrors()->assertRedirect(route('rooms.show', $room));
    $this->patch(route('rooms.status.update', $room), ['is_active' => false])->assertSessionHasNoErrors();

    expect($room->fresh()->is_active)->toBeFalse()
        ->and(AuditLog::query()->where('event', AuditEvent::ResourceRoomStatusChanged)->count())->toBe(1);
});

test('equipment is fixed in a room of its own branch or portable', function () {
    $room = DentalRoom::factory()->for($this->branch)->create();
    $foreignRoom = DentalRoom::factory()->for($this->otherBranch)->create();

    $payload = ['branch_id' => $this->branch->id, 'code' => 'rx-01', 'name' => 'Rayos X ficticio', 'kind' => 'imaging', 'serial_number' => 'SN-TEST', 'is_reservable' => true, 'dental_room_id' => $room->id];

    $this->post(route('equipment.store'), [...$payload, 'dental_room_id' => $foreignRoom->id])->assertSessionHasErrors('dental_room_id');
    $this->post(route('equipment.store'), [...$payload, 'kind' => 'laser'])->assertSessionHasErrors('kind');
    $this->post(route('equipment.store'), $payload)->assertSessionHasNoErrors()->assertRedirect();

    $equipment = Equipment::query()->sole();
    expect($equipment->code)->toBe('RX-01')
        ->and($equipment->is_reservable)->toBeTrue()
        ->and($equipment->dental_room_id)->toBe($room->id);

    // Unchecked checkbox (absent field) means not reservable; empty room means portable.
    $this->put(route('equipment.update', $equipment), ['code' => 'RX-01', 'name' => 'Rayos X ficticio', 'kind' => 'imaging', 'dental_room_id' => ''])->assertSessionHasNoErrors();
    expect($equipment->fresh()->is_reservable)->toBeFalse()
        ->and($equipment->fresh()->dental_room_id)->toBeNull();

    $this->get(route('equipment.index'))->assertInertia(fn (Assert $page) => $page
        ->component('equipment/index')
        ->has('equipment', 1)
        ->where('equipment.0.room', null)
        ->where('equipment.0.kind_label', 'Imagenología')
    );

    $this->get(route('rooms.show', $room))->assertInertia(fn (Assert $page) => $page->has('equipment', 0));

    expect(AuditLog::query()->where('event', AuditEvent::ResourceEquipmentCreated)->where('subject_type', 'equipment')->count())->toBe(1)
        ->and(AuditLog::query()->where('event', AuditEvent::ResourceEquipmentUpdated)->count())->toBe(1);
});

test('blocks are stored in UTC from local time and overlapping active blocks are rejected', function () {
    $room = DentalRoom::factory()->for($this->branch)->create();

    $this->post(route('rooms.blocks.store', $room), blockPayload())->assertSessionHasNoErrors()->assertRedirect(route('rooms.show', $room));

    $block = ResourceBlock::query()->sole();
    expect($block->dental_room_id)->toBe($room->id)
        ->and($block->branch_id)->toBe($this->branch->id)
        ->and($block->starts_at->utc()->toIso8601String())->toBe('2026-12-08T14:00:00+00:00')
        ->and($block->ends_at->utc()->toIso8601String())->toBe('2026-12-08T16:00:00+00:00')
        ->and($block->created_by)->toBe($this->manager->id);

    // Overlap with the active block of the same room (database EXCLUDE constraint).
    $this->post(route('rooms.blocks.store', $room), blockPayload(['starts_at_local' => '2026-12-08T10:30', 'ends_at_local' => '2026-12-08T12:00']))
        ->assertSessionHasErrors('starts_at_local');
    // [start, end): a block starting when the previous one ends is valid.
    $this->post(route('rooms.blocks.store', $room), blockPayload(['starts_at_local' => '2026-12-08T11:00', 'ends_at_local' => '2026-12-08T12:00']))
        ->assertSessionHasNoErrors();

    // Invalid periods.
    $this->post(route('rooms.blocks.store', $room), blockPayload(['ends_at_local' => '2026-12-08T09:00']))->assertSessionHasErrors('ends_at_local');
    $this->post(route('rooms.blocks.store', $room), blockPayload(['starts_at_local' => '2026-12-01T09:00', 'ends_at_local' => '2026-12-01T10:00']))->assertSessionHasErrors('ends_at_local');
    $this->post(route('rooms.blocks.store', $room), blockPayload(['starts_at_local' => '2026-12-08 09:00']))->assertSessionHasErrors('starts_at_local');

    expect(ResourceBlock::query()->count())->toBe(2);

    $log = AuditLog::query()->where('event', AuditEvent::ResourceBlockCreated)->firstOrFail();
    expect($log->subject_type)->toBe('dental_room')
        ->and($log->new_values['starts_at'])->toBe('2026-12-08T14:00:00+00:00');
});

test('the database itself rejects overlapping active blocks and blocks without exactly one resource', function () {
    $equipment = Equipment::factory()->for($this->branch)->create();
    $row = ['branch_id' => $this->branch->id, 'equipment_id' => $equipment->id, 'kind' => 'repair', 'starts_at' => limaInstant('2026-12-08 09:00'), 'ends_at' => limaInstant('2026-12-08 12:00')];
    ResourceBlock::query()->forceCreate($row);

    expect(fn () => DB::transaction(fn () => ResourceBlock::query()->forceCreate([...$row, 'starts_at' => limaInstant('2026-12-08 11:00')])))
        ->toThrow(QueryException::class);

    $room = DentalRoom::factory()->for($this->branch)->create();
    expect(fn () => DB::transaction(fn () => ResourceBlock::query()->forceCreate([...$row, 'dental_room_id' => $room->id, 'starts_at' => limaInstant('2026-12-09 09:00'), 'ends_at' => limaInstant('2026-12-09 10:00')])))
        ->toThrow(QueryException::class);

    // A cancelled block no longer excludes the period.
    ResourceBlock::query()->update(['cancelled_at' => now()]);
    ResourceBlock::query()->forceCreate($row);
    expect(ResourceBlock::query()->whereNull('cancelled_at')->count())->toBe(1);
});

test('a chair block belongs to the room and a cancelled block frees the period', function () {
    $room = DentalRoom::factory()->for($this->branch)->create();
    $chair = DentalChair::factory()->for($room, 'room')->create();
    $foreignChair = DentalChair::factory()->create();

    $this->post(route('rooms.blocks.store', $room), blockPayload(['dental_chair_id' => $foreignChair->id]))->assertSessionHasErrors('dental_chair_id');
    $this->post(route('rooms.blocks.store', $room), blockPayload(['dental_chair_id' => $chair->id]))->assertSessionHasNoErrors();

    $block = ResourceBlock::query()->sole();
    expect($block->dental_chair_id)->toBe($chair->id)->and($block->dental_room_id)->toBeNull();

    // The chair and the room are different resources: the room can be blocked too.
    $this->post(route('rooms.blocks.store', $room), blockPayload())->assertSessionHasNoErrors();

    $this->patch(route('resource-blocks.cancel', $block))->assertSessionHasNoErrors()->assertRedirect();
    expect($block->fresh()->cancelled_at)->not->toBeNull()
        ->and($block->fresh()->cancelled_by)->toBe($this->manager->id);
    $this->patch(route('resource-blocks.cancel', $block))->assertSessionHasErrors('block');

    $this->post(route('rooms.blocks.store', $room), blockPayload(['dental_chair_id' => $chair->id]))->assertSessionHasNoErrors();

    $log = AuditLog::query()->where('event', AuditEvent::ResourceBlockCancelled)->sole();
    expect($log->subject_type)->toBe('dental_chair')->and($log->subject_id)->toBe($chair->id);
});

test('maintenance is recorded per chair or equipment with civil dates and an exact cost', function () {
    $room = DentalRoom::factory()->for($this->branch)->create();
    $chair = DentalChair::factory()->for($room, 'room')->create();
    $foreignChair = DentalChair::factory()->create();
    $equipment = Equipment::factory()->for($this->branch)->create();

    $payload = ['dental_chair_id' => $chair->id, 'kind' => 'preventive', 'performed_on' => '2026-12-05', 'description' => 'Lubricación ficticia', 'provider' => 'Proveedor de prueba', 'cost' => '150.5', 'next_due_on' => '2027-06-05'];

    $this->post(route('rooms.maintenance.store', $room), [...$payload, 'dental_chair_id' => $foreignChair->id])->assertSessionHasErrors('dental_chair_id');
    $this->post(route('rooms.maintenance.store', $room), [...$payload, 'performed_on' => '2026-12-08'])->assertSessionHasErrors('performed_on');
    $this->post(route('rooms.maintenance.store', $room), [...$payload, 'next_due_on' => '2026-12-01'])->assertSessionHasErrors('next_due_on');
    $this->post(route('rooms.maintenance.store', $room), [...$payload, 'cost' => '-1'])->assertSessionHasErrors('cost');
    $this->post(route('rooms.maintenance.store', $room), [...$payload, 'cost' => '10.555'])->assertSessionHasErrors('cost');
    $this->post(route('rooms.maintenance.store', $room), $payload)->assertSessionHasNoErrors()->assertRedirect(route('rooms.show', $room));

    $record = MaintenanceRecord::query()->sole();
    expect($record->dental_chair_id)->toBe($chair->id)
        ->and($record->branch_id)->toBe($this->branch->id)
        ->and($record->cost)->toBe('150.50')
        ->and($record->performed_on->toDateString())->toBe('2026-12-05')
        ->and(DB::table('maintenance_records')->value('cost'))->toBe('150.50');

    $this->get(route('rooms.show', $room))->assertInertia(fn (Assert $page) => $page
        ->where('chairs.0.next_due_on', '2027-06-05')
        ->where('maintenance.0.cost', '150.50')
        ->where('maintenance.0.performed_on', '2026-12-05')
        ->where('maintenance.0.author', $this->manager->name)
    );

    // Equipment: no chair field allowed.
    $this->post(route('equipment.maintenance.store', $equipment), [...$payload, 'kind' => 'corrective'])->assertSessionHasErrors('dental_chair_id');
    $this->post(route('equipment.maintenance.store', $equipment), ['kind' => 'corrective', 'performed_on' => '2026-12-07', 'description' => 'Cambio de pieza ficticia', 'next_due_on' => '2027-01-07'])
        ->assertSessionHasNoErrors()->assertRedirect(route('equipment.show', $equipment));

    $this->get(route('equipment.index'))->assertInertia(fn (Assert $page) => $page->where('equipment.0.next_due_on', '2027-01-07'));

    $logs = AuditLog::query()->where('event', AuditEvent::ResourceMaintenanceRecorded)->orderBy('id')->get();
    expect($logs)->toHaveCount(2)
        ->and($logs[0]->subject_type)->toBe('dental_chair')
        ->and($logs[1]->subject_type)->toBe('equipment');
});

test('a viewer reads rooms of its branch but cannot change them, nor see other branches', function () {
    $room = DentalRoom::factory()->for($this->branch)->create();
    $foreignRoom = DentalRoom::factory()->for($this->otherBranch)->create();
    $chair = DentalChair::factory()->for($room, 'room')->create();

    $receptionist = userWithRole('receptionist', [], $this->branch);
    $receptionist->branches()->attach($this->branch);

    $this->actingAs($receptionist)->get(route('rooms.index'))->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('rooms', 1)
        ->has('branches', 1)
        ->where('canCreate', false)
        ->where('auth.can.viewResources', true)
    );
    $this->get(route('rooms.show', $room))->assertInertia(fn (Assert $page) => $page->where('canUpdate', false));
    $this->get(route('rooms.show', $foreignRoom))->assertForbidden();
    $this->get(route('rooms.index', ['branch_id' => $this->otherBranch->id]))->assertSessionHasErrors('branch_id');

    $this->get(route('rooms.create'))->assertForbidden();
    $this->post(route('rooms.store'), ['branch_id' => $this->branch->id, 'code' => 'C9', 'name' => 'Consultorio 9'])->assertForbidden();
    $this->put(route('rooms.update', $room), ['code' => 'C9', 'name' => 'Consultorio 9'])->assertForbidden();
    $this->patch(route('rooms.status.update', $room), ['is_active' => false])->assertForbidden();
    $this->post(route('rooms.chairs.store', $room), ['code' => 'S9', 'name' => 'Sillón 9'])->assertForbidden();
    $this->post(route('rooms.blocks.store', $room), blockPayload())->assertForbidden();
    $this->post(route('rooms.maintenance.store', $room), ['dental_chair_id' => $chair->id, 'kind' => 'preventive', 'performed_on' => '2026-12-05', 'description' => 'X'])->assertForbidden();
    $this->post(route('equipment.store'), ['branch_id' => $this->branch->id, 'code' => 'EQ9', 'name' => 'Equipo', 'kind' => 'other'])->assertForbidden();
});

test('a branch administrator manages only the branch it is assigned to', function () {
    $room = DentalRoom::factory()->for($this->branch)->create();
    $foreignRoom = DentalRoom::factory()->for($this->otherBranch)->create();
    $foreignBlock = ResourceBlock::query()->forceCreate(['branch_id' => $this->otherBranch->id, 'dental_room_id' => $foreignRoom->id, 'kind' => 'cleaning', 'starts_at' => limaInstant('2026-12-08 09:00'), 'ends_at' => limaInstant('2026-12-08 10:00')]);

    $admin = userWithRole('branch_admin', ['all_branches' => true], $this->branch);

    $this->actingAs($admin)->post(route('rooms.store'), ['branch_id' => $this->branch->id, 'code' => 'C7', 'name' => 'Consultorio 7'])->assertSessionHasNoErrors();
    $this->post(route('rooms.store'), ['branch_id' => $this->otherBranch->id, 'code' => 'C8', 'name' => 'Consultorio 8'])->assertSessionHasErrors('branch_id');
    $this->put(route('rooms.update', $room), ['code' => $room->code, 'name' => 'Renombrado'])->assertSessionHasNoErrors();
    $this->put(route('rooms.update', $foreignRoom), ['code' => $foreignRoom->code, 'name' => 'Renombrado'])->assertForbidden();
    $this->get(route('rooms.show', $foreignRoom))->assertForbidden();
    $this->patch(route('resource-blocks.cancel', $foreignBlock))->assertForbidden();

    $this->get(route('rooms.create'))->assertInertia(fn (Assert $page) => $page
        ->has('branches', 1)
        ->where('branches.0.id', $this->branch->id)
    );

    // Losing access to the branch removes the permission there.
    $admin->forceFill(['all_branches' => false])->save();
    $this->get(route('rooms.show', $room))->assertForbidden();
});

test('availability follows status, business hours and blocks of the resource and its room', function () {
    $availability = app(ResourceAvailability::class);
    $room = DentalRoom::factory()->for($this->branch)->create();
    $chair = DentalChair::factory()->for($room, 'room')->create();
    $fixed = Equipment::factory()->for($this->branch)->reservable()->create(['dental_room_id' => $room->id]);
    $portable = Equipment::factory()->for($this->branch)->reservable()->create();
    $notReservable = Equipment::factory()->for($this->branch)->create();

    $start = limaInstant('2026-12-08 09:00');
    $end = limaInstant('2026-12-08 10:00');

    expect($availability->isRoomAvailable($room, $start, $end))->toBeTrue()
        ->and($availability->isChairAvailable($chair, $start, $end))->toBeTrue()
        ->and($availability->isEquipmentAvailable($fixed, $start, $end))->toBeTrue()
        ->and($availability->isEquipmentAvailable($portable, $start, $end))->toBeTrue()
        ->and($availability->isEquipmentAvailable($notReservable, $start, $end))->toBeFalse()
        // Outside business hours, across days or on Sunday (closed).
        ->and($availability->isRoomAvailable($room, limaInstant('2026-12-08 17:30'), limaInstant('2026-12-08 18:30')))->toBeFalse()
        ->and($availability->isRoomAvailable($room, limaInstant('2026-12-08 17:00'), limaInstant('2026-12-09 09:00')))->toBeFalse()
        ->and($availability->isRoomAvailable($room, limaInstant('2026-12-13 09:00'), limaInstant('2026-12-13 10:00')))->toBeFalse();

    // A room block makes the room, its chairs and its fixed equipment unavailable.
    ResourceBlock::query()->forceCreate(['branch_id' => $this->branch->id, 'dental_room_id' => $room->id, 'kind' => 'cleaning', 'starts_at' => limaInstant('2026-12-08 09:30'), 'ends_at' => limaInstant('2026-12-08 11:00')]);
    expect($availability->isRoomAvailable($room, $start, $end))->toBeFalse()
        ->and($availability->isChairAvailable($chair, $start, $end))->toBeFalse()
        ->and($availability->isEquipmentAvailable($fixed, $start, $end))->toBeFalse()
        ->and($availability->isEquipmentAvailable($portable, $start, $end))->toBeTrue()
        // [start, end): ending when the block starts is fine.
        ->and($availability->isRoomAvailable($room, limaInstant('2026-12-08 08:30'), limaInstant('2026-12-08 09:30')))->toBeTrue();

    // An inactive chair or equipment is never available.
    $chair->forceFill(['is_active' => false])->save();
    $portable->forceFill(['is_active' => false])->save();
    expect($availability->isChairAvailable($chair, limaInstant('2026-12-09 09:00'), limaInstant('2026-12-09 10:00')))->toBeFalse()
        ->and($availability->isEquipmentAvailable($portable, limaInstant('2026-12-09 09:00'), limaInstant('2026-12-09 10:00')))->toBeFalse();
});

test('the audit viewer names rooms, chairs and equipment', function () {
    $room = DentalRoom::factory()->for($this->branch)->create(['name' => 'Consultorio Auditado']);
    $this->patch(route('rooms.status.update', $room), ['is_active' => false]);

    $owner = userWithRole('owner', ['all_branches' => true]);
    $this->actingAs($owner)->get(route('audit.index'))->assertInertia(fn (Assert $page) => $page
        ->where('entries.data.0.subject.type', 'dental_room')
        ->where('entries.data.0.subject.label', 'Consultorio Auditado')
    );
});

test('resources permissions can be granted per branch through a custom role', function () {
    $room = DentalRoom::factory()->for($this->branch)->create();
    $viewer = userWithPermissions([Permission::ResourcesView], [], $this->branch);
    $viewer->branches()->attach([$this->branch->id, $this->otherBranch->id]);

    $this->actingAs($viewer)->get(route('rooms.show', $room))->assertOk();
    $this->get(route('rooms.index', ['branch_id' => $this->otherBranch->id]))->assertSessionHasErrors('branch_id');
});
