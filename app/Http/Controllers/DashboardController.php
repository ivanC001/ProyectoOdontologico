<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Initial administrative dashboard.
     *
     * It only reports real, already available information. Clinical and
     * financial indicators are rendered as "not available" until their
     * modules exist; no statistics are invented.
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('dashboard/index', [
            'system' => [
                'environment' => app()->environment(),
                'emailVerified' => $user->hasVerifiedEmail(),
                'twoFactorEnabled' => $user->hasEnabledTwoFactorAuthentication(),
            ],
            'branches' => [
                'active' => Branch::query()->active()->count(),
                'total' => Branch::query()->count(),
                'main' => Branch::query()->where('is_main', true)->value('name'),
            ],
        ]);
    }
}
