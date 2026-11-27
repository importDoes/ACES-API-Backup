<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Evaluation extends Model
{
    protected $fillable = [
        'assessment_session_id',
        'career_pathway_id',
        'overall_score',
        'evaluated_at',
    ];

    protected function casts(): array
    {
        return [
            'overall_score' => 'decimal:2',
            'evaluated_at' => 'datetime',
        ];
    }

    public function assessmentSession(): BelongsTo
    {
        return $this->belongsTo(AssessmentSession::class);
    }

    public function careerPathway(): BelongsTo
    {
        return $this->belongsTo(CareerPathway::class);
    }

    public function scores(): HasMany
    {
        return $this->hasMany(EvaluationScore::class);
    }

    public function recommendations(): HasMany
    {
        return $this->hasMany(Recommendation::class);
    }

    public function guidanceReview(): HasOne
    {
        return $this->hasOne(GuidanceReview::class);
    }

    public function learnerRoadmap(): HasOne
    {
        return $this->hasOne(LearnerRoadmap::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(LearnerReport::class);
    }
}
