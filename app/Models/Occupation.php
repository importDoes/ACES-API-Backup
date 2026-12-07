<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Occupation extends Model
{
    protected $fillable = [
        'occupational_field_id',
        'code',
        'title',
        'description',
        'qualification_requirements',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function occupationalField(): BelongsTo
    {
        return $this->belongsTo(OccupationalField::class);
    }
}
