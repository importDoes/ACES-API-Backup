<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GuidanceReview extends Model
{
    protected $fillable = [
        'evaluation_id',
        'guidance_personnel_id',
        'review_status',
        'comments',
        'adjustment_reason',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class);
    }

    public function guidancePersonnel(): BelongsTo
    {
        return $this->belongsTo(GuidancePersonnel::class);
    }
}
