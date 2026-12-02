<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OptionRiasecIndicatorScore extends Model
{
    protected $fillable = [
        'assessment_option_id',
        'indicator_id',
        'score',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'decimal:2',
        ];
    }

    public function option(): BelongsTo
    {
        return $this->belongsTo(
            AssessmentOption::class,
            'assessment_option_id'
        );
    }

    public function indicator(): BelongsTo
    {
        return $this->belongsTo(
            Indicator::class,
            'indicator_id'
        );
    }
}
