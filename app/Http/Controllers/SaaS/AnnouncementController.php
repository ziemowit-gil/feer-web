<?php

namespace App\Http\Controllers\SaaS;

use App\Http\Controllers\Controller;
use App\Multitenancy\Tenant;
use App\SaaS\Models\Activity;
use App\SaaS\Models\Announcement;
use App\SaaS\Models\Plan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class AnnouncementController extends Controller
{
    public function index()
    {
        return view('saas.announcements.index', ['announcements' => Announcement::query()->latest('id')->paginate(50)]);
    }

    public function create()
    {
        return view('saas.announcements.form', $this->formData(new Announcement(['level' => 'info', 'audience' => 'all', 'is_active' => true])));
    }

    public function store(Request $request)
    {
        $announcement = Announcement::query()->create($this->validated($request) + ['created_by' => Auth::guard('landlord')->id()]);
        Activity::record('announcement.created', "Dodano komunikat „{$announcement->title}”");

        return redirect()->route('saas.announcements.index')->with('status', 'Dodano komunikat.');
    }

    public function edit(Announcement $announcement)
    {
        return view('saas.announcements.form', $this->formData($announcement));
    }

    public function update(Request $request, Announcement $announcement)
    {
        $announcement->update($this->validated($request));
        Activity::record('announcement.updated', "Zmieniono komunikat „{$announcement->title}”");

        return redirect()->route('saas.announcements.index')->with('status', 'Zapisano komunikat.');
    }

    public function destroy(Announcement $announcement)
    {
        $announcement->delete();
        Activity::record('announcement.deleted', "Usunięto komunikat „{$announcement->title}”");

        return redirect()->route('saas.announcements.index')->with('status', 'Usunięto komunikat.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:3000'],
            'level' => ['required', Rule::in(array_keys(Announcement::LEVELS))],
            'audience' => ['required', Rule::in(array_keys(Announcement::AUDIENCES))],
            'plan_ids' => ['nullable', 'array', 'required_if:audience,plans'],
            'plan_ids.*' => ['integer'],
            'tenant_ids' => ['nullable', 'array', 'required_if:audience,tenants'],
            'tenant_ids.*' => ['integer'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ], [
            'plan_ids.required_if' => 'Zaznacz co najmniej jeden plan.',
            'tenant_ids.required_if' => 'Zaznacz co najmniej jedną instalację.',
        ]);

        return [
            'title' => $data['title'],
            'body' => $data['body'],
            'level' => $data['level'],
            'audience' => $data['audience'],
            'audience_ids' => match ($data['audience']) {
                'plans' => array_map('intval', $data['plan_ids'] ?? []),
                'tenants' => array_map('intval', $data['tenant_ids'] ?? []),
                default => null,
            },
            'starts_at' => $data['starts_at'] ?? null,
            'ends_at' => $data['ends_at'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ];
    }

    private function formData(Announcement $announcement): array
    {
        return [
            'announcement' => $announcement,
            'plans' => Plan::query()->orderBy('sort')->get(),
            'tenants' => Tenant::query()->notArchived()->orderBy('name')->get(),
        ];
    }
}
