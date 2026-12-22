<?php

declare(strict_types=1);

namespace Modules\Ready4IT_Meetupy\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Modules\Ready4IT_Meetupy\Models\MeetupRegistration;
use Modules\Ready4IT_Meetupy\Support\Ics;

/** Wiadomość ze stanem zapisu: potwierdzenie, lista rezerwowa, zwolnione miejsce albo wypis. */
class RegistrationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public MeetupRegistration $registration, public bool $promoted = false) {}

    public function envelope(): Envelope
    {
        $title = $this->registration->meetup->event->title;

        return new Envelope(subject: match (true) {
            $this->promoted => 'Mamy dla Ciebie miejsce: '.$title,
            $this->registration->status === MeetupRegistration::WAITING => 'Lista rezerwowa: '.$title,
            $this->registration->status === MeetupRegistration::CANCELLED => 'Wypis: '.$title,
            default => 'Masz miejsce: '.$title,
        });
    }

    public function content(): Content
    {
        return new Content(view: 'meetupy::mail.registration', with: ['event' => $this->registration->meetup->event]);
    }

    /** @return array<int, Attachment> */
    public function attachments(): array
    {
        return $this->registration->status === MeetupRegistration::CONFIRMED
            ? [Attachment::fromData(fn () => Ics::for($this->registration->meetup->event), 'meetup.ics')->withMime('text/calendar')]
            : [];
    }
}
