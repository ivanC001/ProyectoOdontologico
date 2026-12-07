<?php

namespace App\Actions\Resources;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEvent;
use App\Models\DentalChair;
use App\Models\Equipment;
use App\Models\MaintenanceRecord;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Records a maintenance of a chair or an equipment. Records are immutable:
 * a mistake is corrected with a new record.
 */
class RecordMaintenance
{
    public function __construct(private RecordAuditEvent $audit) {}

    /**
     * @param  array{kind: string, performed_on: string, description: string, provider: string|null, cost: string|null, next_due_on: string|null}  $data
     */
    public function handle(User $actor, DentalChair|Equipment $resource, array $data): MaintenanceRecord
    {
        $branch = $resource instanceof DentalChair ? $resource->room->branch : $resource->branch;

        return DB::transaction(function () use ($actor, $resource, $data, $branch): MaintenanceRecord {
            $record = new MaintenanceRecord;
            $record->forceFill([
                ...$data,
                'branch_id' => $branch->id,
                'dental_chair_id' => $resource instanceof DentalChair ? $resource->id : null,
                'equipment_id' => $resource instanceof Equipment ? $resource->id : null,
                'created_by' => $actor->id,
            ])->save();

            $this->audit->handle($actor, AuditEvent::ResourceMaintenanceRecorded, $resource, [], [
                'maintenance_id' => $record->id,
                'kind' => $data['kind'],
                'performed_on' => $data['performed_on'],
                'next_due_on' => $data['next_due_on'],
            ], $branch);

            return $record;
        });
    }
}
