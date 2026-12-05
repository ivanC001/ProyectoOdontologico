<?php

namespace App\Http\Controllers\User;

use App\Actions\User\InviteUser;
use App\Actions\User\UpdateUserAccount;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\SaveUserRequest;
use App\Models\Branch;
use App\Models\User;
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
            'canChangeStatus' => false,
            'canResendInvitation' => false,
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
            'canChangeStatus' => $request->user()->can('changeStatus', $user),
            'canResendInvitation' => $request->user()->can('resendInvitation', $user),
        ]);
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
