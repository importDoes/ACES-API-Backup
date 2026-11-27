<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LearnerRoadmapStep extends Model
{
    protected $fillable = [
        'learner_roadmap_id',
        'roadmap_step_id',
        'title',
        'description',
        'step_number',
        'status',
        'target_date',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'target_date' => 'date',
            'completed_at' => 'date',
        ];
    }

    public function learnerRoadmap(): BelongsTo
    {
        return $this->belongsTo(LearnerRoadmap::class);
    }

    public function roadmapStep(): BelongsTo
    {
        return $this->belongsTo(RoadmapStep::class);
    }
}
