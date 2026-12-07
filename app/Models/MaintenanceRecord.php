<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An immutable maintenance record of a chair or an equipment (module 06).
 *
 * @property int $id
 * @property int $branch_id
 * @property int|null $dental_chair_id
 * @property int|null $equipment_id
 * @property string $kind
 * @property CarbonImmutable $performed_on
 * @property string $description
 * @property string|null $provider
 * @property string|null $cost
 * @property CarbonImmutable|null $next_due_on
 * @property int|null $created_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class MaintenanceRecord extends Model
{
    /**
     * Kinds of maintenance with their Spanish labels.
     */
    public const KINDS = [
        'preventive' => 'Preventivo',
        'corrective' => 'Correctivo',
    ];

    /**
     * Subquery with the next due date (civil date) of the most recent record
     * of a chair or an equipment, for `addSelect` on their lists.
     *
     * @return Builder<self>
     */
    public static function nextDueSubquery(string $foreignKey, string $ownerColumn): Builder
    {
        return self::query()
            ->select('next_due_on')
            ->whereColumn($foreignKey, $ownerColumn)
            ->whereNotNull('next_due_on')
            ->orderByDesc('performed_on')
            ->orderByDesc('id')
            ->limit(1);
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
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'performed_on' => 'date',
            'next_due_on' => 'date',
            'cost' => 'decimal:2',
        ];
    }
}
