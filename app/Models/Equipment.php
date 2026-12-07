<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\EquipmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Equipment of a branch (module 06): fixed in a room or portable. Only
 * reservable equipment can be booked by the future agenda.
 *
 * @property int $id
 * @property int $branch_id
 * @property int|null $dental_room_id
 * @property string $code
 * @property string $name
 * @property string $kind
 * @property string|null $serial_number
 * @property bool $is_reservable
 * @property bool $is_active
 * @property string|null $notes
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['code', 'name', 'kind', 'serial_number', 'is_reservable', 'notes', 'dental_room_id'])]
class Equipment extends Model
{
    /** @use HasFactory<EquipmentFactory> */
    use HasFactory;

    /**
     * Kinds of equipment with their Spanish labels.
     */
    public const KINDS = [
        'imaging' => 'Imagenología',
        'sterilization' => 'Esterilización',
        'surgical' => 'Cirugía',
        'diagnostic' => 'Diagnóstico',
        'other' => 'Otro',
    ];

    protected $table = 'equipment';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
        'is_reservable' => false,
    ];

    /**
     * @return BelongsTo<Branch, $this>
     */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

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
            'is_reservable' => 'boolean',
        ];
    }
}
