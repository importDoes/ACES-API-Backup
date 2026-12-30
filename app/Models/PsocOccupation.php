<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PsocOccupation extends Model
{
    protected $table = 'psoc_occupations';

    protected $fillable = [
        'source_id',
        'unit_code',
        'unit_title',
        'unit_desc',
        'minor_code',
        'minor_title',
        'minor_desc',
        'submajor_code',
        'submajor_title',
        'submajor_desc',
        'major_code',
        'major_title',
        'major_desc',
        'version',
    ];
}
