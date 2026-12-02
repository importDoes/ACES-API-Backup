<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RouteRecommendation extends Model
{
    protected $table = 'route_recommendations';

    protected $fillable = [
        'route_evaluation_id',
        'recommendation_route_id',
        'rank',
        'compatibility_score',
        'explanation',
        'is_primary',
    ];

    protected function casts(): array
    {
        return [
            'rank' => 'integer',
            'compatibility_score' => 'decimal:2',
            'is_primary' => 'boolean',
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