<?php

namespace App\Actions\Branch;

use App\Actions\Schedule\ReplaceBusinessHours;
use App\Models\Branch;
use App\Models\User;
use App\Support\WeeklySchedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Gives the target branch the same schedule configuration as the source:
 * if the source inherits the clinic's general schedule, the target inherits
 * it too; otherwise the source's own intervals are copied.
 *
 * Only the schedule is copied: never patients, clinical records,
 * appointments, users, stock, cash balances or credentials.
 */
class CopyBranchSchedule
{
    public function __construct(private ReplaceBusinessHours $replaceBusinessHours) {}

    public function handle(User $user, Branch $target, Branch $source): Branch
    {
        return DB::transaction(function () use ($user, $target, $source): Branch {
            $target->uses_clinic_schedule = $source->uses_clinic_schedule;
            $target->updated_by = $user->id;
            $target->save();

            $this->replaceBusinessHours->handle(
                $target,
                $source->uses_clinic_schedule ? [] : WeeklySchedule::toArray($source->businessHours()->get()),
            );

            Log::info('Branch schedule copied', [
                'user_id' => $user->id,
                'target_branch_id' => $target->id,
                'source_branch_id' => $source->id,
            ]);

            return $target;
        });
    }
}
