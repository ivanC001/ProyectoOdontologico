<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $employee_id
 * @property int $branch_id
 * @property string $title
 * @property string $path
 * @property string $mime_type
 * @property int $size
 * @property CarbonImmutable|null $archived_at
 */
#[Fillable(['title', 'path', 'mime_type', 'size'])]
class EmployeeDocument extends Model
{
    protected function casts(): array
    {
        return ['archived_at' => 'immutable_datetime', 'size' => 'integer'];
    }
}
