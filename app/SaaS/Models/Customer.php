<?php

namespace App\SaaS\Models;

use App\Multitenancy\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Multitenancy\Models\Concerns\UsesLandlordConnection;

/** Organizacja, która korzysta z jednej albo kilku instalacji SektorCMS. */
class Customer extends Model
{
    use UsesLandlordConnection;

    protected $table = 'saas_customers';

    protected $guarded = ['id'];

    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
