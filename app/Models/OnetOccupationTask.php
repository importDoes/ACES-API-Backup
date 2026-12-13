<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OnetOccupationTask extends Model
{
    protected $table = 'onet_occupation_tasks';

    protected $fillable = [
        'onet_occupation_id',
        'task_id',
        'task',
        'task_type',
    ];

    public function occupation(): BelongsTo
    {
        return $this->belongsTo(OnetOccupation::class, 'onet_occupation_id');
    }
}
