<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RoadmapStep extends Model
{
    protected $fillable = [
        'roadmap_template_id',
        'title',
        'description',
        'step_number',
        'stage',
        'requirements',
    ];

    public function roadmapTemplate(): BelongsTo
    {
        return $this->belongsTo(RoadmapTemplate::class);
    }

    public function learnerRoadmapSteps(): HasMany
    {
        return $this->hasMany(LearnerRoadmapStep::class);
    }
}
