<?php

namespace App\Actions\User;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Creates a staff account and sends the invitation e-mail.
 *
 * The account gets a random, unknown password: the owner chooses theirs
 * through the invitation link, which also verifies the e-mail address.
 * Roles are assigned afterwards, from the account's detail page.
 */
class InviteUser
{
    public function __construct(
        private SendUserInvitation $sendUserInvitation,
        private RecordAuditEvent $recordAuditEvent,
    ) {}

    /**
     * @param  array{name: string, email: string}  $data
     * @param  list<int>  $branchIds
     */
    public function handle(User $admin, array $data, bool $allBranches, array $branchIds): User
    {
        $user = DB::transaction(function () use ($admin, $data, $allBranches, $branchIds): User {
            $user = new User($data + ['password' => Str::password(40)]);
            $user->forceFill([
                'is_active' => true,
                'all_branches' => $allBranches,
                'created_by' => $admin->id,
                'email_verified_at' => null,
            ])->save();

            $assignedBranches = $allBranches ? [] : $branchIds;
            $user->branches()->sync($assignedBranches);

            $this->recordAuditEvent->handle($admin, AuditEvent::UserInvited, $user, [], [
                'name' => $user->name,
                'email' => $user->email,
                'all_branches' => $allBranches,
                'branch_ids' => $assignedBranches,
            ]);

            return $user;
        });

        $this->sendUserInvitation->handle($user);

        return $user;
    }
}
