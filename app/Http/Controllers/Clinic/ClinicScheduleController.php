<?php

namespace App\Http\Controllers\Clinic;

use App\Actions\Schedule\ReplaceBusinessHours;
use App\Http\Controllers\Controller;
use App\Http\Requests\Clinic\UpdateClinicScheduleRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class ClinicScheduleController extends Controller
{
    /**
     * Save the clinic's general business hours (inherited by every branch
     * that does not define its own schedule).
     */
    public function update(UpdateClinicScheduleRequest $request, ReplaceBusinessHours $replaceBusinessHours): RedirectResponse
    {
        $replaceBusinessHours->handle(null, $request->intervals());

        Log::info('Clinic general schedule saved', ['user_id' => $request->user()->id]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Horario general guardado.']);

        return to_route('clinic.edit');
    }
}
