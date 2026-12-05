<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A weekly opening interval. branch_id NULL means the clinic's general
 * schedule (inherited by branches by default).
 *
 * @property int $id
 * @property int|null $branch_id
 * @property int $weekday ISO-8601 (1 = Monday … 7 = Sunday)
 * @property string $opens_at HH:MM:SS (local civil time)
 * @property string $closes_at HH:MM:SS (local civil time)
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['weekday', 'opens_at', 'closes_at'])]
class BusinessHour extends Model
{
    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * The clinic's general schedule.
     *
     * @param  Builder<BusinessHour>  $query
     */
    public function scopeClinicGeneral(Builder $query): void
    {
        $query->whereNull('branch_id')->orderBy('weekday')->orderBy('opens_at');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'weekday' => 'integer',
        ];
    }
}
