<?php

namespace App\Actions\Patients;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEvent;
use App\Models\Branch;
use App\Models\Patient;
use App\Models\PatientGuardian;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Adds or edits a legal representative of a patient. The first one is the
 * primary representative; marking another one unmarks the previous one.
 * The audit log keeps the id and the relationship, never personal data.
 */
class SavePatientGuardian
{
    public function __construct(private RecordAuditEvent $audit) {}

    /**
     * @param  array{name: string, relationship: string, document_type: string|null, document_number: string|null, phone: string|null, email: string|null}  $data
     */
    public function handle(User $actor, Branch $branch, Patient $patient, ?PatientGuardian $guardian, array $data, bool $isPrimary): PatientGuardian
    {
        return DB::transaction(function () use ($actor, $branch, $patient, $guardian, $data, $isPrimary): PatientGuardian {
            // Serializes changes of the primary representative of this patient.
            Patient::query()->whereKey($patient->id)->lockForUpdate()->first();

            $guardian ??= new PatientGuardian;
            $isNew = ! $guardian->exists;
            $hasOthers = $patient->guardians()->when(! $isNew, fn ($query) => $query->whereKeyNot($guardian->id))->exists();
            // The primary representative stays primary until another one is marked.
            $isPrimary = $isPrimary || ! $hasOthers || ($guardian->is_primary ?? false);

            if ($isPrimary) {
                $patient->guardians()
                    ->when(! $isNew, fn ($query) => $query->whereKeyNot($guardian->id))
                    ->update(['is_primary' => false]);
            }

            $guardian->fill($data);
            $guardian->is_primary = $isPrimary;

            if ($isNew) {
                $guardian->patient_id = $patient->id;
                $guardian->created_by = $actor->id;
            }

            $guardian->save();

            $this->audit->handle($actor, AuditEvent::PatientGuardianSaved, $patient, [], [
                'guardian_id' => $guardian->id,
                'relationship' => $guardian->relationship,
                'is_primary' => $guardian->is_primary,
                'created' => $isNew,
            ], $branch);

            return $guardian;
        });
    }
}
