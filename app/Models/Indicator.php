<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Indicator extends Model
{
    protected $fillable = [
        'assessment_dimension_id',
        'name',
        'description',
        'weight',
    ];

    protected function casts(): array
    {
        return [
            'weight' => 'decimal:2',
        ];
    }

    public function dimension(): BelongsTo
    {
        return $this->belongsTo(AssessmentDimension::class, 'assessment_dimension_id');
    }

    public function questions(): HasMany
{
    return $this->hasMany(AssessmentQuestion::class, 'indicators_id');
}

    public function optionIndicatorScores(): HasMany
    {
        return $this->hasMany(OptionRiasecIndicatorScore::class);
    }

    public function pathwayCriteria(): HasMany
    {
        return $this->hasMany(PathwayCriteria::class);
    }

    public function learnerIndicatorScores(): HasMany
    {
        return $this->hasMany(LearnerIndicatorScore::class);
    }
}
