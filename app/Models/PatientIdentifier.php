<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An identity document of a patient (module 07). A document belongs to a
 * single patient in the whole clinic; one document per type and patient.
 *
 * @property int $id
 * @property int $patient_id
 * @property string $type
 * @property string $number
 * @property bool $is_primary
 * @property int|null $created_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class PatientIdentifier extends Model
{
    /**
     * Document types with their Spanish labels.
     */
    public const TYPES = [
        'dni' => 'DNI',
        'ce' => 'Carné de extranjería',
        'passport' => 'Pasaporte',
    ];

    /**
     * Upper case, without spaces, dots or hyphens (the stored format).
     */
    public static function normalizeNumber(string $number): string
    {
        return mb_strtoupper((string) preg_replace('/[\s.\-]+/u', '', $number));
    }

    public function label(): string
    {
        return self::TYPES[$this->type].' '.$this->number;
    }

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
