<?php

namespace App\Actions\Clinic;

use App\Actions\Audit\RecordAuditEvent;
use App\Actions\Schedule\ReplaceBusinessHours;
use App\Enums\AuditEvent;
use App\Models\BusinessHour;
use App\Models\Clinic;
use App\Models\User;
use App\Support\WeeklySchedule;
use Illuminate\Support\Facades\DB;

/**
 * Replaces the clinic's general business hours (inherited by every branch
 * that does not define its own schedule) and records the change.
 */
class UpdateClinicSchedule
{
    public function __construct(
        private ReplaceBusinessHours $replaceBusinessHours,
        private RecordAuditEvent $recordAuditEvent,
    ) {}

    /**
     * @param  list<array{weekday: int, opens_at: string, closes_at: string}>  $intervals
     */
    public function handle(User $user, array $intervals): void
    {
        DB::transaction(function () use ($user, $intervals): void {
            $before = WeeklySchedule::toArray(BusinessHour::query()->clinicGeneral()->get());

            $this->replaceBusinessHours->handle(null, $intervals);

            $after = WeeklySchedule::toArray(BusinessHour::query()->clinicGeneral()->get());

            if ($before !== $after) {
                $this->recordAuditEvent->handle(
                    $user,
                    AuditEvent::ClinicScheduleUpdated,
                    Clinic::current(),
                    ['schedule' => $before],
                    ['schedule' => $after],
                );
            }
        });
    }
}
