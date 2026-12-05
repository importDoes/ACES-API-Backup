<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Address extends Model
{
    protected $fillable = [
        'address_number',
        'street',
        'barangay',
        'district',
        'municipality',
        'city',
        'province',
        'zip_code',
    ];

    public function userDetails(): HasOne
    {
        return $this->hasOne(UserDetail::class, 'address_id');
    }
}
