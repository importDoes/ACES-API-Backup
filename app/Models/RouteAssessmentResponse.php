<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RouteAssessmentResponse extends Model
{
    protected $table = 'route_assessment_responses';

    protected $fillable = [
        'route_assessment_session_id',
        'route_assessment_question_id',
        'route_assessment_option_id',
        'answer_text',
        'numeric_answer',
    ];

    protected function casts(): array
    {
        return [
            'numeric_answer' => 'decimal:2',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(
            RouteAssessmentSession::class,
            'route_assessment_session_id'
        );
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(
            RouteAssessmentQuestion::class,
            'route_assessment_question_id'
        );
    }

    public function option(): BelongsTo
    {
        return $this->belongsTo(
            RouteAssessmentOption::class,
            'route_assessment_option_id'
        );
    }
}