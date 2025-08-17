<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Tymon\JWTAuth\Contracts\JWTSubject;

class UserM extends Authenticatable implements JWTSubject
{
    protected $table = 'user_m';
    protected $fillable = ['username', 'password', 'status'];

    public $timestamps = true;

    // JWT method
    public function getJWTIdentifier()
    {
        return $this->getKey(); // Mengembalikan primary key (id)
    }

    public function getJWTCustomClaims()
    {
        return []; // Bisa tambahkan claim custom kalau mau
    }
}
