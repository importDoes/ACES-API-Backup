<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RoadmapTemplate extends Model
{
    protected $fillable = [
        'career_pathway_id',
        'recommendation_route_id',
        'title',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    // Legacy pathway relationship.
    public function careerPathway(): BelongsTo
    {
        return $this->belongsTo(CareerPathway::class);
    }

    // New SkillUp Path / CareerPath relationship.
    public function recommendationRoute(): BelongsTo
    {
        return $this->belongsTo(RecommendationRoute::class);
    }

    public function steps(): HasMany
    {
        return $this->hasMany(RoadmapStep::class);
    }

    public function learnerRoadmaps(): HasMany
    {
        return $this->hasMany(LearnerRoadmap::class);
    }
}
