<?php

namespace App\Actions\User;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEvent;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Activates or deactivates a staff account (accounts are never deleted).
 *
 * - Deactivating ends every open session of the user (database sessions)
 *   and invalidates their "remember me" token.
 * - The last active owner cannot be deactivated (nobody could manage roles
 *   afterwards). The owner role is locked to avoid races.
 */
class ChangeUserStatus
{
    public function __construct(private RecordAuditEvent $recordAuditEvent) {}

    public function handle(User $admin, User $user, bool $active): User
    {
        if ($admin->id === $user->id) {
            throw new InvalidArgumentException('Administrators cannot change the status of their own account.');
        }

        DB::transaction(function () use ($admin, $user, $active): void {
            if (! $active) {
                Role::lockOwner();

                if (Role::wouldLeaveNoActiveOwner($user)) {
                    throw new InvalidArgumentException('The last active owner cannot be deactivated.');
                }
            }

            $wasActive = $user->is_active;
            $user->is_active = $active;

            if (! $active) {
                $user->setRememberToken(Str::random(60));
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }

            $user->save();

            if ($wasActive !== $active) {
                $this->recordAuditEvent->handle(
                    $admin,
                    AuditEvent::UserStatusChanged,
                    $user,
                    ['is_active' => $wasActive],
                    ['is_active' => $active],
                );
            }
        });

        return $user;
    }
}
