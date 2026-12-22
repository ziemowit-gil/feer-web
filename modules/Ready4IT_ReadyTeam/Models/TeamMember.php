<?php

declare(strict_types=1);

namespace Modules\Ready4IT_ReadyTeam\Models;

use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/** Osoba w zespole. */
class TeamMember extends Model implements HasMedia
{
    use BelongsToSite;
    use InteractsWithMedia;

    protected $table = 'r4_team_members';

    protected $fillable = ['site_id', 'name', 'role', 'bio', 'linkedin_url', 'is_published', 'order'];

    protected $casts = ['is_published' => 'boolean', 'order' => 'integer'];

    protected $attributes = ['is_published' => true, 'order' => 0];

    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(TeamGroup::class, 'r4_team_group_member', 'member_id', 'group_id')->orderBy('r4_team_groups.order');
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('photo')->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('webp')->format('webp')->width(900)->quality(84)->nonQueued();
    }

    public function photoUrl(): ?string
    {
        return $this->getFirstMedia('photo')?->getAvailableUrl(['webp']) ?: null;
    }

    public function initials(): string
    {
        return collect(preg_split('/\s+/u', trim($this->name)))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('');
    }
}
