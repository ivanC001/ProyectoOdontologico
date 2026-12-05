<?php

namespace App\Actions\Branch;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

/**
 * Activates or deactivates a branch. Branches are never deleted, because
 * future operations will reference them. The main branch cannot be
 * deactivated (also enforced by a database CHECK).
 */
class ChangeBranchStatus
{
    public function handle(User $user, Branch $branch, bool $active): Branch
    {
        if (! $active && $branch->is_main) {
            throw new InvalidArgumentException('The main branch cannot be deactivated.');
        }

        $branch->is_active = $active;
        $branch->updated_by = $user->id;
        $branch->save();

        Log::info('Branch status changed', [
            'user_id' => $user->id,
            'branch_id' => $branch->id,
            'is_active' => $active,
        ]);

        return $branch;
    }
}
