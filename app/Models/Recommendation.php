<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Recommendation extends Model
{
    protected $fillable = [
        'evaluation_id',
        'career_pathway_id',
        'rank',
        'compatibility_score',
        'explanation',
        'is_primary',
    ];

    protected function casts(): array
    {
        return [
            'compatibility_score' => 'decimal:2',
            'is_primary' => 'boolean',
        ];
    }

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class);
    }

    public function careerPathway(): BelongsTo
    {
        return $this->belongsTo(CareerPathway::class);
    }
}
