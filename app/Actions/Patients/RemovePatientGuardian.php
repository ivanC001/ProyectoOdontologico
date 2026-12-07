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
 * Removes a legal representative. When it was the primary one, the oldest
 * remaining representative becomes primary.
 */
class RemovePatientGuardian
{
    public function __construct(private RecordAuditEvent $audit) {}

    public function handle(User $actor, Branch $branch, Patient $patient, PatientGuardian $guardian): void
    {
        DB::transaction(function () use ($actor, $branch, $patient, $guardian): void {
            Patient::query()->whereKey($patient->id)->lockForUpdate()->first();

            $guardian->delete();

            if ($guardian->is_primary) {
                $patient->guardians()->orderBy('id')->first()?->forceFill(['is_primary' => true])->save();
            }

            $this->audit->handle($actor, AuditEvent::PatientGuardianRemoved, $patient, [
                'guardian_id' => $guardian->id,
                'relationship' => $guardian->relationship,
            ], [], $branch);
        });
    }
}
