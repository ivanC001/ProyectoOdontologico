<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\BranchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A branch of the clinic.
 *
 * @property int $id
 * @property string $code
 * @property string $name
 * @property bool $is_main
 * @property bool $is_active
 * @property string $address
 * @property string $ubigeo
 * @property string|null $phone
 * @property string|null $email
 * @property bool $uses_clinic_schedule
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['code', 'name', 'address', 'ubigeo', 'phone', 'email', 'uses_clinic_schedule'])]
class Branch extends Model
{
    /** @use HasFactory<BranchFactory> */
    use HasFactory;

    /**
     * The branch's own business hours (ignored while it inherits the
     * clinic's general schedule).
     *
     * @return HasMany<BusinessHour, $this>
     */
    public function businessHours(): HasMany
    {
        return $this->hasMany(BusinessHour::class)->orderBy('weekday')->orderBy('opens_at');
    }

    /**
     * Business hours that actually apply to the branch: its own schedule
     * or, when it inherits, the clinic's general schedule.
     *
     * @return Collection<int, BusinessHour>
     */
    public function effectiveBusinessHours(): Collection
    {
        return $this->uses_clinic_schedule
            ? BusinessHour::query()->clinicGeneral()->get()
            : $this->businessHours()->get();
    }

    /**
     * Users explicitly assigned to the branch (users with general access
     * are not listed here).
     *
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    /**
     * @param  Builder<Branch>  $query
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
            'is_main' => 'boolean',
            'is_active' => 'boolean',
            'uses_clinic_schedule' => 'boolean',
        ];
    }
}
