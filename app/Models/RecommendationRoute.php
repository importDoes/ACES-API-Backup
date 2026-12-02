<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RecommendationRoute extends Model
{
    protected $table = 'recommendation_routes';

    protected $fillable = [
        'code',
        'name',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function questions(): HasMany
    {
        return $this->hasMany(
            RouteAssessmentQuestion::class,
            'recommendation_route_id'
        );
    }

    public function dimensionScores(): HasMany
    {
        return $this->hasMany(
            RouteDimensionScore::class,
            'recommendation_route_id'
        );
    }

    public function recommendations(): HasMany
    {
        return $this->hasMany(
            RouteRecommendation::class,
            'recommendation_route_id'
        );
    }
}