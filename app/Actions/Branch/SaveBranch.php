<?php

namespace App\Actions\Branch;

use App\Actions\Audit\RecordAuditEvent;
use App\Actions\Schedule\ReplaceBusinessHours;
use App\Enums\AuditEvent;
use App\Enums\Permission;
use App\Models\Branch;
use App\Models\User;
use App\Support\WeeklySchedule;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Creates or updates a branch.
 *
 * Main branch rules: the first branch becomes the main one automatically;
 * the main branch can only change by designating another branch (the
 * previous one stops being main in the same transaction). Designating it
 * requires the global edit permission (BranchPolicy::designateMain).
 */
class SaveBranch
{
    /**
     * Attributes recorded in the audit log.
     */
    private const AUDITED_ATTRIBUTES = ['code', 'name', 'address', 'ubigeo', 'phone', 'email', 'uses_clinic_schedule', 'is_main', 'is_active'];

    public function __construct(
        private ReplaceBusinessHours $replaceBusinessHours,
        private RecordAuditEvent $recordAuditEvent,
    ) {}

    /**
     * @param  array{code: string, name: string, address: string, ubigeo: string, phone: string|null, email: string|null, uses_clinic_schedule: bool}  $data
     * @param  list<array{weekday: int, opens_at: string, closes_at: string}>  $intervals
     */
    public function handle(User $user, ?Branch $branch, array $data, bool $makeMain, array $intervals): Branch
    {
        if ($makeMain && ! ($branch->is_main ?? false) && ! $user->hasPermission(Permission::BranchesUpdate)) {
            throw new InvalidArgumentException('Designating the main branch requires the global branches.update permission.');
        }

        return DB::transaction(function () use ($user, $branch, $data, $makeMain, $intervals): Branch {
            $branch ??= new Branch;
            $isNew = ! $branch->exists;
            $scheduleBefore = $isNew ? [] : WeeklySchedule::toArray($branch->businessHours()->get());

            $branch->fill($data);
            $branch->updated_by = $user->id;

            if ($isNew) {
                $branch->created_by = $user->id;
                $branch->is_active = true;
            }

            $becomesMain = ($makeMain && ! $branch->is_main)
                || ($isNew && ! Branch::query()->where('is_main', true)->exists());

            $previousMainId = null;

            if ($becomesMain) {
                // Release the current main branch first (partial unique index).
                $previousMainId = Branch::query()->where('is_main', true)->value('id');
                Branch::query()->where('is_main', true)->update(['is_main' => false, 'updated_by' => $user->id]);
                $branch->is_main = true;
                $branch->is_active = true;
            }

            $branch->save();

            $this->replaceBusinessHours->handle($branch, $data['uses_clinic_schedule'] ? [] : $intervals);

            $this->audit($user, $branch, $isNew, $scheduleBefore, $previousMainId);

            return $branch;
        });
    }

    /**
     * @param  list<array{weekday: int, opens_at: string, closes_at: string}>  $scheduleBefore
     */
    private function audit(User $user, Branch $branch, bool $isNew, array $scheduleBefore, ?int $previousMainId): void
    {
        $scheduleAfter = WeeklySchedule::toArray($branch->businessHours()->get());

        [$old, $new] = $isNew
            ? [[], $branch->only(self::AUDITED_ATTRIBUTES)]
            : RecordAuditEvent::changes($branch, self::AUDITED_ATTRIBUTES);

        if ($scheduleBefore !== $scheduleAfter) {
            $old['schedule'] = $scheduleBefore;
            $new['schedule'] = $scheduleAfter;
        }

        if ($previousMainId !== null) {
            $new['replaced_main_branch_id'] = $previousMainId;
        }

        if ($isNew || $new !== []) {
            $this->recordAuditEvent->handle(
                $user,
                $isNew ? AuditEvent::BranchCreated : AuditEvent::BranchUpdated,
                $branch,
                $old,
                $new,
                $branch,
            );
        }
    }
}
