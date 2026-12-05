<?php

namespace App\Actions\Schedule;

use App\Models\Branch;
use App\Models\BusinessHour;
use Illuminate\Support\Facades\DB;

/**
 * Replaces the weekly schedule of an owner: a branch, or the clinic's
 * general schedule when $branch is null.
 */
class ReplaceBusinessHours
{
    /**
     * @param  list<array{weekday: int, opens_at: string, closes_at: string}>  $intervals
     */
    public function handle(?Branch $branch, array $intervals): void
    {
        DB::transaction(function () use ($branch, $intervals): void {
            BusinessHour::query()
                ->when(
                    $branch === null,
                    fn ($query) => $query->whereNull('branch_id'),
                    fn ($query) => $query->where('branch_id', $branch?->id),
                )
                ->delete();

            foreach ($intervals as $interval) {
                $hour = new BusinessHour($interval);
                $hour->branch_id = $branch?->id;
                $hour->save();
            }
        });
    }
}
