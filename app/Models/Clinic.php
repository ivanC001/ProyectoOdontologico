<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\ClinicFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * General data of the clinic. The system manages exactly one clinic; the
 * table holds at most one row (enforced by a database constraint).
 *
 * @property int $id
 * @property bool $singleton
 * @property string $legal_name
 * @property string $trade_name
 * @property string $ruc
 * @property string $fiscal_address
 * @property string $ubigeo
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $website
 * @property string|null $logo_path
 * @property int|null $updated_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['legal_name', 'trade_name', 'ruc', 'fiscal_address', 'ubigeo', 'phone', 'email', 'website'])]
class Clinic extends Model
{
    /** @use HasFactory<ClinicFactory> */
    use HasFactory;

    /**
     * The configured clinic, or null while it has not been set up.
     */
    public static function current(): ?self
    {
        return static::query()->first();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'singleton' => 'boolean',
        ];
    }
}
