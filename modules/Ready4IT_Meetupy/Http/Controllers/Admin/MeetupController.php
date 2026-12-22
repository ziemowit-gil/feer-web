<?php

declare(strict_types=1);

namespace Modules\Ready4IT_Meetupy\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Project;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Modules\Ready4IT_Meetupy\Models\Meetup;
use Modules\Ready4IT_Meetupy\Models\MeetupRegistration;
use Modules\Ready4IT_Meetupy\Models\MeetupTalk;
use Modules\Ready4IT_Meetupy\Services\Registrations;

/** Panel → Meetupy: lista wydarzeń ze stanem zapisów i formularz danych meetupu. */
class MeetupController extends Controller
{
    public function index()
    {
        $events = Event::query()->forCurrentSite()->whereNull('archived_at')->orderByDesc('starts_at')
            ->with(['meetup' => fn ($q) => $q->withCount([
                'registrations as confirmed_count' => fn ($r) => $r->where('status', MeetupRegistration::CONFIRMED),
                'registrations as waiting_count' => fn ($r) => $r->where('status', MeetupRegistration::WAITING),
            ])])
            ->paginate(30);

        return view('meetupy::admin.index', compact('events'));
    }

    public function edit(Event $event)
    {
        $meetup = Meetup::query()->with('talks')->firstOrNew(['event_id' => $event->id]);

        return view('meetupy::admin.edit', [
            'event' => $event,
            'meetup' => $meetup,
            'projects' => Project::query()->forCurrentSite()->whereNull('parent_id')->orderBy('order')->orderBy('title')->pluck('title', 'id'),
        ]);
    }

    public function update(Request $request, Event $event, Registrations $registrations)
    {
        // Puste wiersze programu pomijamy przed walidacją, żeby dodany i niewypełniony punkt nie blokował zapisu.
        $request->merge(['talks' => collect((array) $request->input('talks'))
            ->filter(fn ($t) => is_array($t) && collect($t)->except('kind')->filter(fn ($v) => filled($v))->isNotEmpty())->values()->all()]);

        $url = ['nullable', 'url:http,https', 'max:500'];
        $data = $request->validate([
            'project_id' => ['nullable', Rule::exists('projects', 'id')->where('site_id', SiteSetting::current()->id)],
            'edition' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'host_name' => ['nullable', 'string', 'max:160'],
            'host_url' => $url,
            'level' => ['nullable', Rule::in(array_keys(Meetup::LEVELS))],
            'language' => ['required', Rule::in(array_keys(Meetup::LANGUAGES))],
            'directions' => ['nullable', 'string', 'max:2000'],
            'to_bring' => ['nullable', 'string', 'max:2000'],
            'minors_info' => ['nullable', 'string', 'max:2000'],
            'live_url' => $url,
            'recording_url' => $url,
            'materials_url' => $url,
            'seats' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'opens_at' => ['nullable', 'date'],
            'closes_at' => ['nullable', 'date', 'after:opens_at'],
            'talks' => ['array', 'max:60'],
            'talks.*.kind' => ['required', Rule::in(array_keys(MeetupTalk::KINDS))],
            'talks.*.title' => ['required', 'string', 'max:200'],
            'talks.*.description' => ['nullable', 'string', 'max:3000'],
            'talks.*.speaker' => ['nullable', 'string', 'max:200'],
            'talks.*.speaker_role' => ['nullable', 'string', 'max:200'],
            'talks.*.speaker_url' => $url,
            'talks.*.starts_at' => ['nullable', 'date_format:H:i'],
            'talks.*.room' => ['nullable', 'string', 'max:100'],
        ], [
            'talks.*.title.required' => 'Każdy punkt programu musi mieć tytuł.',
            'closes_at.after' => 'Koniec zapisów musi być później niż początek.',
        ]);

        $talks = $data['talks'] ?? [];
        unset($data['talks']);
        $data['signup_enabled'] = $request->boolean('signup_enabled');
        $data['waitlist'] = $request->boolean('waitlist');

        $meetup = DB::transaction(function () use ($event, $data, $talks) {
            $meetup = Meetup::query()->updateOrCreate(['event_id' => $event->id], $data);
            $meetup->talks()->delete();
            foreach ($talks as $i => $talk) {
                $meetup->talks()->create($talk + ['order' => $i]);
            }

            return $meetup;
        });

        $promoted = $registrations->promote($meetup)->count();

        return redirect()->route('admin.meetupy.edit', $event)->with('status', 'Zapisano dane meetupu.'
            .($promoted ? ' Osoby przeniesione z listy rezerwowej: '.$promoted.'.' : ''));
    }
}
