<?php

namespace App\Actions\User;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Updates a staff account's data and branch access.
 *
 * Changing the e-mail marks it as unverified: a pending account receives a
 * new invitation at the new address; an active account receives the
 * standard verification e-mail.
 *
 * Branch-scoped role assignments are not pruned when access is removed:
 * they simply stop having effect (see HasRoleAssignments).
 */
class UpdateUserAccount
{
    /**
     * Attributes recorded in the audit log.
     */
    private const AUDITED_ATTRIBUTES = ['name', 'email', 'all_branches'];

    public function __construct(
        private SendUserInvitation $sendUserInvitation,
        private RecordAuditEvent $recordAuditEvent,
    ) {}

    /**
     * @param  array{name: string, email: string}  $data
     * @param  list<int>  $branchIds
     */
    public function handle(User $admin, User $user, array $data, bool $allBranches, array $branchIds): User
    {
        $wasPending = ! $user->hasVerifiedEmail() && $user->last_login_at === null;

        $emailChanged = DB::transaction(function () use ($admin, $user, $data, $allBranches, $branchIds): bool {
            $branchesBefore = $this->branchIds($user);

            $user->fill($data);
            $user->all_branches = $allBranches;
            $emailChanged = $user->isDirty('email');

            if ($emailChanged) {
                $user->email_verified_at = null;
            }

            $user->save();
            $user->branches()->sync($allBranches ? [] : $branchIds);

            [$old, $new] = RecordAuditEvent::changes($user, self::AUDITED_ATTRIBUTES);
            $branchesAfter = $this->branchIds($user);

            if ($branchesBefore !== $branchesAfter) {
                $old['branch_ids'] = $branchesBefore;
                $new['branch_ids'] = $branchesAfter;
            }

            if ($new !== []) {
                $this->recordAuditEvent->handle($admin, AuditEvent::UserUpdated, $user, $old, $new);
            }

            return $emailChanged;
        });

        if ($emailChanged) {
            $wasPending
                ? $this->sendUserInvitation->handle($user)
                : $user->sendEmailVerificationNotification();
        }

        return $user;
    }

    /**
     * @return list<int>
     */
    private function branchIds(User $user): array
    {
        return array_values($user->branches()->orderBy('branches.id')->pluck('branches.id')->map(fn ($id): int => (int) $id)->all());
    }
}
