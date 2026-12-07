<?php

namespace App\Actions\Patients;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEvent;
use App\Models\Branch;
use App\Models\Patient;
use App\Models\PatientIdentifier;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Adds or corrects an identity document of a patient. The first document is
 * always the primary one; marking another as primary unmarks the previous
 * one. The audit log keeps the document TYPE, never its number.
 */
class SavePatientIdentifier
{
    public function __construct(private RecordAuditEvent $audit) {}

    /**
     * @param  array{type: string, number: string, is_primary: bool}  $data
     */
    public function handle(User $actor, Branch $branch, Patient $patient, ?PatientIdentifier $identifier, array $data): PatientIdentifier
    {
        return DB::transaction(function () use ($actor, $branch, $patient, $identifier, $data): PatientIdentifier {
            // Serializes changes of the primary document of this patient.
            Patient::query()->whereKey($patient->id)->lockForUpdate()->first();

            $identifier ??= new PatientIdentifier;
            $isNew = ! $identifier->exists;
            $hasOthers = $patient->identifiers()->when(! $isNew, fn ($query) => $query->whereKeyNot($identifier->id))->exists();
            // The primary document stays primary until another one is marked:
            // a patient with documents always has a primary one.
            $isPrimary = $data['is_primary'] || ! $hasOthers || ($identifier->is_primary ?? false);

            if ($isPrimary) {
                $patient->identifiers()
                    ->when(! $isNew, fn ($query) => $query->whereKeyNot($identifier->id))
                    ->update(['is_primary' => false]);
            }

            $identifier->forceFill([
                'patient_id' => $patient->id,
                'type' => $data['type'],
                'number' => $data['number'],
                'is_primary' => $isPrimary,
            ]);

            if ($isNew) {
                $identifier->created_by = $actor->id;
            }

            $identifier->save();

            $this->audit->handle($actor, AuditEvent::PatientIdentifierSaved, $patient, [], [
                'identifier_id' => $identifier->id,
                'type' => $identifier->type,
                'is_primary' => $identifier->is_primary,
                'created' => $isNew,
            ], $branch);

            return $identifier;
        });
    }
}
