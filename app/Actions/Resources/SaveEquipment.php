<?php

namespace App\Actions\Resources;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEvent;
use App\Models\Branch;
use App\Models\DentalRoom;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Creates equipment in a branch or updates it (the branch does not change;
 * a room, when given, must belong to the same branch).
 */
class SaveEquipment
{
    private const AUDITED_ATTRIBUTES = ['code', 'name', 'kind', 'serial_number', 'is_reservable', 'notes', 'dental_room_id'];

    public function __construct(private RecordAuditEvent $audit) {}

    /**
     * @param  array{code: string, name: string, kind: string, serial_number: string|null, is_reservable: bool, notes: string|null, dental_room_id: int|null}  $data
     */
    public function handle(User $actor, Branch $branch, ?Equipment $equipment, array $data): Equipment
    {
        return DB::transaction(function () use ($actor, $branch, $equipment, $data): Equipment {
            $equipment ??= new Equipment;
            $isNew = ! $equipment->exists;
            $branchId = $isNew ? $branch->id : $equipment->branch_id;

            if ($data['dental_room_id'] !== null
                && ! DentalRoom::query()->whereKey($data['dental_room_id'])->where('branch_id', $branchId)->exists()) {
                throw new InvalidArgumentException('The room must belong to the equipment branch.');
            }

            $equipment->fill($data);
            $equipment->updated_by = $actor->id;

            if ($isNew) {
                $equipment->branch_id = $branch->id;
                $equipment->created_by = $actor->id;
            }

            $equipment->save();

            [$old, $new] = $isNew
                ? [[], $equipment->only(self::AUDITED_ATTRIBUTES)]
                : RecordAuditEvent::changes($equipment, self::AUDITED_ATTRIBUTES);

            if ($isNew || $new !== []) {
                $this->audit->handle($actor, $isNew ? AuditEvent::ResourceEquipmentCreated : AuditEvent::ResourceEquipmentUpdated, $equipment, $old, $new, $equipment->branch);
            }

            return $equipment;
        });
    }
}
