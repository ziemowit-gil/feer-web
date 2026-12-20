<?php

namespace App\SaaS\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Spatie\Multitenancy\Models\Concerns\UsesLandlordConnection;

/** Osoba z dostępem do panelu SektorCMS (baza centralna), niezależna od kont w instalacjach. */
class LandlordUser extends Authenticatable
{
    use UsesLandlordConnection;

    protected $table = 'landlord_users';

    protected $fillable = ['name', 'email', 'password', 'is_active'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }
}
