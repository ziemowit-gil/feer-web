<?php

declare(strict_types=1);

namespace Modules\Donations\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentEvent extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'dn_payment_events';

    protected $guarded = ['id'];
}
