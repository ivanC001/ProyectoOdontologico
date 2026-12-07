<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $name
 * @property string $document_type
 * @property string $document_number
 * @property string $job_title
 * @property string|null $email
 * @property string|null $phone
 * @property bool $is_active
 * @property int $created_branch_id
 * @property CarbonImmutable|null $hired_on
 * @property CarbonImmutable|null $ended_on
 */
#[Fillable(['user_id', 'name', 'document_type', 'document_number', 'job_title', 'email', 'phone', 'hired_on', 'ended_on'])]
class Employee extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'hired_on' => 'immutable_date', 'ended_on' => 'immutable_date'];
    }

    /** @return BelongsToMany<Branch, $this> */
    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class);
    }

    /** @return HasOne<Professional, $this> */
    public function professional(): HasOne
    {
        return $this->hasOne(Professional::class);
    }

    /** @return HasMany<EmployeeAbsence, $this> */
    public function absences(): HasMany
    {
        return $this->hasMany(EmployeeAbsence::class);
    }

    /** @return HasMany<EmployeeDocument, $this> */
    public function documents(): HasMany
    {
        return $this->hasMany(EmployeeDocument::class);
    }
}
