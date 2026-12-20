<?php

namespace App\SaaS\Models;

use App\Multitenancy\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Spatie\Multitenancy\Models\Concerns\UsesLandlordConnection;

/** Dziennik zdarzeń panelu SektorCMS: kto, co i przy której instalacji. */
class Activity extends Model
{
    use UsesLandlordConnection;

    public const UPDATED_AT = null;

    protected $table = 'saas_activities';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['properties' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(LandlordUser::class, 'landlord_user_id');
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public static function record(string $action, string $description, ?Tenant $tenant = null, array $properties = []): ?self
    {
        try {
            $userId = rescue(fn () => Auth::guard('landlord')->id(), null, false);

            return static::query()->create([
                'landlord_user_id' => $userId,
                'tenant_id' => $tenant?->getKey(),
                'action' => $action,
                'description' => mb_substr($description, 0, 250),
                'properties' => $properties ?: null,
                'ip' => app()->runningInConsole() ? null : request()->ip(),
            ]);
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }
}
