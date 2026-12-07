<?php

namespace App\Services;

use App\Enums\Permission;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Scope rules of the staff module (module 05) on top of the roles and
 * permissions of module 04 (ADR 0009, ADR 0011).
 *
 * A capability ("view", "manage", "documents.view"…) maps to catalog
 * permissions; "manage" includes "view". The branches where the user holds
 * it are: every accessible branch for a global assignment (every branch with
 * access to all branches), or the accessible branches of the branch
 * assignments that grant it. Deny by default.
 */
class StaffAccess
{
    /**
     * @var array<string, list<Permission>>
     */
    private const CAPABILITIES = [
        'view' => [Permission::StaffView, Permission::StaffManage],
        'manage' => [Permission::StaffManage],
        'documents.view' => [Permission::StaffDocumentsView, Permission::StaffDocumentsManage],
        'documents.manage' => [Permission::StaffDocumentsManage],
        'commissions.view' => [Permission::StaffCommissionsView, Permission::StaffCommissionsManage],
        'commissions.manage' => [Permission::StaffCommissionsManage],
    ];

    public function __construct(private BranchAccess $branches) {}

    public function has(User $user, string $capability): bool
    {
        return $this->branchScope($user, $capability) !== [];
    }

    /**
     * Branch ids where the user holds the capability; null means every
     * branch (global permission and access to all branches).
     *
     * @return list<int>|null
     */
    public function branchScope(User $user, string $capability): ?array
    {
        if (! $user->canExercisePermissions()) {
            return [];
        }

        $permissions = self::CAPABILITIES[$capability];
        $accessible = array_values(array_map('intval', $this->branches->accessibleBranches($user)->modelKeys()));

        foreach ($permissions as $permission) {
            if ($user->hasPermission($permission)) {
                return $user->all_branches ? null : $accessible;
            }
        }

        $granted = [];

        foreach ($permissions as $permission) {
            $granted = [...$granted, ...$user->branchIdsWithPermission($permission)];
        }

        return array_values(array_intersect($accessible, array_unique($granted)));
    }

    /**
     * Employees the user may see: those assigned to at least one branch of
     * the "view" scope.
     *
     * @return Builder<Employee>
     */
    public function visible(User $user): Builder
    {
        return $this->scopeQuery(Employee::query(), $this->branchScope($user, 'view'));
    }

    /**
     * Whether the employee works in at least one branch where the user holds
     * the capability.
     */
    public function reaches(User $user, Employee $employee, string $capability): bool
    {
        return $this->scopeQuery(Employee::query()->whereKey($employee->id), $this->branchScope($user, $capability))->exists();
    }

    /**
     * Whether the user holds the capability in EVERY branch of the employee
     * (a shared record is only changed by someone who covers all its
     * branches).
     */
    public function covers(User $user, Employee $employee, string $capability = 'manage'): bool
    {
        $scope = $this->branchScope($user, $capability);

        if ($scope === null) {
            return true;
        }

        return $employee->branches()->exists()
            && ! $employee->branches()->whereNotIn('branches.id', $scope)->exists();
    }

    public function current(Request $request): Branch
    {
        $branch = $this->branches->current($request);
        if ($branch === null || ! $this->branches->canAccess($request->user(), $branch)) {
            throw ValidationException::withMessages(['branch_id' => 'Selecciona una sucursal activa a la que tengas acceso.']);
        }

        return $branch->refresh();
    }

    public function currentForEmployee(Request $request, Employee $employee): Branch
    {
        $branch = $this->current($request);
        if (! $employee->branches()->whereKey($branch->id)->exists()) {
            throw ValidationException::withMessages(['branch_id' => 'La persona no está asignada a la sucursal activa. Cambia la sucursal de trabajo.']);
        }

        return $branch;
    }

    /** Rechecked after the employee lock so a concurrent reassignment cannot authorize a stale write. */
    public function authorizeOperation(User $actor, Branch $branch, Employee $employee, string $ability = 'update'): void
    {
        Gate::forUser($actor)->authorize($ability, $employee);
        if (! $this->branches->canAccess($actor, $branch) || ! Branch::query()->whereKey($branch->id)->where('is_active', true)->exists() || ! $employee->branches()->whereKey($branch->id)->exists()) {
            throw ValidationException::withMessages(['branch_id' => 'La sucursal activa debe estar accesible y asignada a esta persona.']);
        }
    }

    /**
     * @param  Builder<Employee>  $query
     * @param  list<int>|null  $scope
     * @return Builder<Employee>
     */
    private function scopeQuery(Builder $query, ?array $scope): Builder
    {
        if ($scope === null) {
            return $query;
        }

        if ($scope === []) {
            return $query->whereRaw('false');
        }

        return $query->whereHas('branches', fn (Builder $branches) => $branches->whereIn('branches.id', $scope));
    }
}
