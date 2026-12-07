<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\DentalRoomFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A consulting room of a branch (module 06). Its capacity is the number of
 * active chairs.
 *
 * @property int $id
 * @property int $branch_id
 * @property string $code
 * @property string $name
 * @property string|null $description
 * @property bool $is_active
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['code', 'name', 'description'])]
class DentalRoom extends Model
{
    /** @use HasFactory<DentalRoomFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * @return HasMany<DentalChair, $this>
     */
    public function chairs(): HasMany
    {
        return $this->hasMany(DentalChair::class);
    }

    /**
     * @return HasMany<Equipment, $this>
     */
    public function equipment(): HasMany
    {
        return $this->hasMany(Equipment::class);
    }

    /**
     * Blocks of the room itself (not of its chairs).
     *
     * @return HasMany<ResourceBlock, $this>
     */
    public function blocks(): HasMany
    {
        return $this->hasMany(ResourceBlock::class);
    }

    /**
     * @param  Builder<DentalRoom>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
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
