<?php

namespace App\Actions\User;

use App\Models\User;
use App\Notifications\UserInvitation;
use Illuminate\Support\Facades\Password;

/**
 * Creates an invitation token (password broker "invitations") and e-mails
 * the link to the user. A new invitation invalidates the previous one.
 */
class SendUserInvitation
{
    public function handle(User $user): void
    {
        $token = Password::broker('invitations')->createToken($user);

        $user->notify(new UserInvitation($token));
    }
}
