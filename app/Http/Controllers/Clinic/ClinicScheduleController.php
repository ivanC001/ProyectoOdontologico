<?php

namespace App\Http\Controllers\Clinic;

use App\Actions\Clinic\UpdateClinicSchedule;
use App\Http\Controllers\Controller;
use App\Http\Requests\Clinic\UpdateClinicScheduleRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class ClinicScheduleController extends Controller
{
    /**
     * Save the clinic's general business hours (inherited by every branch
     * that does not define its own schedule).
     */
    public function update(UpdateClinicScheduleRequest $request, UpdateClinicSchedule $updateClinicSchedule): RedirectResponse
    {
        $updateClinicSchedule->handle($request->user(), $request->intervals());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Horario general guardado.']);

        return to_route('clinic.edit');
    }
}
