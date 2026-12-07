<?php

namespace App\Actions\Resources;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEvent;
use App\Models\Branch;
use App\Models\DentalChair;
use App\Models\DentalRoom;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Activates or deactivates a room, a chair or an equipment. Resources are
 * never deleted (future appointments will reference them). Deactivating a
 * room makes its chairs and fixed equipment unavailable without changing
 * their own status.
 */
class ChangeResourceStatus
{
    public function __construct(private RecordAuditEvent $audit) {}

    public function handle(User $actor, DentalRoom|DentalChair|Equipment $resource, bool $active): void
    {
        DB::transaction(function () use ($actor, $resource, $active): void {
            $wasActive = $resource->is_active;

            $resource->is_active = $active;
            $resource->updated_by = $actor->id;
            $resource->save();

            if ($wasActive !== $active) {
                $this->audit->handle($actor, self::event($resource), $resource, ['is_active' => $wasActive], ['is_active' => $active], self::branch($resource));
            }
        });
    }

    private static function event(DentalRoom|DentalChair|Equipment $resource): AuditEvent
    {
        return match (true) {
            $resource instanceof DentalRoom => AuditEvent::ResourceRoomStatusChanged,
            $resource instanceof DentalChair => AuditEvent::ResourceChairStatusChanged,
            default => AuditEvent::ResourceEquipmentStatusChanged,
        };
    }

    private static function branch(DentalRoom|DentalChair|Equipment $resource): Branch
    {
        return $resource instanceof DentalChair ? $resource->room->branch : $resource->branch;
    }
}
