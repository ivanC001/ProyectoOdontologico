<?php

namespace App\Http\Controllers\User;

use App\Actions\User\SendUserInvitation;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class UserInvitationController extends Controller
{
    /**
     * Re-send the invitation (the previous link stops working).
     */
    public function store(User $user, SendUserInvitation $sendUserInvitation): RedirectResponse
    {
        Gate::authorize('resendInvitation', $user);

        $sendUserInvitation->handle($user);

        Log::info('User invitation re-sent', ['admin_id' => request()->user()?->id, 'user_id' => $user->id]);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Invitación reenviada a {$user->email}."]);

        return to_route('users.show', $user);
    }
}
