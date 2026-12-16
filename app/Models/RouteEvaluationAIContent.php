<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RouteEvaluationAIContent extends Model
{
    protected $table = 'route_evaluation_ai_contents';

    protected $fillable = [
        'route_evaluation_id',
        'provider',
        'model',
        'generation_status',
        'explanation',
        'roadmap_suggestions',
        'generated_at',
    ];

    protected function casts(): array
    {
        return [
            'roadmap_suggestions' => 'array',
            'generated_at' => 'datetime',
        ];
    }

    public function routeEvaluation(): BelongsTo
    {
        return $this->belongsTo(
            RouteEvaluation::class,
            'route_evaluation_id'
        );
    }

    public function evaluation(): BelongsTo
    {
        return $this->routeEvaluation();
    }
}
