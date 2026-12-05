<?php

namespace App\Actions\User;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Updates a staff account's data and branch access.
 *
 * Changing the e-mail marks it as unverified: a pending account receives a
 * new invitation at the new address; an active account receives the
 * standard verification e-mail.
 */
class UpdateUserAccount
{
    public function __construct(private SendUserInvitation $sendUserInvitation) {}

    /**
     * @param  array{name: string, email: string}  $data
     * @param  list<int>  $branchIds
     */
    public function handle(User $admin, User $user, array $data, bool $allBranches, array $branchIds): User
    {
        $wasPending = ! $user->hasVerifiedEmail() && $user->last_login_at === null;

        $emailChanged = DB::transaction(function () use ($user, $data, $allBranches, $branchIds): bool {
            $user->fill($data);
            $user->all_branches = $allBranches;
            $emailChanged = $user->isDirty('email');

            if ($emailChanged) {
                $user->email_verified_at = null;
            }

            $user->save();
            $user->branches()->sync($allBranches ? [] : $branchIds);

            return $emailChanged;
        });

        if ($emailChanged) {
            $wasPending
                ? $this->sendUserInvitation->handle($user)
                : $user->sendEmailVerificationNotification();
        }

        Log::info('User account updated', [
            'admin_id' => $admin->id,
            'user_id' => $user->id,
            'email_changed' => $emailChanged,
        ]);

        return $user;
    }
}
