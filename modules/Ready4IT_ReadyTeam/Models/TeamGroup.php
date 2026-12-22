<?php

declare(strict_types=1);

namespace Modules\Ready4IT_ReadyTeam\Models;

use App\Models\Concerns\BelongsToSite;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Grupa w zespole, np. projekt albo „Organizacja wydarzeń”. */
class TeamGroup extends Model
{
    use BelongsToSite;

    protected $table = 'r4_team_groups';

    protected $fillable = ['site_id', 'name', 'order'];

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(TeamMember::class, 'r4_team_group_member', 'group_id', 'member_id')
            ->orderBy('r4_team_members.order')->orderBy('r4_team_members.name');
    }
}
