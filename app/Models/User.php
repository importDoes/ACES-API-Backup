<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    protected $fillable = [
        'lrn',
        'password_hash',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'must_change_password' => 'boolean',
        'password_changed_at' => 'datetime',
        'deactivated_at' => 'datetime',
    ];

    public function userDetails(): HasOne
    {
        return $this->hasOne(UserDetail::class, 'user_id');
    }

    public function learner(): HasOne
    {
        return $this->hasOne(Learner::class, 'users_id');
    }

    public function guidancePersonnel(): HasOne
    {
        return $this->hasOne(GuidancePersonnel::class, 'user_id');
    }

    public function getAuthPassword()
    {
        return $this->password_hash;
    }

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims(): array
    {
        return [];
    }
}
