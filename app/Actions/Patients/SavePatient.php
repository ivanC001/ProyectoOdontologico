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
 * Registers a patient (with an optional primary document) in the session
 * branch, or updates its identification and contact data. The audit log
 * keeps the code and the NAMES of the changed fields, never their values.
 */
class SavePatient
{
    private const FIELDS = ['given_names', 'paternal_surname', 'maternal_surname', 'birth_date', 'sex', 'phone', 'email', 'address', 'address_reference', 'ubigeo'];

    public function __construct(private RecordAuditEvent $audit) {}

    /**
     * @param  array{given_names: string, paternal_surname: string, maternal_surname: string|null, birth_date: string, sex: string|null, phone: string|null, email: string|null, address: string|null, address_reference: string|null, ubigeo: string|null}  $data
     * @param  array{type: string, number: string}|null  $document
     */
    public function handle(User $actor, Branch $branch, ?Patient $patient, array $data, ?array $document = null): Patient
    {
        return DB::transaction(function () use ($actor, $branch, $patient, $data, $document): Patient {
            $patient ??= new Patient;
            $isNew = ! $patient->exists;

            $patient->fill($data);
            $patient->updated_by = $actor->id;

            if ($isNew) {
                $patient->code = Patient::nextCode();
                $patient->registered_branch_id = $branch->id;
                $patient->created_by = $actor->id;
            }

            $patient->save();

            if ($isNew) {
                if ($document !== null) {
                    $identifier = new PatientIdentifier;
                    $identifier->forceFill([
                        'patient_id' => $patient->id,
                        'type' => $document['type'],
                        'number' => $document['number'],
                        'is_primary' => true,
                        'created_by' => $actor->id,
                    ])->save();
                }

                $this->audit->handle($actor, AuditEvent::PatientCreated, $patient, [], [
                    'code' => $patient->code,
                    'document_type' => $document['type'] ?? null,
                ], $branch);

                return $patient;
            }

            $changed = array_values(array_intersect(self::FIELDS, array_keys($patient->getChanges())));

            if ($changed !== []) {
                $this->audit->handle($actor, AuditEvent::PatientUpdated, $patient, [], ['changed' => $changed], $branch);
            }

            return $patient;
        });
    }
}
