<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\DentalRoom;
use App\Models\Employee;
use App\Models\Patient;
use App\Models\Role;
use App\Models\User;
use App\Services\BranchAccess;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $clinic = Clinic::current();
        $user = $request->user();

        return [
            ...parent::share($request),
            // Clinic trade name once configured; APP_NAME until then.
            'name' => $clinic->trade_name ?? config('app.name'),
            'clinic' => [
                'configured' => $clinic !== null,
                'logoUrl' => $clinic?->logo_path !== null
                    ? route('clinic.logo', ['v' => $clinic->updated_at?->getTimestamp()], absolute: false)
                    : null,
            ],
            'auth' => [
                // Only the fields the interface needs (data minimization).
                'user' => $user?->only(['id', 'name', 'email', 'email_verified_at']),
                'can' => [
                    'manageClinic' => $user?->can('update', Clinic::class) ?? false,
                    'manageBranches' => $user?->can('create', Branch::class) ?? false,
                    'manageUsers' => $user?->can('viewAny', User::class) ?? false,
                    'manageRoles' => $user?->can('viewAny', Role::class) ?? false,
                    'viewAudit' => $user?->can('viewAny', AuditLog::class) ?? false,
                    'viewStaff' => $user?->can('viewAny', Employee::class) ?? false,
                    'viewResources' => $user?->can('viewAny', DentalRoom::class) ?? false,
                    'viewPatients' => $user?->can('viewAny', Patient::class) ?? false,
                ],
            ],
            // Branch selector of the header (only for authenticated users).
            'branchContext' => fn (): ?array => $user instanceof User ? $this->branchContext($request, $user) : null,
            'regional' => [
                'locale' => config('regional.display_locale'),
                'timezone' => config('regional.display_timezone'),
                'currency' => config('regional.currency'),
                'currencySymbol' => config('regional.currency_symbol'),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /**
     * @return array{current: array{id: int, code: string, name: string}|null, available: list<array{id: int, code: string, name: string, is_main: bool}>}
     */
    private function branchContext(Request $request, User $user): array
    {
        $branchAccess = app(BranchAccess::class);
        $current = $branchAccess->current($request);

        return [
            'current' => $current?->only(['id', 'code', 'name']),
            'available' => array_values($branchAccess->accessibleBranches($user)
                ->map(fn (Branch $branch): array => [
                    'id' => $branch->id,
                    'code' => $branch->code,
                    'name' => $branch->name,
                    'is_main' => $branch->is_main,
                ])
                ->all()),
        ];
    }
}
