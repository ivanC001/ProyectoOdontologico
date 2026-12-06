<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A permission granted by a role. Read-only through Eloquent: the table has
 * a composite primary key, so rows are written with the query builder
 * (Role::syncPermissions).
 *
 * @property int $role_id
 * @property string $permission
 */
class RolePermission extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'role_id';

    /**
     * @return BelongsTo<Role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }
}
