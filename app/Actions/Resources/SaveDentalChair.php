<?php

namespace App\Actions\Resources;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEvent;
use App\Models\DentalChair;
use App\Models\DentalRoom;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Creates a chair in a room or updates one.
 */
class SaveDentalChair
{
    private const AUDITED_ATTRIBUTES = ['code', 'name', 'notes'];

    public function __construct(private RecordAuditEvent $audit) {}

    /**
     * @param  array{code: string, name: string, notes: string|null}  $data
     */
    public function handle(User $actor, DentalRoom $room, ?DentalChair $chair, array $data): DentalChair
    {
        return DB::transaction(function () use ($actor, $room, $chair, $data): DentalChair {
            $chair ??= new DentalChair;
            $isNew = ! $chair->exists;

            $chair->fill($data);
            $chair->updated_by = $actor->id;

            if ($isNew) {
                $chair->dental_room_id = $room->id;
                $chair->created_by = $actor->id;
            }

            $chair->save();

            [$old, $new] = $isNew
                ? [[], $chair->only(self::AUDITED_ATTRIBUTES)]
                : RecordAuditEvent::changes($chair, self::AUDITED_ATTRIBUTES);

            if ($isNew || $new !== []) {
                $this->audit->handle($actor, $isNew ? AuditEvent::ResourceChairCreated : AuditEvent::ResourceChairUpdated, $chair, $old, $new, $room->branch);
            }

            return $chair;
        });
    }
}
