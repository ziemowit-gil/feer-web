<?php

declare(strict_types=1);

namespace Modules\Donations\Models;

use App\Models\Page;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContentPage extends Model
{
    protected $table = 'dn_content_pages';

    protected $guarded = ['id'];

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class)->withoutGlobalScopes();
    }
}
