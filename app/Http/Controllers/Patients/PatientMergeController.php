<?php

namespace App\Http\Controllers\Patients;

use App\Actions\Patients\MergePatients;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Patients\Concerns\PresentsPatients;
use App\Http\Requests\Patients\MergePatientsRequest;
use App\Models\Patient;
use App\Models\PatientIdentifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Merge of {duplicate} into {patient} (the record that is kept): comparison
 * page and confirmation. Never automatic.
 */
class PatientMergeController extends Controller
{
    use PresentsPatients;

    public function create(Request $request, Patient $patient, Patient $duplicate): Response
    {
        abort_if($patient->id === $duplicate->id, 404);
        Gate::authorize('merge', $patient);
        Gate::authorize('merge', $duplicate);

        $conflicts = MergePatients::conflicts($patient, $duplicate);

        return Inertia::render('patients/merge', [
            'target' => $this->comparison($patient),
            'source' => $this->comparison($duplicate),
            'conflicts' => $conflicts,
            'conflictMessage' => $conflicts === [] ? null : MergePatients::conflictMessage($conflicts),
            'fieldsToFill' => MergePatients::fieldsToFill($patient, $duplicate),
        ]);
    }

    public function store(MergePatientsRequest $request, Patient $patient, Patient $duplicate, MergePatients $merge): RedirectResponse
    {
        $merge->handle($request->user(), $request->operationBranch(), $patient, $duplicate, $request->reason());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Registro {$duplicate->code} fusionado en {$patient->code}."]);

        return to_route('patients.show', $patient);
    }

    /**
     * @return array<string, mixed>
     */
    private function comparison(Patient $patient): array
    {
        $patient->load(['primaryIdentifier', 'registeredBranch:id,code,name']);

        return [
            ...$this->patientSummary($patient),
            'full_name' => $patient->fullName(),
            'sex' => $patient->sex !== null ? Patient::SEXES[$patient->sex] : null,
            'email' => $patient->email,
            'address' => $patient->address,
            'address_reference' => $patient->address_reference,
            'ubigeo' => $patient->ubigeo,
            'has_photo' => $patient->photo_path !== null,
            'created_at' => $patient->created_at?->toIso8601String(),
            'identifiers' => $patient->identifiers()->orderByDesc('is_primary')->orderBy('id')->get()
                ->map(fn (PatientIdentifier $identifier): string => $identifier->label())->all(),
            'contacts_count' => $patient->contacts()->count(),
            'guardians_count' => $patient->guardians()->count(),
        ];
    }
}
