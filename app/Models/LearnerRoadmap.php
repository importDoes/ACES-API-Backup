<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LearnerRoadmap extends Model
{
    protected $fillable = [
        'evaluation_id',
        'route_evaluation_id',
        'selected_onet_soc_code',
        'roadmap_template_id',
        'status',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'date',
            'completed_at' => 'date',
        ];
    }

    // Legacy evaluation relationship.
    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class);
    }

    // New route assessment relationship.
    public function routeEvaluation(): BelongsTo
    {
        return $this->belongsTo(RouteEvaluation::class);
    }

    public function roadmapTemplate(): BelongsTo
    {
        return $this->belongsTo(RoadmapTemplate::class);
    }

    public function steps(): HasMany
    {
        return $this->hasMany(LearnerRoadmapStep::class);
    }
}
