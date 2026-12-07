<?php

namespace App\Http\Controllers\Patients;

use App\Actions\Patients\RemovePatientContact;
use App\Actions\Patients\SavePatientContact;
use App\Http\Controllers\Controller;
use App\Http\Requests\Patients\PatientOperationRequest;
use App\Http\Requests\Patients\SavePatientContactRequest;
use App\Models\Patient;
use App\Models\PatientContact;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Contact people of a patient (scoped bindings: another patient's contact
 * answers 404).
 */
class PatientContactController extends Controller
{
    public function store(SavePatientContactRequest $request, Patient $patient, SavePatientContact $save): RedirectResponse
    {
        $save->handle($request->user(), $request->operationBranch(), $patient, null, $request->contactData());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Contacto registrado.']);

        return to_route('patients.show', $patient);
    }

    public function update(SavePatientContactRequest $request, Patient $patient, PatientContact $contact, SavePatientContact $save): RedirectResponse
    {
        $save->handle($request->user(), $request->operationBranch(), $patient, $contact, $request->contactData());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Contacto actualizado.']);

        return to_route('patients.show', $patient);
    }

    public function destroy(PatientOperationRequest $request, Patient $patient, PatientContact $contact, RemovePatientContact $remove): RedirectResponse
    {
        $remove->handle($request->user(), $request->operationBranch(), $patient, $contact);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Contacto eliminado.']);

        return to_route('patients.show', $patient);
    }
}
