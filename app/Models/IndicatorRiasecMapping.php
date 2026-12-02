<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IndicatorRiasecMapping extends Model
{
    protected $table = 'option_riasec_mappings';

    protected $fillable = [
        'indicators_id',
        'riasec_type_id',
        'mapping_weight',
    ];

    protected function casts(): array
    {
        return [
            'mapping_weight' => 'decimal:2',
        ];
    }

    public function indicator(): BelongsTo
    {
        return $this->belongsTo(Indicator::class, 'indicators_id');
    }

    public function riasecType(): BelongsTo
    {
        return $this->belongsTo(RiasecType::class, 'riasec_type_id');
    }
}
