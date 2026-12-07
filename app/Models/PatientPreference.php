<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Preferences of a patient (module 07): one row per patient, created on the
 * first save. Read by the future agenda and communications modules.
 *
 * @property int $patient_id
 * @property int|null $preferred_branch_id
 * @property string|null $contact_channel
 * @property bool $accepts_reminders
 * @property bool $accepts_marketing
 * @property CarbonImmutable|null $marketing_consent_at
 * @property string|null $notes
 * @property int|null $updated_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class PatientPreference extends Model
{
    /**
     * Contact channels with their Spanish labels.
     */
    public const CHANNELS = [
        'phone' => 'Llamada',
        'whatsapp' => 'WhatsApp',
        'email' => 'Correo electrónico',
    ];

    protected $primaryKey = 'patient_id';

    public $incrementing = false;

    /**
     * Defaults of a patient without saved preferences.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'accepts_reminders' => true,
        'accepts_marketing' => false,
    ];

    /**
     * @return BelongsTo<Patient, $this>
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function preferredBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'preferred_branch_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'accepts_reminders' => 'boolean',
            'accepts_marketing' => 'boolean',
            'marketing_consent_at' => 'datetime',
        ];
    }
}
