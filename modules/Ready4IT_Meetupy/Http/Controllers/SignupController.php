<?php

declare(strict_types=1);

namespace Modules\Ready4IT_Meetupy\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Support\SpamGuard;
use Illuminate\Http\Request;
use Modules\Ready4IT_Meetupy\Models\Meetup;
use Modules\Ready4IT_Meetupy\Models\MeetupRegistration;
use Modules\Ready4IT_Meetupy\Services\Registrations;
use Modules\Ready4IT_Meetupy\Support\Ics;

/** Publiczne zapisy na meetup: formularz na stronie wydarzenia, plik kalendarza oraz podgląd i wypis z linku w wiadomości. */
class SignupController extends Controller
{
    public const ERROR_BAG = 'meetup';

    public function store(Request $request, Event $event, Registrations $registrations)
    {
        abort_unless($event->is_published, 404);
        $meetup = Meetup::query()->where('event_id', $event->id)->firstOrFail();
        abort_unless($meetup->signup_enabled, 404);

        $target = redirect()->to(site_route('events.show', $event).'#zapisy-meetup');

        $validator = validator($request->all(), [
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:190'],
            'affiliation' => ['nullable', 'string', 'max:160'],
            'needs' => ['nullable', 'string', 'max:500'],
            'is_minor' => ['sometimes', 'boolean'],
            'consent' => ['accepted'],
        ], [
            'name.required' => 'Wpisz imię i nazwisko.',
            'email.required' => 'Wpisz adres e-mail.',
            'email.email' => 'Wpisz poprawny adres e-mail, np. jan@example.pl.',
            'consent.accepted' => 'Zaznacz zgodę, żebyśmy mogli przyjąć zapis.',
        ]);
        if ($validator->fails()) {
            return $target->withErrors($validator, self::ERROR_BAG)->withInput();
        }
        $data = $validator->safe()->except('consent');
        $data['is_minor'] = $request->boolean('is_minor');

        $values = array_intersect_key($data, array_flip(['name', 'email', 'affiliation', 'needs']));
        if ($spam = SpamGuard::inspect($request, $values, 'meetup-'.$meetup->id)) {
            return $spam['silent']
                ? $target->with('meetup_signup_sent', true)
                : $target->withErrors(['spam' => $spam['message']], self::ERROR_BAG)->withInput();
        }

        if (! $registrations->register($meetup, $data)) {
            return $target->withErrors(['closed' => 'Zapisy są już zamknięte albo skończyły się miejsca.'], self::ERROR_BAG);
        }

        // Komunikat nie zdradza, czy adres był już zapisany: stan zapisu jest w wiadomości.
        return $target->with('meetup_signup_sent', true);
    }

    public function calendar(Event $event)
    {
        abort_unless($event->is_published, 404);

        return response(Ics::for($event), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="meetup.ics"',
        ]);
    }

    public function manage(MeetupRegistration $registration)
    {
        return response()->view('meetupy::manage', ['registration' => $registration->load('meetup.event')])
            ->header('X-Robots-Tag', 'noindex')->header('Referrer-Policy', 'no-referrer');
    }

    public function cancel(MeetupRegistration $registration, Registrations $registrations)
    {
        if (! $registration->meetup->event->isPast()) {
            $registrations->cancel($registration);
        }

        return redirect()->to($registration->manageUrl());
    }
}
