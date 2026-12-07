<?php

namespace App\Actions\Patients;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEvent;
use App\Models\Branch;
use App\Models\Patient;
use App\Models\PatientContact;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Adds or edits a contact person of a patient. The audit log keeps the id
 * and whether it is an emergency contact, never the name or the phone.
 */
class SavePatientContact
{
    public function __construct(private RecordAuditEvent $audit) {}

    /**
     * @param  array{name: string, relationship: string, phone: string, is_emergency: bool}  $data
     */
    public function handle(User $actor, Branch $branch, Patient $patient, ?PatientContact $contact, array $data): PatientContact
    {
        return DB::transaction(function () use ($actor, $branch, $patient, $contact, $data): PatientContact {
            $contact ??= new PatientContact;
            $isNew = ! $contact->exists;

            $contact->fill($data);

            if ($isNew) {
                $contact->patient_id = $patient->id;
                $contact->created_by = $actor->id;
            }

            $contact->save();

            $this->audit->handle($actor, AuditEvent::PatientContactSaved, $patient, [], [
                'contact_id' => $contact->id,
                'is_emergency' => $contact->is_emergency,
                'created' => $isNew,
            ], $branch);

            return $contact;
        });
    }
}
