<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CareerPathways extends Model
{
    protected $table = 'career_pathways';

    protected $fillable = [
        'code',
        'name',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function criteria(): HasMany
    {
        return $this->hasMany(PathwayCriteria::class, 'career_pathway_id');
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class, 'career_pathway_id');
    }

    public function recommendations(): HasMany
    {
        return $this->hasMany(Recommendation::class, 'career_pathway_id');
    }

    public function roadmapTemplates(): HasMany
    {
        return $this->hasMany(RoadmapTemplate::class, 'career_pathway_id');
    }
}
