<?php

namespace App\Http\Controllers\Clinic;

use App\Actions\Clinic\UpdateClinicProfile;
use App\Http\Controllers\Controller;
use App\Http\Requests\Clinic\UpdateClinicRequest;
use App\Models\BusinessHour;
use App\Models\Clinic;
use App\Support\WeeklySchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ClinicController extends Controller
{
    /**
     * Show the clinic's general settings (read-only for non-administrators).
     */
    public function edit(Request $request): Response
    {
        Gate::authorize('view', Clinic::class);

        $clinic = Clinic::current();

        return Inertia::render('clinic/edit', [
            // Not "clinic": that key is the shared clinic summary.
            'clinicData' => $clinic?->only([
                'legal_name', 'trade_name', 'ruc', 'fiscal_address', 'ubigeo', 'phone', 'email', 'website',
            ]),
            'hasLogo' => $clinic?->logo_path !== null,
            'updatedAt' => $clinic?->updated_at?->toIso8601String(),
            'canUpdate' => $request->user()->can('update', Clinic::class),
            'schedule' => WeeklySchedule::toArray(BusinessHour::query()->clinicGeneral()->get()),
            // Not "regional": that key is the shared formatting settings used
            // by useRegionalFormat() on every page.
            'regionalSettings' => [
                'country' => config('regional.country'),
                'timezone' => config('regional.display_timezone'),
                'currency' => config('regional.currency'),
                'dateFormat' => config('regional.date_format'),
                'timeFormat' => config('regional.time_format'),
            ],
        ]);
    }

    /**
     * Create or update the clinic's general settings.
     */
    public function update(UpdateClinicRequest $request, UpdateClinicProfile $updateClinicProfile): RedirectResponse
    {
        $updateClinicProfile->handle(
            $request->user(),
            $request->clinicData(),
            $request->file('logo'),
            $request->boolean('remove_logo'),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Configuración de la clínica guardada.']);

        return to_route('clinic.edit');
    }
}
