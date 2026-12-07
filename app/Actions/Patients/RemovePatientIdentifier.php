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
 * Removes an identity document typed by mistake. When it was the primary
 * one, the oldest remaining document becomes primary.
 */
class RemovePatientIdentifier
{
    public function __construct(private RecordAuditEvent $audit) {}

    public function handle(User $actor, Branch $branch, Patient $patient, PatientIdentifier $identifier): void
    {
        DB::transaction(function () use ($actor, $branch, $patient, $identifier): void {
            Patient::query()->whereKey($patient->id)->lockForUpdate()->first();

            $identifier->delete();

            if ($identifier->is_primary) {
                $patient->identifiers()->orderBy('id')->first()?->forceFill(['is_primary' => true])->save();
            }

            $this->audit->handle($actor, AuditEvent::PatientIdentifierRemoved, $patient, [
                'identifier_id' => $identifier->id,
                'type' => $identifier->type,
            ], [], $branch);
        });
    }
}
