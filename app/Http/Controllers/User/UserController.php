<?php

namespace App\Http\Controllers\User;

use App\Actions\User\InviteUser;
use App\Actions\User\UpdateUserAccount;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\SaveUserRequest;
use App\Models\Branch;
use App\Models\Role;
use App\Models\RoleAssignment;
use App\Models\User;
use App\Services\BranchAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('viewAny', User::class);

        $users = User::query()
            ->withCount('branches')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get()
            ->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_active' => $user->is_active,
                'email_verified' => $user->hasVerifiedEmail(),
                'pending_invitation' => ! $user->hasVerifiedEmail() && $user->last_login_at === null,
                'two_factor_enabled' => $user->hasEnabledTwoFactorAuthentication(),
                'all_branches' => $user->all_branches,
                'branches_count' => $user->branches_count,
                'last_login_at' => $user->last_login_at?->toIso8601String(),
            ]);

        return Inertia::render('users/index', ['users' => $users]);
    }

    public function create(): Response
    {
        Gate::authorize('create', User::class);

        return Inertia::render('users/form', [
            'user' => null,
            'branches' => $this->branchOptions(),
            'canUpdate' => true,
            'canChangeStatus' => false,
            'canResendInvitation' => false,
            // Roles are assigned from the detail page, once the account exists.
            'roleAssignments' => [],
            'assignableRoles' => [],
            'assignmentBranches' => [],
            'canAssign' => false,
        ]);
    }

    public function store(SaveUserRequest $request, InviteUser $inviteUser): RedirectResponse
    {
        $user = $inviteUser->handle($request->user(), $request->accountData(), $request->allBranches(), $request->branchIds());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Invitación enviada a {$user->email}."]);

        return to_route('users.show', $user);
    }

    public function show(Request $request, User $user): Response
    {
        Gate::authorize('view', $user);

        return Inertia::render('users/form', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'is_active' => $user->is_active,
                'email_verified' => $user->hasVerifiedEmail(),
                'pending_invitation' => ! $user->hasVerifiedEmail() && $user->last_login_at === null,
                'two_factor_enabled' => $user->hasEnabledTwoFactorAuthentication(),
                'all_branches' => $user->all_branches,
                'branch_ids' => $user->branches()->pluck('branches.id')->all(),
                'last_login_at' => $user->last_login_at?->toIso8601String(),
                'created_at' => $user->created_at?->toIso8601String(),
                'is_self' => $request->user()->id === $user->id,
            ],
            'branches' => $this->branchOptions($user),
            // False for read-only viewers (e.g. the auditor) and for accounts
            // that hold more permissions than the viewer (dominance rule).
            'canUpdate' => $request->user()->can('update', $user),
            'canChangeStatus' => $request->user()->can('changeStatus', $user),
            'canResendInvitation' => $request->user()->can('resendInvitation', $user),
            ...$this->roleProps($request->user(), $user),
        ]);
    }

    /**
     * Roles card of the detail page.
     *
     * - roleAssignments: `effective` is false while the assignment cannot
     *   apply (account inactive or unverified, or a branch that is inactive
     *   or no longer accessible).
     * - assignableRoles: only the roles the viewer may grant (anti-escalation).
     * - assignmentBranches: branches where the account may receive a role
     *   (active and accessible to it).
     *
     * @return array{roleAssignments: list<array<string, mixed>>, assignableRoles: list<array<string, mixed>>, assignmentBranches: list<array{id: int, code: string, name: string}>, canAssign: bool}
     */
    private function roleProps(User $viewer, User $user): array
    {
        $branchAccess = app(BranchAccess::class);
        $accessible = $branchAccess->accessibleBranches($user);
        $canAssign = $viewer->can('viewAny', [RoleAssignment::class, $user]);

        $assignments = array_values($user->roleAssignments()
            ->with(['role.permissions', 'branch:id,code,name,is_active'])
            ->get()
            ->sortBy(fn (RoleAssignment $assignment): string => $assignment->role->name)
            ->map(fn (RoleAssignment $assignment): array => [
                'id' => $assignment->id,
                'role' => $assignment->role->only(['id', 'key', 'name']),
                'branch' => $assignment->branch?->only(['id', 'code', 'name', 'is_active']),
                'effective' => $user->canExercisePermissions()
                    && ($assignment->isGlobal() || $accessible->contains('id', $assignment->branch_id)),
                'assigned_at' => $assignment->created_at?->toIso8601String(),
                'canRevoke' => $viewer->can('delete', $assignment),
            ])
            ->all());

        $assignableRoles = ! $canAssign ? [] : array_values(Role::query()
            ->with('permissions')
            ->orderByRaw('key IS NULL')
            ->orderByRaw('CASE WHEN key IS NOT NULL THEN id END')
            ->orderBy('name')
            ->get()
            ->filter(fn (Role $role): bool => $viewer->can('create', [RoleAssignment::class, $user, $role]))
            ->map(fn (Role $role): array => [
                'id' => $role->id,
                'key' => $role->key,
                'name' => $role->name,
                'permissions_count' => count($role->permissionList()),
                // Whether a branch assignment of this role grants anything today.
                'hasBranchScopablePermissions' => collect($role->permissionList())->contains(fn (Permission $permission): bool => $permission->isBranchScopable()),
            ])
            ->all());

        return [
            'roleAssignments' => $assignments,
            'assignableRoles' => $assignableRoles,
            'assignmentBranches' => array_values($accessible
                ->map(fn (Branch $branch): array => ['id' => $branch->id, 'code' => $branch->code, 'name' => $branch->name])
                ->all()),
            'canAssign' => $canAssign,
        ];
    }

    public function update(SaveUserRequest $request, User $user, UpdateUserAccount $updateUserAccount): RedirectResponse
    {
        $updateUserAccount->handle($request->user(), $user, $request->accountData(), $request->allBranches(), $request->branchIds());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Usuario actualizado.']);

        return to_route('users.show', $user);
    }

    /**
     * Active branches, plus inactive ones still assigned to the user (shown
     * so the administrator understands the current access).
     *
     * @return list<array{id: int, code: string, name: string, is_active: bool}>
     */
    private function branchOptions(?User $user = null): array
    {
        $assigned = $user?->branches()->pluck('branches.id')->all() ?? [];

        return array_values(Branch::query()
            ->where(fn ($query) => $query->where('is_active', true)->orWhereIn('id', $assigned))
            ->orderByDesc('is_main')
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'is_active'])
            ->map(fn (Branch $branch): array => [
                'id' => $branch->id,
                'code' => $branch->code,
                'name' => $branch->name,
                'is_active' => $branch->is_active,
            ])
            ->all());
    }
}
