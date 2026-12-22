<?php

declare(strict_types=1);

namespace Modules\Ready4IT_ReadyTeam\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Modules\Ready4IT_ReadyTeam\Models\TeamGroup;

/** Publiczna strona zespołu. Wygląd należy do szablonu „ready4it”, więc w innych szablonach strony nie ma. */
class TeamController extends Controller
{
    public function __invoke()
    {
        abort_unless(SiteSetting::current()->site_template === 'ready4it', 404);

        $groups = TeamGroup::query()->forCurrentSite()->orderBy('order')->orderBy('id')
            ->with(['members' => fn ($q) => $q->where('is_published', true)->with('media')])->get()
            ->filter(fn (TeamGroup $group) => $group->members->isNotEmpty())->values();

        return view('readyteam::front.index', compact('groups'));
    }
}
