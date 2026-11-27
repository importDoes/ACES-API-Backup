<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IndicatorRiasecMapping extends Model
{
    protected $fillable = [
        'indicators_id',
        'riasec_type_id',
        'mapping_weight',
    ];

    public function indicator(): BelongsTo
    {
        return $this->belongsTo(AssessmentIndicator::class, 'indicators_id');
    }

    public function riasecType(): BelongsTo
    {
        return $this->belongsTo(RiasecType::class);
    }
}
