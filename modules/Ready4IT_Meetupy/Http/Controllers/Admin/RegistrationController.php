<?php

declare(strict_types=1);

namespace Modules\Ready4IT_Meetupy\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Modules\Ready4IT_Meetupy\Models\Meetup;
use Modules\Ready4IT_Meetupy\Models\MeetupRegistration;
use Modules\Ready4IT_Meetupy\Services\Registrations;

/** Panel → Meetupy → Zapisy: lista uczestników, obecność, wypis, eksport CSV i usunięcie danych po spotkaniu. */
class RegistrationController extends Controller
{
    public function index(Event $event)
    {
        $meetup = $this->meetup($event);
        $registrations = $meetup->registrations()->orderByRaw("case status when 'confirmed' then 0 when 'waitlist' then 1 else 2 end")
            ->orderBy('created_at')->orderBy('id')->get();

        // Wydarzenie z trasy może pochodzić z pamięci podręcznej (Event::resolveRouteBinding), więc termin bierzemy z bazy.
        $event = $meetup->event;

        return view('meetupy::admin.registrations', compact('event', 'meetup', 'registrations'));
    }

    public function export(Event $event)
    {
        $rows = $this->meetup($event)->registrations()->orderBy('created_at')->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            // Komórka zaczynająca się od znaku formuły dostaje apostrof, żeby arkusz jej nie wykonał.
            $safe = fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : (string) $v;
            fputcsv($out, ['Imię i nazwisko', 'E-mail', 'Szkoła, uczelnia lub firma', 'Poniżej 18 lat', 'Potrzeby', 'Status', 'Obecność', 'Data zapisu'], ';', '"', '');
            foreach ($rows as $r) {
                fputcsv($out, array_map($safe, [$r->name, $r->email, $r->affiliation, $r->is_minor ? 'tak' : 'nie', $r->needs, $r->statusLabel(),
                    $r->attended_at ? 'tak' : 'nie', $r->created_at->format('Y-m-d H:i')]), ';', '"', '');
            }
            fclose($out);
        }, 'zapisy-'.$event->slug.'.csv', ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    public function attendance(Event $event, int $registration)
    {
        $item = $this->registration($event, $registration);
        abort_unless($item->status === MeetupRegistration::CONFIRMED, 422);
        $item->update(['attended_at' => $item->attended_at ? null : now()]);

        return back()->with('status', $item->attended_at ? 'Zaznaczono obecność: '.$item->name.'.' : 'Cofnięto obecność: '.$item->name.'.');
    }

    public function cancel(Event $event, int $registration, Registrations $registrations)
    {
        $item = $this->registration($event, $registration);
        $registrations->cancel($item);

        return back()->with('status', 'Wypisano: '.$item->name.'. Wiadomość została wysłana.');
    }

    public function destroy(Event $event, int $registration, Registrations $registrations)
    {
        $item = $this->registration($event, $registration);
        $item->delete();
        $registrations->promote($this->meetup($event));

        return back()->with('status', 'Usunięto zapis i dane tej osoby.');
    }

    /** Usunięcie danych wszystkich uczestników: dopiero po spotkaniu. */
    public function purge(Event $event)
    {
        $meetup = $this->meetup($event);
        abort_unless($meetup->event->isPast(), 422, 'Dane można usunąć dopiero po spotkaniu.');
        $count = $meetup->registrations()->delete();

        return back()->with('status', 'Usunięto dane uczestników. Liczba zapisów: '.$count.'.');
    }

    private function meetup(Event $event): Meetup
    {
        return Meetup::query()->where('event_id', $event->id)->firstOrFail();
    }

    private function registration(Event $event, int $id): MeetupRegistration
    {
        return $this->meetup($event)->registrations()->findOrFail($id);
    }
}
