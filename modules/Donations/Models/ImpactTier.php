<?php

declare(strict_types=1);

namespace Modules\Donations\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Donations\Concerns\HasTranslations;

class ImpactTier extends Model
{
    use HasTranslations;

    protected $table = 'dn_impact_tiers';

    protected $guarded = ['id'];

    protected $casts = ['description' => 'array', 'amount' => 'integer', 'is_default' => 'boolean'];

    public function appliesTo(string $frequency): bool
    {
        return $this->frequency === 'any' || $this->frequency === $frequency;
    }
}
