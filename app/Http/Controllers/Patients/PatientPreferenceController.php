<?php

namespace App\Http\Controllers\Patients;

use App\Actions\Patients\UpdatePatientPreferences;
use App\Http\Controllers\Controller;
use App\Http\Requests\Patients\UpdatePatientPreferencesRequest;
use App\Models\Patient;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class PatientPreferenceController extends Controller
{
    public function update(UpdatePatientPreferencesRequest $request, Patient $patient, UpdatePatientPreferences $update): RedirectResponse
    {
        $update->handle($request->user(), $request->operationBranch(), $patient, $request->preferenceData());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Preferencias guardadas.']);

        return to_route('patients.show', $patient);
    }
}
