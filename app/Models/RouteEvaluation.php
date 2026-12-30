<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RouteEvaluation extends Model
{
    protected $table = 'route_evaluations';

    protected $fillable = [
        'route_assessment_session_id',
        'skillup_score',
        'careerpath_score',
        'recommended_route_id',
        'evaluation_status',
        'riasec_profile',
        'instrument_version',
        'scoring_version',
        'selected_onet_soc_code',
        'score_difference',
        'explanation',
        'evaluated_at',
    ];

    protected function casts(): array
    {
        return [
            'skillup_score' => 'decimal:2',
            'careerpath_score' => 'decimal:2',
            'score_difference' => 'decimal:2',
            'evaluated_at' => 'datetime',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(
            RouteAssessmentSession::class,
            'route_assessment_session_id'
        );
    }

    public function recommendedRoute(): BelongsTo
    {
        return $this->belongsTo(
            RecommendationRoute::class,
            'recommended_route_id'
        );
    }

    public function dimensionScores(): HasMany
    {
        return $this->hasMany(
            RouteDimensionScore::class,
            'route_evaluation_id'
        );
    }

    public function recommendations(): HasMany
    {
        return $this->hasMany(
            RouteRecommendation::class,
            'route_evaluation_id'
        )->orderBy('rank');
    }

    public function learnerRoadmap(): HasOne
    {
        return $this->hasOne(
            LearnerRoadmap::class,
            'route_evaluation_id'
        )->latestOfMany(['updated_at', 'id']);
    }

    public function aiContent()
    {
        return $this->hasOne(
            RouteEvaluationAIContent::class,
            'route_evaluation_id'
        );
    }
}