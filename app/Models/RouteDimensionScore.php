<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RouteDimensionScore extends Model
{
    protected $table = 'route_dimension_scores';

    protected $fillable = [
        'route_evaluation_id',
        'recommendation_route_id',
        'dimension_code',
        'raw_score',
        'weight',
        'weighted_score',
    ];

    protected function casts(): array
    {
        return [
            'raw_score' => 'decimal:2',
            'weight' => 'decimal:2',
            'weighted_score' => 'decimal:2',
        ];
    }

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(
            RouteEvaluation::class,
            'route_evaluation_id'
        );
    }

    public function recommendationRoute(): BelongsTo
    {
        return $this->belongsTo(
            RecommendationRoute::class,
            'recommendation_route_id'
        );
    }
}