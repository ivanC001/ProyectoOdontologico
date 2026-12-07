<?php

namespace App\Http\Controllers\Patients;

use App\Actions\Patients\RemovePatientGuardian;
use App\Actions\Patients\SavePatientGuardian;
use App\Http\Controllers\Controller;
use App\Http\Requests\Patients\PatientOperationRequest;
use App\Http\Requests\Patients\SavePatientGuardianRequest;
use App\Models\Patient;
use App\Models\PatientGuardian;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Legal representatives of a patient (scoped bindings: another patient's
 * representative answers 404).
 */
class PatientGuardianController extends Controller
{
    public function store(SavePatientGuardianRequest $request, Patient $patient, SavePatientGuardian $save): RedirectResponse
    {
        $save->handle($request->user(), $request->operationBranch(), $patient, null, $request->guardianData(), $request->boolean('is_primary'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Representante registrado.']);

        return to_route('patients.show', $patient);
    }

    public function update(SavePatientGuardianRequest $request, Patient $patient, PatientGuardian $guardian, SavePatientGuardian $save): RedirectResponse
    {
        $save->handle($request->user(), $request->operationBranch(), $patient, $guardian, $request->guardianData(), $request->boolean('is_primary'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Representante actualizado.']);

        return to_route('patients.show', $patient);
    }

    public function destroy(PatientOperationRequest $request, Patient $patient, PatientGuardian $guardian, RemovePatientGuardian $remove): RedirectResponse
    {
        $remove->handle($request->user(), $request->operationBranch(), $patient, $guardian);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Representante eliminado.']);

        return to_route('patients.show', $patient);
    }
}
