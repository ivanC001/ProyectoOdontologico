<?php

namespace App\Actions\Patients;

use App\Actions\Audit\RecordAuditEvent;
use App\Enums\AuditEvent;
use App\Models\Branch;
use App\Models\Patient;
use App\Models\PatientIdentifier;
use App\Models\PatientMergeRecord;
use App\Models\PatientPreference;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Merges a duplicate patient (source) into the record that is kept (target).
 * Always a manual, authorized action with a reason (ADR 0013):
 *
 * - Documents, contacts and representatives move to the target (the
 *   target keeps its primary ones). Preferences move only if the target has
 *   none. Empty contact fields of the target take the duplicate's values.
 * - Names and birth date of the target never change.
 * - The duplicate is kept, read only, with merged_into_id / merged_at.
 * - A patient_merge_records row lists what moved; the audit log keeps codes,
 *   ids and field names only.
 *
 * Modules that add tables referencing patients (appointments, clinical
 * records…) must move their rows here as well.
 */
class MergePatients
{
    /**
     * Target fields that take the duplicate's value when empty.
     */
    private const FILLABLE_FIELDS = ['sex', 'phone', 'email', 'address', 'address_reference', 'ubigeo', 'photo_path'];

    public function __construct(private RecordAuditEvent $audit) {}

    /**
     * Labels of the document types both records have: a patient has one
     * document per type, so they would collide (and they are different
     * numbers, which suggests different people).
     *
     * @return list<string>
     */
    public static function conflicts(Patient $target, Patient $source): array
    {
        $types = $target->identifiers()->pluck('type')->intersect($source->identifiers()->pluck('type'));

        return array_values($types->map(fn (string $type): string => PatientIdentifier::TYPES[$type])->all());
    }

    /**
     * @param  list<string>  $labels
     */
    public static function conflictMessage(array $labels): string
    {
        return 'Los dos registros tienen '.implode(' y ', $labels).' distintos. Si uno está mal, corrígelo o elimínalo antes de fusionar; si son personas distintas, no los fusiones.';
    }

    /**
     * Fields of the target that will take the duplicate's value.
     *
     * @return list<string>
     */
    public static function fieldsToFill(Patient $target, Patient $source): array
    {
        return array_values(array_filter(
            self::FILLABLE_FIELDS,
            fn (string $field): bool => $target->getAttribute($field) === null && $source->getAttribute($field) !== null,
        ));
    }

    public function handle(User $actor, Branch $branch, Patient $target, Patient $source, string $reason): PatientMergeRecord
    {
        return DB::transaction(function () use ($actor, $branch, $target, $source, $reason): PatientMergeRecord {
            // Both rows locked in id order: a concurrent merge of the same
            // records waits and then sees them merged.
            $locked = Patient::query()->whereKey([$target->id, $source->id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $target = $locked->get($target->id);
            $source = $locked->get($source->id);

            if (! $target instanceof Patient || ! $source instanceof Patient || $target->isMerged() || $source->isMerged()) {
                throw ValidationException::withMessages(['reason' => 'Uno de los registros ya fue fusionado. Vuelve a abrir la ficha.']);
            }

            $conflicts = self::conflicts($target, $source);

            if ($conflicts !== []) {
                throw ValidationException::withMessages(['reason' => self::conflictMessage($conflicts)]);
            }

            $moved = [
                'identifiers' => $source->identifiers()->orderBy('id')->pluck('id')->all(),
                'contacts' => $source->contacts()->orderBy('id')->pluck('id')->all(),
                'guardians' => $source->guardians()->orderBy('id')->pluck('id')->all(),
                'preferences' => false,
            ];

            if ($target->identifiers()->where('is_primary', true)->exists()) {
                $source->identifiers()->update(['is_primary' => false]);
            }
            $source->identifiers()->update(['patient_id' => $target->id]);

            $source->contacts()->update(['patient_id' => $target->id]);

            if ($target->guardians()->where('is_primary', true)->exists()) {
                $source->guardians()->update(['is_primary' => false]);
            }
            $source->guardians()->update(['patient_id' => $target->id]);

            if (! PatientPreference::query()->whereKey($target->id)->exists() && PatientPreference::query()->whereKey($source->id)->exists()) {
                PatientPreference::query()->whereKey($source->id)->update(['patient_id' => $target->id]);
                $moved['preferences'] = true;
            }

            $filled = self::fieldsToFill($target, $source);

            if ($filled !== []) {
                foreach ($filled as $field) {
                    $target->setAttribute($field, $source->getAttribute($field));
                }

                $target->updated_by = $actor->id;
                $target->save();
            }

            $source->forceFill([
                // The photo file now belongs to the target.
                'photo_path' => in_array('photo_path', $filled, true) ? null : $source->photo_path,
                'merged_into_id' => $target->id,
                'merged_at' => now(),
                'updated_by' => $actor->id,
            ])->save();

            $record = new PatientMergeRecord;
            $record->forceFill([
                'source_patient_id' => $source->id,
                'target_patient_id' => $target->id,
                'branch_id' => $branch->id,
                'performed_by' => $actor->id,
                'reason' => $reason,
                'moved' => $moved,
                'filled' => $filled,
                'occurred_at' => now(),
            ])->save();

            $this->audit->handle($actor, AuditEvent::PatientMerged, $target, [], [
                'merge_record_id' => $record->id,
                'source_patient_id' => $source->id,
                'source_code' => $source->code,
                'moved_identifiers' => count($moved['identifiers']),
                'moved_contacts' => count($moved['contacts']),
                'moved_guardians' => count($moved['guardians']),
                'moved_preferences' => $moved['preferences'],
                'filled' => $filled,
            ], $branch);

            return $record;
        });
    }
}
