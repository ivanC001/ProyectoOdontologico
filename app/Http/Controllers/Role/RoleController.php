<?php

namespace App\Http\Controllers\Role;

use App\Actions\Role\DeleteRole;
use App\Actions\Role\SaveRole;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Role\DeleteRoleRequest;
use App\Http\Requests\Role\SaveRoleRequest;
use App\Models\Role;
use App\Models\RoleAssignment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class RoleController extends Controller
{
    /**
     * Predefined roles first (in the order of the specification), then the
     * custom ones by name.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Role::class);

        $roles = Role::query()
            ->withCount('permissions')
            // A user holding the role in two branches counts once.
            ->withCount(['assignments as users_count' => fn ($query) => $query->select(DB::raw('count(distinct user_id)'))])
            ->orderByRaw('key IS NULL')
            ->orderByRaw('CASE WHEN key IS NOT NULL THEN id END')
            ->orderBy('name')
            ->get()
            ->map(fn (Role $role): array => [
                'id' => $role->id,
                'key' => $role->key,
                'name' => $role->name,
                'description' => $role->description,
                'is_system' => $role->isSystem(),
                'is_owner' => $role->isOwner(),
                'permissions_count' => (int) $role->getAttribute('permissions_count'),
                'users_count' => (int) $role->getAttribute('users_count'),
            ]);

        return Inertia::render('roles/index', [
            'roles' => $roles,
            'canCreate' => $request->user()->can('create', Role::class),
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', Role::class);

        return Inertia::render('roles/form', [
            'role' => null,
            'permissionCatalog' => $this->permissionCatalog($request->user()),
            'holders' => [],
            'canUpdate' => true,
            'canDelete' => false,
        ]);
    }

    public function store(SaveRoleRequest $request, SaveRole $saveRole): RedirectResponse
    {
        $role = $saveRole->handle($request->user(), null, $request->roleData(), $request->permissions());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Rol {$role->name} creado."]);

        return to_route('roles.show', $role);
    }

    /**
     * Role detail: editable when the actor may manage it, read-only
     * otherwise (and always for the owner role).
     */
    public function show(Request $request, Role $role): Response
    {
        Gate::authorize('view', $role);

        $holders = $role->assignments()
            ->with(['user:id,name,email,is_active', 'branch:id,code,name,is_active'])
            ->get()
            ->sortBy(fn (RoleAssignment $assignment): string => $assignment->user->name)
            ->map(fn (RoleAssignment $assignment): array => [
                'assignment_id' => $assignment->id,
                'user' => $assignment->user->only(['id', 'name', 'email', 'is_active']),
                'branch' => $assignment->branch?->only(['id', 'code', 'name', 'is_active']),
            ])
            ->values();

        return Inertia::render('roles/form', [
            'role' => [
                'id' => $role->id,
                'key' => $role->key,
                'name' => $role->name,
                'description' => $role->description,
                'is_system' => $role->isSystem(),
                'is_owner' => $role->isOwner(),
                'permissions' => array_map(fn (Permission $permission): string => $permission->value, $role->permissionList()),
                'created_at' => $role->created_at?->toIso8601String(),
                'updated_at' => $role->updated_at?->toIso8601String(),
            ],
            'permissionCatalog' => $this->permissionCatalog($request->user()),
            'holders' => $holders,
            'canUpdate' => $request->user()->can('update', $role),
            'canDelete' => $request->user()->can('delete', $role) && $holders->isEmpty(),
        ]);
    }

    public function update(SaveRoleRequest $request, Role $role, SaveRole $saveRole): RedirectResponse
    {
        $saveRole->handle($request->user(), $role, $request->roleData(), $request->permissions());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Rol actualizado.']);

        return to_route('roles.show', $role);
    }

    public function destroy(DeleteRoleRequest $request, Role $role, DeleteRole $deleteRole): RedirectResponse
    {
        $deleteRole->handle($request->user(), $role);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Rol {$role->name} eliminado."]);

        return to_route('roles.index');
    }

    /**
     * The permission catalog, marking the permissions the actor may grant
     * (those they hold globally).
     *
     * @return list<array{value: string, label: string, description: string, module: string, branchScopable: bool, grantable: bool}>
     */
    private function permissionCatalog(User $actor): array
    {
        $held = $actor->globalPermissions();

        return array_map(
            fn (array $permission): array => $permission + [
                'grantable' => in_array(Permission::from($permission['value']), $held, true),
            ],
            Permission::catalog(),
        );
    }
}
