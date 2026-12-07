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
 * Removes a contact person of a patient.
 */
class RemovePatientContact
{
    public function __construct(private RecordAuditEvent $audit) {}

    public function handle(User $actor, Branch $branch, Patient $patient, PatientContact $contact): void
    {
        DB::transaction(function () use ($actor, $branch, $patient, $contact): void {
            $contact->delete();

            $this->audit->handle($actor, AuditEvent::PatientContactRemoved, $patient, ['contact_id' => $contact->id], [], $branch);
        });
    }
}
