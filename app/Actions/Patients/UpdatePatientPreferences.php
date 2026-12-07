<?php

namespace App\Actions\Patients;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEvent;
use App\Models\Branch;
use App\Models\Patient;
use App\Models\PatientPreference;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Saves the preferences of a patient. marketing_consent_at records when the
 * marketing consent was given and is cleared when it is withdrawn. The
 * audit log keeps the changed values except the free-text notes.
 */
class UpdatePatientPreferences
{
    private const AUDITED_ATTRIBUTES = ['preferred_branch_id', 'contact_channel', 'accepts_reminders', 'accepts_marketing'];

    public function __construct(private RecordAuditEvent $audit) {}

    /**
     * @param  array{preferred_branch_id: int|null, contact_channel: string|null, accepts_reminders: bool, accepts_marketing: bool, notes: string|null}  $data
     */
    public function handle(User $actor, Branch $branch, Patient $patient, array $data): PatientPreference
    {
        return DB::transaction(function () use ($actor, $branch, $patient, $data): PatientPreference {
            // The patient row serializes the first save (the preference row may not exist yet).
            Patient::query()->whereKey($patient->id)->lockForUpdate()->first();

            $preference = PatientPreference::query()->find($patient->id) ?? new PatientPreference;
            $isNew = ! $preference->exists;
            $hadMarketing = $preference->accepts_marketing;

            $preference->forceFill([...$data, 'patient_id' => $patient->id, 'updated_by' => $actor->id]);

            if ($data['accepts_marketing'] && ($isNew || ! $hadMarketing)) {
                $preference->marketing_consent_at = now();
            } elseif (! $data['accepts_marketing']) {
                $preference->marketing_consent_at = null;
            }

            $preference->save();

            [$old, $new] = $isNew
                ? [[], $preference->only(self::AUDITED_ATTRIBUTES)]
                : RecordAuditEvent::changes($preference, self::AUDITED_ATTRIBUTES);

            if ($isNew || $new !== [] || $preference->wasChanged('notes')) {
                $this->audit->handle($actor, AuditEvent::PatientPreferencesUpdated, $patient, $old, [
                    ...$new,
                    ...($preference->wasChanged('notes') ? ['notes_changed' => true] : []),
                ], $branch);
            }

            return $preference;
        });
    }
}
