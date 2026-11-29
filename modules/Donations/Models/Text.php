<?php

declare(strict_types=1);

namespace Modules\Donations\Models;

use Illuminate\Database\Eloquent\Model;

class Text extends Model
{
    protected $table = 'dn_texts';

    protected $guarded = ['id'];

    protected $casts = ['values' => 'array'];
}
