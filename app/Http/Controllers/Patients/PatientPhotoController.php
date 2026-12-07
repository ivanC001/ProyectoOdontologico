<?php

namespace App\Http\Controllers\Patients;

use App\Actions\Patients\UpdatePatientPhoto;
use App\Http\Controllers\Controller;
use App\Http\Requests\Patients\PatientOperationRequest;
use App\Http\Requests\Patients\UpdatePatientPhotoRequest;
use App\Models\Patient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Optional photo of a patient, on the private "patients" disk. It is served
 * only to users who can see the patient, never cached and never sniffed.
 */
class PatientPhotoController extends Controller
{
    public function show(Request $request, Patient $patient): BinaryFileResponse
    {
        Gate::authorize('view', $patient);

        $disk = Storage::disk(UpdatePatientPhoto::DISK);
        abort_if($patient->photo_path === null || ! $disk->exists($patient->photo_path), 404);

        $response = response()->file($disk->path($patient->photo_path), [
            'Content-Type' => $disk->mimeType($patient->photo_path) ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store',
            'Content-Disposition' => 'inline; filename="paciente-'.$patient->id.'"',
        ]);

        // BinaryFileResponse marks files as public by default.
        return $response->setPrivate();
    }

    public function store(UpdatePatientPhotoRequest $request, Patient $patient, UpdatePatientPhoto $update): RedirectResponse
    {
        $update->handle($request->user(), $request->operationBranch(), $patient, $request->photo());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Foto actualizada.']);

        return to_route('patients.show', $patient);
    }

    public function destroy(PatientOperationRequest $request, Patient $patient, UpdatePatientPhoto $update): RedirectResponse
    {
        abort_if($patient->photo_path === null, 404);

        $update->handle($request->user(), $request->operationBranch(), $patient, null);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Foto eliminada.']);

        return to_route('patients.show', $patient);
    }
}
