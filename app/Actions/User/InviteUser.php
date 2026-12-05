<?php

namespace App\Actions\User;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Creates a staff account and sends the invitation e-mail.
 *
 * The account gets a random, unknown password: the owner chooses theirs
 * through the invitation link, which also verifies the e-mail address.
 */
class InviteUser
{
    public function __construct(private SendUserInvitation $sendUserInvitation) {}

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

            $user->branches()->sync($allBranches ? [] : $branchIds);

            return $user;
        });

        $this->sendUserInvitation->handle($user);

        Log::info('User invited', ['admin_id' => $admin->id, 'user_id' => $user->id]);

        return $user;
    }
}
