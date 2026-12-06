<?php

namespace App\Http\Controllers\User;

use App\Actions\Role\AssignRole;
use App\Actions\Role\RevokeRoleAssignment;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\DestroyRoleAssignmentRequest;
use App\Http\Requests\User\StoreRoleAssignmentRequest;
use App\Models\RoleAssignment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class UserRoleAssignmentController extends Controller
{
    public function store(StoreRoleAssignmentRequest $request, User $user, AssignRole $assignRole): RedirectResponse
    {
        $role = $request->role();

        // Anti-escalation: only roles whose permissions the actor holds.
        Gate::authorize('create', [RoleAssignment::class, $user, $role]);

        $assignRole->handle($request->user(), $user, $role, $request->branch());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Rol {$role->name} asignado."]);

        return to_route('users.show', $user);
    }

    public function destroy(DestroyRoleAssignmentRequest $request, User $user, RoleAssignment $roleAssignment, RevokeRoleAssignment $revokeRoleAssignment): RedirectResponse
    {
        $revokeRoleAssignment->handle($request->user(), $roleAssignment);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Rol revocado.']);

        return to_route('users.show', $user);
    }
}
