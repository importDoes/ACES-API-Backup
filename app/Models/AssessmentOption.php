<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentOption extends Model
{
    protected $fillable = [
        'assessment_question_id',
        'option_text',
        'score_value',
        'order_number',
    ];

    protected function casts(): array
    {
        return [
            'score_value' => 'decimal:2',
        ];
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(AssessmentQuestion::class, 'assessment_question_id');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(AssessmentResponse::class);
    }

    public function indicatorScores(): HasMany
    {
        return $this->hasMany(OptionRiasecIndicatorScore::class);
    }
}
