<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GuidancePersonnel extends Model
{
    protected $fillable = [
        'user_id',
        'personnel_type',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function guidanceReviews(): HasMany
    {
        return $this->hasMany(GuidanceReview::class);
    }
}
