<?php

namespace App\Actions\Branch;

use App\Actions\Schedule\ReplaceBusinessHours;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Creates or updates a branch.
 *
 * Main branch rules: the first branch becomes the main one automatically;
 * the main branch can only change by designating another branch (the
 * previous one stops being main in the same transaction).
 */
class SaveBranch
{
    public function __construct(private ReplaceBusinessHours $replaceBusinessHours) {}

    /**
     * @param  array{code: string, name: string, address: string, ubigeo: string, phone: string|null, email: string|null, uses_clinic_schedule: bool}  $data
     * @param  list<array{weekday: int, opens_at: string, closes_at: string}>  $intervals
     */
    public function handle(User $user, ?Branch $branch, array $data, bool $makeMain, array $intervals): Branch
    {
        return DB::transaction(function () use ($user, $branch, $data, $makeMain, $intervals): Branch {
            $branch ??= new Branch;
            $isNew = ! $branch->exists;

            $branch->fill($data);
            $branch->updated_by = $user->id;

            if ($isNew) {
                $branch->created_by = $user->id;
                $branch->is_active = true;
            }

            $becomesMain = ($makeMain && ! $branch->is_main)
                || ($isNew && ! Branch::query()->where('is_main', true)->exists());

            if ($becomesMain) {
                // Release the current main branch first (partial unique index).
                Branch::query()->where('is_main', true)->update(['is_main' => false, 'updated_by' => $user->id]);
                $branch->is_main = true;
                $branch->is_active = true;
            }

            $changed = array_keys($branch->getDirty());
            $branch->save();

            $this->replaceBusinessHours->handle($branch, $data['uses_clinic_schedule'] ? [] : $intervals);

            Log::info($isNew ? 'Branch created' : 'Branch updated', [
                'user_id' => $user->id,
                'branch_id' => $branch->id,
                'changed_fields' => array_values(array_diff($changed, ['updated_by', 'created_by'])),
            ]);

            return $branch;
        });
    }
}
