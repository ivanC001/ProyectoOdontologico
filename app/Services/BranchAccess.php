<?php

namespace App\Services;

use App\Enums\Permission;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;

/**
 * Which branches a user may work in, and which one is currently selected.
 *
 * - Users with all_branches access every ACTIVE branch.
 * - Other users access the ACTIVE branches assigned in branch_user.
 * - The current branch is kept in the session; when it is missing or no
 *   longer accessible, the main branch (or the first accessible one) is
 *   used.
 *
 * Results are memoized per instance only (never shared between requests,
 * so a deactivated branch or a changed assignment is seen immediately).
 */
class BranchAccess
{
    public const SESSION_KEY = 'current_branch_id';

    /** @var array<int, Collection<int, Branch>> */
    private array $accessible = [];

    /**
     * @return Collection<int, Branch>
     */
    public function accessibleBranches(User $user): Collection
    {
        return $this->accessible[$user->id] ??= Branch::query()
            ->active()
            ->when(! $user->all_branches, fn ($query) => $query->whereHas(
                'users',
                fn ($users) => $users->whereKey($user->id),
            ))
            ->orderByDesc('is_main')
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'is_main']);
    }

    public function canAccess(User $user, Branch $branch): bool
    {
        return $this->accessibleBranches($user)->contains('id', $branch->id);
    }

    /**
     * Accessible branches where the user holds at least one of the given
     * permissions (globally or through a branch assignment).
     *
     * @return Collection<int, Branch>
     */
    public function accessibleBranchesWith(User $user, Permission ...$permissions): Collection
    {
        return $this->accessibleBranches($user)
            ->filter(fn (Branch $branch): bool => collect($permissions)
                ->contains(fn (Permission $permission): bool => $user->hasPermission($permission, $branch)))
            ->values();
    }

    /**
     * The branch selected for the current session (null when the user has
     * no accessible branch).
     */
    public function current(Request $request): ?Branch
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return null;
        }

        $branches = $this->accessibleBranches($user);
        $selectedId = $request->session()->get(self::SESSION_KEY);

        $current = $branches->firstWhere('id', $selectedId)
            ?? $branches->firstWhere('is_main', true)
            ?? $branches->first();

        if ($current === null) {
            $request->session()->forget(self::SESSION_KEY);
        } elseif ($current->id !== $selectedId) {
            $request->session()->put(self::SESSION_KEY, $current->id);
        }

        return $current;
    }

    public function select(Request $request, Branch $branch): void
    {
        $request->session()->put(self::SESSION_KEY, $branch->id);
    }
}
