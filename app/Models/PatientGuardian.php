<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A legal representative of a patient (module 07). Registering one does not
 * validate the representation: consents and the patient portal will.
 *
 * @property int $id
 * @property int $patient_id
 * @property string $name
 * @property string $relationship
 * @property string|null $document_type
 * @property string|null $document_number
 * @property string|null $phone
 * @property string|null $email
 * @property bool $is_primary
 * @property int|null $created_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['name', 'relationship', 'document_type', 'document_number', 'phone', 'email'])]
class PatientGuardian extends Model
{
    public const MAX_PER_PATIENT = 4;

    /**
     * Relationships with their Spanish labels.
     */
    public const RELATIONSHIPS = [
        'mother' => 'Madre',
        'father' => 'Padre',
        'legal_guardian' => 'Tutor legal',
        'other' => 'Otro representante',
    ];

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
            'is_primary' => 'boolean',
        ];
    }
}
