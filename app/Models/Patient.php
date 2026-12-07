<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\PatientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

/**
 * A patient of the clinic (module 07, ADR 0013): one record per person,
 * shared by every branch. Identification and contact data only; clinical
 * data belongs to later modules.
 *
 * Records are never deleted: a duplicate is merged into another patient and
 * keeps merged_into_id / merged_at (read only from then on).
 *
 * @property int $id
 * @property string $code
 * @property string $given_names
 * @property string $paternal_surname
 * @property string|null $maternal_surname
 * @property string $search_name
 * @property CarbonImmutable $birth_date
 * @property string|null $sex
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $address
 * @property string|null $address_reference
 * @property string|null $ubigeo
 * @property string|null $photo_path
 * @property int $registered_branch_id
 * @property int|null $merged_into_id
 * @property CarbonImmutable|null $merged_at
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['given_names', 'paternal_surname', 'maternal_surname', 'birth_date', 'sex', 'phone', 'email', 'address', 'address_reference', 'ubigeo'])]
class Patient extends Model
{
    /** @use HasFactory<PatientFactory> */
    use HasFactory;

    /**
     * Sex as recorded in the identity document, with its Spanish label.
     */
    public const SEXES = [
        'female' => 'Femenino',
        'male' => 'Masculino',
    ];

    public const ADULT_AGE = 18;

    /**
     * Never sent to the browser: the photo is served by an authorized route.
     *
     * @var list<string>
     */
    protected $hidden = ['photo_path'];

    /**
     * SQL that normalizes a text expression the same way as the generated
     * column search_name: lower case and without Spanish accents.
     *
     * @param  literal-string  $expression  a column or a "?" placeholder, never user input
     * @return literal-string
     */
    public static function normalizedSql(string $expression): string
    {
        return "translate(lower({$expression}), 'ÁÀÄÂÉÈËÊÍÌÏÎÓÒÖÔÚÙÜÛÑÇáàäâéèëêíìïîóòöôúùüûñç', 'aaaaeeeeiiiioooouuuuncaaaaeeeeiiiioooouuuunc')";
    }

    /**
     * Next patient code (P-000001…). Sequence values are never reused, even
     * when the transaction that took one fails.
     */
    public static function nextCode(): string
    {
        return sprintf('P-%06d', (int) DB::scalar("select nextval('patient_code_seq')"));
    }

    /**
     * Today's civil date in the clinic's time zone.
     */
    public static function today(): CarbonImmutable
    {
        return CarbonImmutable::now((string) config('regional.display_timezone'))->startOfDay();
    }

    /**
     * "Pérez García, Ana Lucía": the order used in lists.
     */
    public function listName(): string
    {
        return trim($this->paternal_surname.' '.($this->maternal_surname ?? '')).', '.$this->given_names;
    }

    /**
     * "Ana Lucía Pérez García".
     */
    public function fullName(): string
    {
        return trim($this->given_names.' '.$this->paternal_surname.' '.($this->maternal_surname ?? ''));
    }

    public function ageOn(CarbonImmutable $date): int
    {
        return (int) CarbonImmutable::parse($this->birth_date->toDateString(), $date->getTimezone())->diffInYears($date);
    }

    public function isMinor(?CarbonImmutable $today = null): bool
    {
        return $this->ageOn($today ?? self::today()) < self::ADULT_AGE;
    }

    public function isMerged(): bool
    {
        return $this->merged_into_id !== null;
    }

    /**
     * @return HasMany<PatientIdentifier, $this>
     */
    public function identifiers(): HasMany
    {
        return $this->hasMany(PatientIdentifier::class);
    }

    /**
     * @return HasOne<PatientIdentifier, $this>
     */
    public function primaryIdentifier(): HasOne
    {
        return $this->hasOne(PatientIdentifier::class)->where('is_primary', true);
    }

    /**
     * @return HasMany<PatientContact, $this>
     */
    public function contacts(): HasMany
    {
        return $this->hasMany(PatientContact::class);
    }

    /**
     * @return HasMany<PatientGuardian, $this>
     */
    public function guardians(): HasMany
    {
        return $this->hasMany(PatientGuardian::class);
    }

    /**
     * @return HasOne<PatientPreference, $this>
     */
    public function preference(): HasOne
    {
        return $this->hasOne(PatientPreference::class);
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function registeredBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'registered_branch_id');
    }

    /**
     * @return BelongsTo<Patient, $this>
     */
    public function mergedInto(): BelongsTo
    {
        return $this->belongsTo(self::class, 'merged_into_id');
    }

    /**
     * Records merged into this patient.
     *
     * @return HasMany<PatientMergeRecord, $this>
     */
    public function mergesReceived(): HasMany
    {
        return $this->hasMany(PatientMergeRecord::class, 'target_patient_id');
    }

    /**
     * @param  Builder<Patient>  $query
     */
    public function scopeNotMerged(Builder $query): void
    {
        $query->whereNull('merged_into_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'merged_at' => 'datetime',
        ];
    }
}
