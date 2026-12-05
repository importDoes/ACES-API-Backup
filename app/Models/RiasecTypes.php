<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RiasecTypes extends Model
{
    protected $table = 'riasec_types';

    protected $fillable = [
        'code',
        'name',
        'description',
    ];

    public function indicatorMappings(): HasMany
    {
        return $this->hasMany(
            IndicatorRiasecMapping::class,
            'riasec_type_id'
        );
    }
}
