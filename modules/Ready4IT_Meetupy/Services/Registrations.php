<?php

declare(strict_types=1);

namespace Modules\Ready4IT_Meetupy\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Modules\Ready4IT_Meetupy\Mail\RegistrationMail;
use Modules\Ready4IT_Meetupy\Models\Meetup;
use Modules\Ready4IT_Meetupy\Models\MeetupRegistration;

/** Zapisy, wypisy i przesuwanie listy rezerwowej. Blokada wiersza meetupu pilnuje limitu przy równoczesnych zapisach. */
class Registrations
{
    /** Null, gdy w chwili zapisu nie ma już miejsca ani listy rezerwowej. */
    public function register(Meetup $meetup, array $data): ?MeetupRegistration
    {
        $data['email'] = mb_strtolower(trim($data['email']));

        $registration = DB::transaction(function () use ($meetup, $data) {
            $locked = Meetup::query()->lockForUpdate()->findOrFail($meetup->id);
            $existing = $locked->registrations()->where('email', $data['email'])->first();

            // Ponowny zapis na ten sam adres nie zmienia danych, tylko wysyła wiadomość ze statusem jeszcze raz.
            if ($existing && $existing->status !== MeetupRegistration::CANCELLED) {
                return $existing;
            }
            if (! $locked->acceptsSignups()) {
                return null;
            }

            $values = $data + ['consented_at' => now(), 'attended_at' => null];
            $values['status'] = $locked->signupState() === 'waitlist' ? MeetupRegistration::WAITING : MeetupRegistration::CONFIRMED;

            if ($existing) {
                // Osoba wypisana wraca na koniec kolejki.
                $existing->forceFill($values + ['created_at' => now()])->save();

                return $existing;
            }

            return $locked->registrations()->create($values);
        });

        if ($registration) {
            $this->notify($registration);
        }

        return $registration;
    }

    public function cancel(MeetupRegistration $registration): void
    {
        $changed = DB::transaction(function () use ($registration) {
            Meetup::query()->lockForUpdate()->findOrFail($registration->meetup_id);
            $registration->refresh();
            if ($registration->status === MeetupRegistration::CANCELLED) {
                return false;
            }
            $registration->update(['status' => MeetupRegistration::CANCELLED, 'attended_at' => null]);

            return true;
        });

        if ($changed) {
            $this->notify($registration);
            $this->promote($registration->meetup);
        }
    }

    /** Przenosi osoby z listy rezerwowej na wolne miejsca (po wypisie, usunięciu zapisu albo zwiększeniu limitu). */
    public function promote(Meetup $meetup): Collection
    {
        $promoted = DB::transaction(function () use ($meetup) {
            $locked = Meetup::query()->lockForUpdate()->findOrFail($meetup->id);
            if (! $locked->event || $locked->event->isPast()) {
                return collect();
            }
            $free = $locked->freeSeats();
            $waiting = $locked->registrations()->where('status', MeetupRegistration::WAITING)
                ->orderBy('created_at')->orderBy('id')
                ->when($free !== null, fn ($q) => $q->limit($free))
                ->get();
            if ($free === 0) {
                return collect();
            }
            $waiting->each->update(['status' => MeetupRegistration::CONFIRMED]);

            return $waiting;
        });

        $promoted->each(fn (MeetupRegistration $r) => $this->notify($r, true));

        return $promoted;
    }

    /** Awaria poczty nie cofa zapisu: zostaje w panelu, a błąd trafia do logów. */
    private function notify(MeetupRegistration $registration, bool $promoted = false): void
    {
        try {
            Mail::to($registration->email)->send(new RegistrationMail($registration, $promoted));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
