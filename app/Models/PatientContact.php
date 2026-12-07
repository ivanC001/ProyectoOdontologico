<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A contact person of a patient: an emergency contact or someone else the
 * clinic may call (module 07).
 *
 * @property int $id
 * @property int $patient_id
 * @property string $name
 * @property string $relationship
 * @property string $phone
 * @property bool $is_emergency
 * @property int|null $created_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['name', 'relationship', 'phone', 'is_emergency'])]
class PatientContact extends Model
{
    public const MAX_PER_PATIENT = 5;

    /**
     * @return BelongsTo<Patient, $this>
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_emergency' => 'boolean',
        ];
    }
}
