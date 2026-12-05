<?php

namespace App\Http\Middleware;

use App\Models\Branch;
use App\Models\Clinic;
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
                ],
            ],
            'regional' => [
                'locale' => config('regional.display_locale'),
                'timezone' => config('regional.display_timezone'),
                'currency' => config('regional.currency'),
                'currencySymbol' => config('regional.currency_symbol'),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
