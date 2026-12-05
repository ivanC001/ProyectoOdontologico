<?php

namespace App\Http\Controllers\User;

use App\Actions\User\ChangeUserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\UpdateUserStatusRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class UserStatusController extends Controller
{
    public function update(UpdateUserStatusRequest $request, User $user, ChangeUserStatus $changeUserStatus): RedirectResponse
    {
        $active = $request->boolean('is_active');

        $changeUserStatus->handle($request->user(), $user, $active);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $active ? 'Usuario activado.' : 'Usuario desactivado. Sus sesiones abiertas se cerraron.',
        ]);

        return to_route('users.show', $user);
    }
}
