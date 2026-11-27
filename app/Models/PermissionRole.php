<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class PermissionRole extends Pivot
{
    protected $table = 'permission_roles';

    public $incrementing = true;

    protected $fillable = [
        'permission_id',
        'role_id',
    ];
}
