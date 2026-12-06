<?php

namespace App\Http\Controllers\User;

use App\Actions\User\ResendUserInvitation;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class UserInvitationController extends Controller
{
    /**
     * Re-send the invitation (the previous link stops working).
     */
    public function store(Request $request, User $user, ResendUserInvitation $resendUserInvitation): RedirectResponse
    {
        Gate::authorize('resendInvitation', $user);

        $resendUserInvitation->handle($request->user(), $user);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Invitación reenviada a {$user->email}."]);

        return to_route('users.show', $user);
    }
}
