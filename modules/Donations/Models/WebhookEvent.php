<?php

declare(strict_types=1);

namespace Modules\Donations\Models;

use Illuminate\Database\Eloquent\Model;

class WebhookEvent extends Model
{
    protected $table = 'dn_webhook_events';

    protected $guarded = ['id'];

    protected $casts = ['headers' => 'array', 'signature_valid' => 'boolean', 'processed_at' => 'datetime'];
}
