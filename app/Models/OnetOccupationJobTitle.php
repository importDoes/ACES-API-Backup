<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OnetOccupationJobTitle extends Model
{
    protected $table = 'onet_occupation_job_titles';

    protected $fillable = [
        'onet_occupation_id',
        'job_title',
        'short_title',
    ];

    public function occupation(): BelongsTo
    {
        return $this->belongsTo(OnetOccupation::class, 'onet_occupation_id');
    }
}
