<?php

namespace App\Http\Controllers\Patients;

use App\Actions\Patients\FindPossibleDuplicates;
use App\Actions\Patients\SavePatient;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Patients\Concerns\PresentsPatients;
use App\Http\Requests\Patients\FilterPatientsRequest;
use App\Http\Requests\Patients\SavePatientRequest;
use App\Models\Branch;
use App\Models\Patient;
use App\Models\PatientContact;
use App\Models\PatientGuardian;
use App\Models\PatientIdentifier;
use App\Models\PatientMergeRecord;
use App\Models\PatientPreference;
use App\Services\BranchAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PatientController extends Controller
{
    use PresentsPatients;

    /**
     * The registry of the whole clinic: current records by default, or the
     * merged ones.
     */
    public function index(FilterPatientsRequest $request): Response
    {
        $search = $request->search();
        $status = $request->status();

        $patients = Patient::query()
            ->with(['primaryIdentifier', 'registeredBranch:id,code,name'])
            ->when(
                $status === 'active',
                fn (Builder $query) => $query->whereNull('merged_into_id'),
                fn (Builder $query) => $query->whereNotNull('merged_into_id'),
            )
            ->when($search !== '', fn (Builder $query) => $this->applySearch($query, $search))
            ->orderBy('paternal_surname')
            ->orderBy('maternal_surname')
            ->orderBy('given_names')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Patient $patient): array => $this->patientSummary($patient));

        return Inertia::render('patients/index', [
            'patients' => $patients,
            'filters' => ['search' => $search, 'status' => $status],
            'canCreate' => $request->user()->can('create', Patient::class),
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', Patient::class);

        return Inertia::render('patients/form', [
            'patient' => null,
            'identifiers' => [],
            'contacts' => [],
            'guardians' => [],
            'preferences' => null,
            'merges' => [],
            'duplicates' => [],
            'branches' => [],
            'options' => $this->patientOptions(),
            'limits' => $this->limits(),
            'operationBranch' => $this->operationBranch($request),
            'canUpdate' => true,
            'canMerge' => false,
        ]);
    }

    /**
     * Registers a patient. Possible duplicates must be reviewed first: they
     * are flashed to the form and the request has to be sent again with
     * confirm_duplicates.
     */
    public function store(SavePatientRequest $request, FindPossibleDuplicates $findDuplicates, SavePatient $savePatient): RedirectResponse
    {
        $data = $request->patientData();

        if (! $request->boolean('confirm_duplicates')) {
            $duplicates = $findDuplicates->handle($data);

            if ($duplicates->isNotEmpty()) {
                Inertia::flash('possibleDuplicates', $this->patientSummaries($duplicates));

                throw ValidationException::withMessages([
                    'confirm_duplicates' => 'Hay pacientes con datos parecidos. Revísalos antes de registrar uno nuevo.',
                ]);
            }
        }

        $patient = $savePatient->handle($request->user(), $request->operationBranch(), null, $data, $request->document());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Paciente registrado: {$patient->code}."]);

        return to_route('patients.show', $patient);
    }

    public function show(Request $request, Patient $patient, FindPossibleDuplicates $findDuplicates): Response
    {
        Gate::authorize('view', $patient);

        $patient->load(['registeredBranch:id,code,name', 'mergedInto', 'preference']);
        $user = $request->user();
        $canMerge = $user->can('merge', $patient);
        $preference = $patient->preference ?? new PatientPreference;

        return Inertia::render('patients/form', [
            'patient' => $this->patientDetail($patient),
            'identifiers' => $patient->identifiers()->orderByDesc('is_primary')->orderBy('id')->get()
                ->map(fn (PatientIdentifier $identifier): array => [
                    'id' => $identifier->id,
                    'type' => $identifier->type,
                    'type_label' => PatientIdentifier::TYPES[$identifier->type],
                    'number' => $identifier->number,
                    'is_primary' => $identifier->is_primary,
                ])->all(),
            'contacts' => $patient->contacts()->orderByDesc('is_emergency')->orderBy('id')->get()
                ->map(fn (PatientContact $contact): array => $contact->only(['id', 'name', 'relationship', 'phone', 'is_emergency']))->all(),
            'guardians' => $patient->guardians()->orderByDesc('is_primary')->orderBy('id')->get()
                ->map(fn (PatientGuardian $guardian): array => [
                    ...$guardian->only(['id', 'name', 'relationship', 'document_type', 'document_number', 'phone', 'email', 'is_primary']),
                    'relationship_label' => PatientGuardian::RELATIONSHIPS[$guardian->relationship],
                    'document_label' => $guardian->document_type !== null
                        ? PatientIdentifier::TYPES[$guardian->document_type].' '.$guardian->document_number
                        : null,
                ])->all(),
            'preferences' => [
                'preferred_branch_id' => $preference->preferred_branch_id,
                'contact_channel' => $preference->contact_channel,
                'accepts_reminders' => $preference->accepts_reminders,
                'accepts_marketing' => $preference->accepts_marketing,
                'marketing_consent_at' => $preference->marketing_consent_at?->toIso8601String(),
                'notes' => $preference->notes,
                'saved' => $preference->exists,
            ],
            'merges' => $patient->mergesReceived()->with(['source:id,code,given_names,paternal_surname,maternal_surname', 'performer:id,name'])
                ->orderByDesc('occurred_at')->get()
                ->map(fn (PatientMergeRecord $record): array => [
                    'id' => $record->id,
                    'source' => ['id' => $record->source->id, 'code' => $record->source->code, 'name' => $record->source->listName()],
                    'occurred_at' => $record->occurred_at->toIso8601String(),
                    'reason' => $record->reason,
                    'performed_by' => $record->performer?->name,
                ])->all(),
            'duplicates' => $canMerge ? $this->patientSummaries($findDuplicates->forPatient($patient)) : [],
            'branches' => Branch::query()
                ->where(fn ($query) => $query->where('is_active', true)
                    ->when($preference->preferred_branch_id !== null, fn ($query) => $query->orWhere('id', $preference->preferred_branch_id)))
                ->orderByDesc('is_main')->orderBy('name')
                ->get(['id', 'code', 'name', 'is_active'])
                ->map(fn (Branch $branch): array => $branch->only(['id', 'code', 'name', 'is_active']))->all(),
            'options' => $this->patientOptions(),
            'limits' => $this->limits(),
            'operationBranch' => $this->operationBranch($request),
            'canUpdate' => $user->can('update', $patient),
            'canMerge' => $canMerge,
        ]);
    }

    public function update(SavePatientRequest $request, Patient $patient, SavePatient $savePatient): RedirectResponse
    {
        $savePatient->handle($request->user(), $request->operationBranch(), $patient, $request->patientData());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Datos del paciente actualizados.']);

        return to_route('patients.show', $patient);
    }

    /**
     * @return array<string, mixed>
     */
    private function patientDetail(Patient $patient): array
    {
        $today = Patient::today();

        return [
            ...$patient->only(['id', 'code', 'given_names', 'paternal_surname', 'maternal_surname', 'sex', 'phone', 'email', 'address', 'address_reference', 'ubigeo']),
            'full_name' => $patient->fullName(),
            'birth_date' => $patient->birth_date->toDateString(),
            'age' => $patient->ageOn($today),
            'is_minor' => $patient->isMinor($today),
            'sex_label' => $patient->sex !== null ? Patient::SEXES[$patient->sex] : null,
            'photo_url' => $patient->photo_path !== null
                ? route('patients.photo.show', ['patient' => $patient->id, 'v' => $patient->updated_at?->getTimestamp()], absolute: false)
                : null,
            'registered_branch' => $patient->registeredBranch?->only(['id', 'code', 'name']),
            'created_at' => $patient->created_at?->toIso8601String(),
            'merged_into' => $patient->mergedInto !== null
                ? ['id' => $patient->mergedInto->id, 'code' => $patient->mergedInto->code, 'name' => $patient->mergedInto->listName()]
                : null,
            'merged_at' => $patient->merged_at?->toIso8601String(),
        ];
    }

    /**
     * @return array{contacts: int, guardians: int}
     */
    private function limits(): array
    {
        return ['contacts' => PatientContact::MAX_PER_PATIENT, 'guardians' => PatientGuardian::MAX_PER_PATIENT];
    }

    /**
     * The session branch where changes are recorded, and whether the user
     * may register or edit patients from it.
     *
     * @return array{id: int, code: string, name: string, allowed: bool}|null
     */
    private function operationBranch(Request $request): ?array
    {
        $branch = app(BranchAccess::class)->current($request);

        return $branch === null ? null : [
            ...$branch->only(['id', 'code', 'name']),
            'allowed' => $request->user()->hasPermission(Permission::PatientsManage, $branch),
        ];
    }

    /**
     * Code, document, name (every word, ignoring case and accents) or phone.
     *
     * @param  Builder<Patient>  $query
     */
    private function applySearch(Builder $query, string $search): void
    {
        $like = fn (string $value): string => '%'.addcslashes($value, '%_\\').'%';
        $number = PatientIdentifier::normalizeNumber($search);
        $digits = (string) preg_replace('/\D/', '', $search);
        $words = array_slice(explode(' ', $search), 0, 6);

        $query->where(function (Builder $query) use ($search, $like, $number, $digits, $words): void {
            $query->where('code', 'ilike', $like($search))
                ->orWhere(function (Builder $query) use ($like, $words): void {
                    foreach ($words as $word) {
                        $query->whereRaw('search_name like '.Patient::normalizedSql('?'), [$like($word)]);
                    }
                })
                ->when($number !== '', fn (Builder $query) => $query->orWhereHas(
                    'identifiers',
                    fn (Builder $identifiers) => $identifiers->where('number', 'like', addcslashes($number, '%_\\').'%'),
                ))
                ->when(strlen($digits) >= 6, fn (Builder $query) => $query->orWhereRaw(
                    "regexp_replace(coalesce(phone, ''), '[^0-9]', '', 'g') like ?",
                    ['%'.$digits.'%'],
                ));
        });
    }
}
