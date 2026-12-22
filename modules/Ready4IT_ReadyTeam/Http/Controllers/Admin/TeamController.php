<?php

declare(strict_types=1);

namespace Modules\Ready4IT_ReadyTeam\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Ready4IT_ReadyTeam\Models\TeamGroup;
use Modules\Ready4IT_ReadyTeam\Models\TeamMember;

/** Panel → ReadyTeam: osoby i grupy bieżącej witryny. */
class TeamController extends Controller
{
    public function index()
    {
        return view('readyteam::admin.index', [
            'members' => TeamMember::query()->forCurrentSite()->with(['groups', 'media'])->orderBy('order')->orderBy('name')->get(),
            'groups' => $this->siteGroups()->loadCount('members'),
        ]);
    }

    public function create()
    {
        return $this->form(new TeamMember);
    }

    public function store(Request $request)
    {
        return $this->save($request, new TeamMember);
    }

    public function edit(int $member)
    {
        return $this->form($this->member($member));
    }

    public function update(Request $request, int $member)
    {
        return $this->save($request, $this->member($member));
    }

    public function destroy(int $member)
    {
        $member = $this->member($member);
        $member->delete();

        return redirect()->route('admin.readyteam.index')->with('status', 'Usunięto osobę: '.$member->name.'.');
    }

    /** Zapis wszystkich grup naraz: zmiana nazwy i kolejności, nowa grupa, usunięcie zaznaczonych (osoby zostają). */
    public function groups(Request $request)
    {
        $data = $request->validate([
            'groups' => ['array'],
            'groups.*.name' => ['required', 'string', 'max:160'],
            'groups.*.order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'groups.*.delete' => ['sometimes', 'boolean'],
            'new_group' => ['nullable', 'string', 'max:160'],
        ], ['groups.*.name.required' => 'Każda grupa musi mieć nazwę.']);

        DB::transaction(function () use ($data) {
            foreach ($this->siteGroups() as $group) {
                $row = $data['groups'][$group->id] ?? null;
                if (! $row) {
                    continue;
                }
                empty($row['delete']) ? $group->update(['name' => $row['name'], 'order' => $row['order'] ?? 0]) : $group->delete();
            }
            if (filled($data['new_group'] ?? null)) {
                TeamGroup::create(['name' => $data['new_group'], 'order' => (int) TeamGroup::query()->forCurrentSite()->max('order') + 1]);
            }
        });

        return redirect()->route('admin.readyteam.index')->with('status', 'Zapisano grupy.');
    }

    private function form(TeamMember $member)
    {
        return view('readyteam::admin.form', ['member' => $member, 'groups' => $this->siteGroups()]);
    }

    private function save(Request $request, TeamMember $member)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'role' => ['nullable', 'string', 'max:160'],
            'bio' => ['nullable', 'string', 'max:5000'],
            'linkedin_url' => ['nullable', 'url:http,https', 'max:500'],
            'order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'groups' => ['array'],
            'groups.*' => ['integer'],
            'photo' => ['nullable', 'image', 'max:6144'],
        ], ['name.required' => 'Wpisz imię i nazwisko.', 'linkedin_url.url' => 'Wklej pełny adres profilu, zaczynający się od https://.']);

        $member->fill(['is_published' => $request->boolean('is_published'), 'order' => $data['order'] ?? 0] + collect($data)->except(['groups', 'photo', 'order'])->all())->save();
        // Tylko grupy tej witryny, niezależnie od przysłanych identyfikatorów.
        $member->groups()->sync($this->siteGroups()->pluck('id')->intersect($data['groups'] ?? [])->all());

        if ($request->hasFile('photo')) {
            $member->addMediaFromRequest('photo')->toMediaCollection('photo');
        } elseif ($request->boolean('remove_photo')) {
            $member->clearMediaCollection('photo');
        }
        $member->touch();

        return redirect()->route('admin.readyteam.index')->with('status', 'Zapisano: '.$member->name.'.');
    }

    private function siteGroups()
    {
        return TeamGroup::query()->forCurrentSite()->orderBy('order')->orderBy('id')->get();
    }

    private function member(int $id): TeamMember
    {
        return TeamMember::query()->forCurrentSite()->findOrFail($id);
    }
}
