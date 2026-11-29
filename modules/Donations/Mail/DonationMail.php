<?php

declare(strict_types=1);

namespace Modules\Donations\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Jeden szablon na wszystkie maile modułu: temat i treść przychodzą z panelu (E-maile / Teksty).
 * $bodyHtml — treść z edytora wizualnego już oczyszczona i ze stylami (MailTemplates); null = stary zwykły tekst.
 * $layout — logo, kolor i stopka (MailTemplates::layout()).
 */
class DonationMail extends Mailable
{
    use Queueable;

    public array $layout;

    public function __construct(public string $subjectLine, public string $bodyText, public string $mailLocale = 'pl', public ?string $bodyHtml = null, ?array $layout = null)
    {
        $this->layout = $layout ?? \Modules\Donations\Services\MailTemplates::layout();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(view: 'donations::mail.message', text: 'donations::mail.message-text');
    }
}
