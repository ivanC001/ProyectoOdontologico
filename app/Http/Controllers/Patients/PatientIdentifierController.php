<?php

namespace App\Http\Controllers\Patients;

use App\Actions\Patients\RemovePatientIdentifier;
use App\Actions\Patients\SavePatientIdentifier;
use App\Http\Controllers\Controller;
use App\Http\Requests\Patients\PatientOperationRequest;
use App\Http\Requests\Patients\SavePatientIdentifierRequest;
use App\Models\Patient;
use App\Models\PatientIdentifier;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Identity documents of a patient. Routes use scoped bindings: a document
 * of another patient answers 404.
 */
class PatientIdentifierController extends Controller
{
    public function store(SavePatientIdentifierRequest $request, Patient $patient, SavePatientIdentifier $save): RedirectResponse
    {
        $save->handle($request->user(), $request->operationBranch(), $patient, null, $request->identifierData());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Documento registrado.']);

        return to_route('patients.show', $patient);
    }

    public function update(SavePatientIdentifierRequest $request, Patient $patient, PatientIdentifier $identifier, SavePatientIdentifier $save): RedirectResponse
    {
        $save->handle($request->user(), $request->operationBranch(), $patient, $identifier, $request->identifierData());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Documento actualizado.']);

        return to_route('patients.show', $patient);
    }

    public function destroy(PatientOperationRequest $request, Patient $patient, PatientIdentifier $identifier, RemovePatientIdentifier $remove): RedirectResponse
    {
        $remove->handle($request->user(), $request->operationBranch(), $patient, $identifier);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Documento eliminado.']);

        return to_route('patients.show', $patient);
    }
}
