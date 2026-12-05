<?php

namespace App\Actions\User;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Activates or deactivates a staff account (accounts are never deleted).
 *
 * Deactivating ends every open session of the user (database sessions)
 * and invalidates their "remember me" token.
 */
class ChangeUserStatus
{
    public function handle(User $admin, User $user, bool $active): User
    {
        if ($admin->id === $user->id) {
            throw new InvalidArgumentException('Administrators cannot change the status of their own account.');
        }

        DB::transaction(function () use ($user, $active): void {
            $user->is_active = $active;

            if (! $active) {
                $user->setRememberToken(Str::random(60));
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }

            $user->save();
        });

        Log::info('User status changed', [
            'admin_id' => $admin->id,
            'user_id' => $user->id,
            'is_active' => $active,
        ]);

        return $user;
    }
}
