<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Trace of a merge of a duplicate patient (source) into another (target),
 * module 07. Only inserted, never updated.
 *
 * @property int $id
 * @property int $source_patient_id
 * @property int $target_patient_id
 * @property int $branch_id
 * @property int|null $performed_by
 * @property string $reason
 * @property array{identifiers: list<int>, contacts: list<int>, guardians: list<int>, preferences: bool} $moved
 * @property list<string> $filled
 * @property CarbonImmutable $occurred_at
 */
class PatientMergeRecord extends Model
{
    public $timestamps = false;

    /**
     * @return BelongsTo<Patient, $this>
     */
    public function source(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'source_patient_id');
    }

    /**
     * @return BelongsTo<Patient, $this>
     */
    public function target(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'target_patient_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'moved' => 'array',
            'filled' => 'array',
            'occurred_at' => 'datetime',
        ];
    }
}
