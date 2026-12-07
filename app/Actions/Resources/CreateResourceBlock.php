<?php

namespace App\Actions\Resources;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEvent;
use App\Models\DentalChair;
use App\Models\DentalRoom;
use App\Models\Equipment;
use App\Models\ResourceBlock;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Blocks a room, a chair or an equipment for [$start, $end) (UTC). The
 * database rejects an overlap with another active block of the same
 * resource (EXCLUDE constraint); the error becomes a validation message.
 */
class CreateResourceBlock
{
    public function __construct(private RecordAuditEvent $audit) {}

    public function handle(
        User $actor,
        DentalRoom|DentalChair|Equipment $resource,
        string $kind,
        CarbonImmutable $start,
        CarbonImmutable $end,
        ?string $reason,
    ): ResourceBlock {
        $branch = $resource instanceof DentalChair ? $resource->room->branch : $resource->branch;

        try {
            return DB::transaction(function () use ($actor, $resource, $kind, $start, $end, $reason, $branch): ResourceBlock {
                $block = new ResourceBlock;
                $block->forceFill([
                    'branch_id' => $branch->id,
                    'dental_room_id' => $resource instanceof DentalRoom ? $resource->id : null,
                    'dental_chair_id' => $resource instanceof DentalChair ? $resource->id : null,
                    'equipment_id' => $resource instanceof Equipment ? $resource->id : null,
                    'kind' => $kind,
                    'starts_at' => $start->utc(),
                    'ends_at' => $end->utc(),
                    'reason' => $reason,
                    'created_by' => $actor->id,
                ])->save();

                $this->audit->handle($actor, AuditEvent::ResourceBlockCreated, $resource, [], [
                    'block_id' => $block->id,
                    'kind' => $kind,
                    'starts_at' => $start->utc()->toIso8601String(),
                    'ends_at' => $end->utc()->toIso8601String(),
                ], $branch);

                return $block;
            });
        } catch (QueryException $exception) {
            // 23P01: exclusion_violation (overlapping active block).
            if ($exception->getCode() !== '23P01') {
                throw $exception;
            }

            throw ValidationException::withMessages([
                'starts_at_local' => 'El periodo se cruza con otro bloqueo vigente de este recurso.',
            ]);
        }
    }
}
