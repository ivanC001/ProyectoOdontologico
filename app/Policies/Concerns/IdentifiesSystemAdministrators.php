<?php

namespace App\Policies\Concerns;

use App\Models\User;

/**
 * TRANSITIONAL rule shared by the administration policies (clinic,
 * branches and, next, users): a user is a system administrator when their
 * verified e-mail is listed in SYSTEM_ADMIN_EMAILS.
 *
 * The roles and permissions module must replace this trait (ADR 0007).
 */
trait IdentifiesSystemAdministrators
{
    protected function isSystemAdministrator(User $user): bool
    {
        /** @var list<string> $admins */
        $admins = config('system.admin_emails', []);

        return $user->hasVerifiedEmail() && in_array(strtolower($user->email), $admins, true);
    }
}
