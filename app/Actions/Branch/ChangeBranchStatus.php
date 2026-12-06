<?php

namespace App\Actions\Branch;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEvent;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Activates or deactivates a branch. Branches are never deleted, because
 * future operations will reference them. The main branch cannot be
 * deactivated (also enforced by a database CHECK).
 */
class ChangeBranchStatus
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    public function handle(User $user, Branch $branch, bool $active): Branch
    {
        if (! $active && $branch->is_main) {
            throw new InvalidArgumentException('The main branch cannot be deactivated.');
        }

        return DB::transaction(function () use ($user, $branch, $active): Branch {
            $wasActive = $branch->is_active;

            $branch->is_active = $active;
            $branch->updated_by = $user->id;
            $branch->save();

            if ($wasActive !== $active) {
                $this->recordAuditEvent->handle(
                    $user,
                    AuditEvent::BranchStatusChanged,
                    $branch,
                    ['is_active' => $wasActive],
                    ['is_active' => $active],
                    $branch,
                );
            }

            return $branch;
        });
    }
}
