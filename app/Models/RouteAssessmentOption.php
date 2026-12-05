<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RouteAssessmentOption extends Model
{
    protected $table = 'route_assessment_options';

    protected $fillable = [
        'route_assessment_question_id',
        'option_label',
        'score_value',
        'order_number',
    ];

    protected function casts(): array
    {
        return [
            'score_value' => 'integer',
            'order_number' => 'integer',
        ];
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(
            RouteAssessmentQuestion::class,
            'route_assessment_question_id'
        );
    }

    public function responses(): HasMany
    {
        return $this->hasMany(
            RouteAssessmentResponse::class,
            'route_assessment_option_id'
        );
    }
}