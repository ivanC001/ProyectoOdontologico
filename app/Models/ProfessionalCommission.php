<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $professional_id
 * @property int $branch_id
 * @property string $percentage
 * @property CarbonImmutable $starts_on
 * @property CarbonImmutable|null $ends_on
 */
#[Fillable(['percentage', 'starts_on', 'ends_on'])]
class ProfessionalCommission extends Model
{
    protected function casts(): array
    {
        return ['percentage' => 'decimal:2', 'starts_on' => 'immutable_date', 'ends_on' => 'immutable_date'];
    }
}
