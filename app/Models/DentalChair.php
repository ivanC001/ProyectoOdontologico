<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\DentalChairFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A dental chair inside a room (module 06).
 *
 * @property int $id
 * @property int $dental_room_id
 * @property string $code
 * @property string $name
 * @property string|null $notes
 * @property bool $is_active
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['code', 'name', 'notes'])]
class DentalChair extends Model
{
    /** @use HasFactory<DentalChairFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * @return BelongsTo<DentalRoom, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(DentalRoom::class, 'dental_room_id');
    }

    /**
     * @return HasMany<ResourceBlock, $this>
     */
    public function blocks(): HasMany
    {
        return $this->hasMany(ResourceBlock::class);
    }

    /**
     * @return HasMany<MaintenanceRecord, $this>
     */
    public function maintenanceRecords(): HasMany
    {
        return $this->hasMany(MaintenanceRecord::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
