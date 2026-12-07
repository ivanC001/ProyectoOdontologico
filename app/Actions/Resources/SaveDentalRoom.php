<?php

namespace App\Actions\Resources;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEvent;
use App\Models\Branch;
use App\Models\DentalRoom;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Creates a consulting room in a branch or updates one (the branch of an
 * existing room does not change).
 */
class SaveDentalRoom
{
    private const AUDITED_ATTRIBUTES = ['code', 'name', 'description'];

    public function __construct(private RecordAuditEvent $audit) {}

    /**
     * @param  array{code: string, name: string, description: string|null}  $data
     */
    public function handle(User $actor, Branch $branch, ?DentalRoom $room, array $data): DentalRoom
    {
        return DB::transaction(function () use ($actor, $branch, $room, $data): DentalRoom {
            $room ??= new DentalRoom;
            $isNew = ! $room->exists;

            $room->fill($data);
            $room->updated_by = $actor->id;

            if ($isNew) {
                $room->branch_id = $branch->id;
                $room->created_by = $actor->id;
            }

            $room->save();

            [$old, $new] = $isNew
                ? [[], $room->only(self::AUDITED_ATTRIBUTES)]
                : RecordAuditEvent::changes($room, self::AUDITED_ATTRIBUTES);

            if ($isNew || $new !== []) {
                $this->audit->handle($actor, $isNew ? AuditEvent::ResourceRoomCreated : AuditEvent::ResourceRoomUpdated, $room, $old, $new, $branch);
            }

            return $room;
        });
    }
}
