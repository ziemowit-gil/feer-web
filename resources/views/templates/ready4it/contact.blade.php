{{--
    Kontakt w szablonie „ready4it”: granatowy pas z tytułem i adresem e-mail, pod nim formularz, a obok panel z danymi
    i osobą do kontaktu. Sekcje opcjonalne (spotkania, przesyłki, rachunki) i formularz są wspólne z pozostałymi układami.
--}}
@extends('layouts.site')

@section('title', 'Kontakt — ' . $siteSettings->site_name)
@section('meta_description', 'Skontaktuj się z ' . $siteSettings->site_name . '.')

@php
    $r4Office = $siteSettings->officeDiffersFromRegistered();
    $r4Person = \App\Models\Coordinator::query()->where('site_id', $siteSettings->id)->with('personPage')->orderBy('order')->first();
    $r4Accounts = ! empty($siteSettings->contact_bank_accounts) || filled($siteSettings->contact_bank_accounts_note);
@endphp

@section('content')
<div class="r4-scope">
    <header class="r4-hero r4-dark r4-contact-head">
        <span class="r4-ring" aria-hidden="true"></span>
        <div class="r4-wrap">
            <h1>Porozmawiajmy</h1>
            @if ($siteSettings->contact_intro)
                <div class="r4-hero-text">{!! $siteSettings->contact_intro !!}</div>
            @else
                <p class="r4-hero-text">Masz pomysł, pytanie albo chcesz zrobić coś razem? Napisz do nas.</p>
            @endif
            <div class="r4-btns">
                <a href="#formularz" class="r4-btn">Przejdź do formularza</a>
                @if ($siteSettings->contact_email)<a href="mailto:{{ $siteSettings->contact_email }}" class="r4-btn r4-btn-quiet">{{ $siteSettings->contact_email }}</a>@endif
            </div>
        </div>
    </header>

    <div class="r4-wrap r4-contact-grid">
        <div id="formularz" class="r4-form scroll-mt-24">
            @include('contact.partials.closure-notice')
            <h2 class="r4-title">Napisz do nas</h2>
            @include('contact.partials.response-time')
            @include('contact.partials.form')
        </div>

        <aside class="r4-contact-side r4-dark" aria-label="Dane kontaktowe">
            @if ($r4Person)
                <div class="r4-person">
                    @if ($r4Photo = $r4Person->photoUrl())<img src="{{ $r4Photo }}" alt="" loading="lazy">@endif
                    <div>
                        <strong>{{ $r4Person->name }}</strong>
                        @if ($r4Role = $r4Person->personPage?->person_role){{ $r4Role }}<br>@endif
                        @if ($r4Person->email)<a href="mailto:{{ $r4Person->email }}">{{ $r4Person->email }}</a>@endif
                    </div>
                </div>
            @endif
            <h2>{{ $siteSettings->site_name }}</h2>
            <dl>
                @if ($r4Address = $siteSettings->registeredAddressLine())<dt>Adres</dt><dd>{{ $r4Address }}</dd>@endif
                @if ($r4Office)<dt>Biuro</dt><dd>{{ trim($siteSettings->contact_office_building.' '.$siteSettings->officeAddressLine()) }}</dd>@endif
                @if ($siteSettings->contact_office_hours)<dt>Godziny</dt><dd>{{ $siteSettings->contact_office_hours }}</dd>@endif
                @if ($siteSettings->contact_phone)<dt>Telefon</dt><dd><a href="tel:{{ preg_replace('/[^\d+]/', '', $siteSettings->contact_phone) }}">{{ $siteSettings->contact_phone }}</a></dd>@endif
                @if ($siteSettings->contact_email)<dt>E-mail</dt><dd><a href="mailto:{{ $siteSettings->contact_email }}">{{ $siteSettings->contact_email }}</a></dd>@endif
                @if ($siteSettings->contact_edelivery_address)<dt>e-Doręczenia</dt><dd>{{ $siteSettings->contact_edelivery_address }}</dd>@endif
                @if ($siteSettings->krs_number)<dt>KRS</dt><dd>{{ $siteSettings->krs_number }}</dd>@endif
                @if ($siteSettings->nip_number)<dt>NIP</dt><dd>{{ $siteSettings->nip_number }}</dd>@endif
                @if ($siteSettings->regon_number)<dt>REGON</dt><dd>{{ $siteSettings->regon_number }}</dd>@endif
                @if ($siteSettings->bank_account_number)<dt>Numer konta</dt><dd>{{ $siteSettings->bank_account_number }}</dd>@endif
            </dl>
            @include('templates.ready4it.partials.social')
        </aside>
    </div>

    <div class="r4-wrap r4-contact-more">
        @include('partials.correspondence-note')
        @include('contact.partials.phone-book-note')
        @include('contact.partials.visit-info')
        @if ($showMeetings)
            @include('contact.partials.meetings', ['sectionStyle' => 'card'])
        @endif
        @if ($showShipping)
            @include('contact.partials.shipping', ['sectionStyle' => 'card'])
        @endif
        @if ($r4Accounts)
            @include('contact.partials.branches', ['sectionStyle' => 'card'])
            @include('contact.partials.bank-accounts', ['sectionStyle' => 'card'])
        @endif
    </div>
</div>
@include('contact.partials.copy-script')
@endsection
