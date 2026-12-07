<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A period [starts_at, ends_at) in which a room, a chair or an equipment
 * cannot be booked (module 06). Cancelled, never deleted. The database
 * rejects overlapping active blocks of the same resource.
 *
 * @property int $id
 * @property int $branch_id
 * @property int|null $dental_room_id
 * @property int|null $dental_chair_id
 * @property int|null $equipment_id
 * @property string $kind
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at
 * @property string|null $reason
 * @property int|null $created_by
 * @property CarbonImmutable|null $cancelled_at
 * @property int|null $cancelled_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class ResourceBlock extends Model
{
    /**
     * Kinds of block with their Spanish labels.
     */
    public const KINDS = [
        'maintenance' => 'Mantenimiento',
        'repair' => 'Reparación',
        'cleaning' => 'Limpieza o desinfección',
        'other' => 'Otro',
    ];

    /**
     * @return BelongsTo<DentalRoom, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(DentalRoom::class, 'dental_room_id');
    }

    /**
     * @return BelongsTo<DentalChair, $this>
     */
    public function chair(): BelongsTo
    {
        return $this->belongsTo(DentalChair::class, 'dental_chair_id');
    }

    /**
     * @return BelongsTo<Equipment, $this>
     */
    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Active (not cancelled) blocks overlapping [$start, $end).
     *
     * @param  Builder<ResourceBlock>  $query
     */
    public function scopeOverlapping(Builder $query, CarbonImmutable $start, CarbonImmutable $end): void
    {
        $query->whereNull('cancelled_at')
            ->where('starts_at', '<', $end->utc())
            ->where('ends_at', '>', $start->utc());
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }
}
