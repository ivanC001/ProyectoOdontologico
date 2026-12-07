<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Professional;
use Carbon\CarbonImmutable;

/** Shared availability rule for future agenda/attention actions; callers must authorize branch access first. */
class ProfessionalAvailability
{
    public function isAvailable(Professional $professional, Branch $branch, CarbonImmutable $start, CarbonImmutable $end): bool
    {
        $branch = Branch::query()->find($branch->id);
        if ($branch === null) {
            return false;
        }
        $employee = $professional->employee()->firstOrFail();
        $localStart = $start->setTimezone((string) config('regional.display_timezone'));
        $localEnd = $end->setTimezone((string) config('regional.display_timezone'));
        if (! $employee->is_active || ! $branch->is_active || ! $employee->branches()->whereKey($branch->id)->exists() || $end <= $start || ! $localStart->isSameDay($localEnd)) {
            return false;
        }
        if ($employee->hired_on && $localStart->toDateString() < $employee->hired_on->toDateString()) {
            return false;
        }
        if ($employee->ended_on && $localStart->toDateString() > $employee->ended_on->toDateString()) {
            return false;
        }
        if ($employee->absences()->whereNull('cancelled_at')->where('starts_at', '<', $end->utc())->where('ends_at', '>', $start->utc())->exists()) {
            return false;
        }
        $opening = $localStart->format('H:i:s');
        $closing = $localEnd->format('H:i:s');
        $weekday = $localStart->dayOfWeekIso;
        // Reactivation of a branch may reveal a conflict with a retained schedule.
        // Fail closed until the professional's active assignments are reconciled.
        if ($professional->schedules()->whereIn('branch_id', $employee->branches()->where('branches.is_active', true)->pluck('branches.id'))->where('branch_id', '!=', $branch->id)->where('weekday', $weekday)->where('opens_at', '<', $closing)->where('closes_at', '>', $opening)->exists()) {
            return false;
        }
        if (! $branch->effectiveBusinessHours()->contains(fn ($hour) => $hour->weekday === $weekday && $hour->opens_at <= $opening && $hour->closes_at >= $closing)) {
            return false;
        }

        return $professional->schedules()->where('branch_id', $branch->id)->where('weekday', $weekday)->where('opens_at', '<=', $opening)->where('closes_at', '>=', $closing)->exists();
    }
}
