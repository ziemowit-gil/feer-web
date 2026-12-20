<?php

namespace App\SaaS\Mail;

use App\Multitenancy\Tenant;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class TenantWelcomeMail extends Mailable
{
    public function __construct(public Tenant $tenant, public string $adminName, public ?string $resetUrl) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Strona '.$this->tenant->name.' w SektorCMS jest gotowa');
    }

    public function content(): Content
    {
        return new Content(text: 'saas.mail.welcome', with: [
            'minutes' => (int) config('auth.passwords.users.expire', 60),
        ]);
    }
}
