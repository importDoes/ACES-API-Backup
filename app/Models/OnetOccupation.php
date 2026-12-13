<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OnetOccupation extends Model
{
    protected $table = 'onet_occupations';

    protected $fillable = [
        'onet_soc_code',
        'title',
        'description',
        'riasec_r',
        'riasec_i',
        'riasec_a',
        'riasec_s',
        'riasec_e',
        'riasec_c',
        'first_high_point',
        'second_high_point',
        'third_high_point',
        'is_riasec_eligible',
    ];

    protected function casts(): array
    {
        return [
            'riasec_r' => 'decimal:2',
            'riasec_i' => 'decimal:2',
            'riasec_a' => 'decimal:2',
            'riasec_s' => 'decimal:2',
            'riasec_e' => 'decimal:2',
            'riasec_c' => 'decimal:2',
            'first_high_point' => 'integer',
            'second_high_point' => 'integer',
            'third_high_point' => 'integer',
            'is_riasec_eligible' => 'boolean',
        ];
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(OnetOccupationTask::class, 'onet_occupation_id');
    }

    public function jobTitles(): HasMany
    {
        return $this->hasMany(OnetOccupationJobTitle::class, 'onet_occupation_id');
    }

    public function scopeEligibleForMatching(Builder $query): Builder
    {
        return $query->where('is_riasec_eligible', true);
    }
}
