<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RouteAssessmentSession extends Model
{
    protected $table = 'route_assessment_sessions';

    protected $fillable = [
        'learner_id',
        'status',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function learner(): BelongsTo
    {
        return $this->belongsTo(Learner::class);
    }

    public function responses(): HasMany
    {
        return $this->hasMany(
            RouteAssessmentResponse::class,
            'route_assessment_session_id'
        );
    }

    public function evaluation(): HasOne
    {
        return $this->hasOne(
            RouteEvaluation::class,
            'route_assessment_session_id'
        );
    }
}