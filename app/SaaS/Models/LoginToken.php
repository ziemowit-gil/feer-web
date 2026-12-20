<?php

namespace App\SaaS\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Multitenancy\Models\Concerns\UsesLandlordConnection;

/** Jednorazowy link logowania z panelu SektorCMS do panelu instalacji (przechowujemy tylko skrót). */
class LoginToken extends Model
{
    use UsesLandlordConnection;

    public const UPDATED_AT = null;

    protected $table = 'saas_login_tokens';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'used_at' => 'datetime'];
    }
}
