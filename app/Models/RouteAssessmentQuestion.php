<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RouteAssessmentQuestion extends Model
{
    protected $table = 'route_assessment_questions';

    protected $fillable = [
        'recommendation_route_id',
        'dimension_code',
        'question_text',
        'response_type',
        'is_required',
        'order_number',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
            'is_active' => 'boolean',
            'order_number' => 'integer',
        ];
    }

    public function recommendationRoute(): BelongsTo
    {
        return $this->belongsTo(
            RecommendationRoute::class,
            'recommendation_route_id'
        );
    }

    public function options(): HasMany
    {
        return $this->hasMany(
            RouteAssessmentOption::class,
            'route_assessment_question_id'
        )->orderBy('order_number');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(
            RouteAssessmentResponse::class,
            'route_assessment_question_id'
        );
    }
}