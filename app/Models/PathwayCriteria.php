<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PathwayCriteria extends Model
{
    protected $fillable = [
        'career_pathway_id',
        'indicators_id',
        'weight',
        'minimum_score',
    ];

    public function careerPathway(): BelongsTo
    {
        return $this->belongsTo(CareerPathway::class);
    }

    public function indicator(): BelongsTo
    {
        return $this->belongsTo(Indicator::class, 'indicators_id');
    }
}
