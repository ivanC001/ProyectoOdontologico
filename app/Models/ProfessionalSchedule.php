<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $professional_id
 * @property int $branch_id
 * @property int $weekday
 * @property string $opens_at
 * @property string $closes_at
 */
#[Fillable(['branch_id', 'weekday', 'opens_at', 'closes_at'])]
class ProfessionalSchedule extends Model
{
    protected function casts(): array
    {
        return ['weekday' => 'integer'];
    }
}
