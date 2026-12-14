{{--
    Moduł Kontakt — wariant strony /kontakt „Z zespołem” (contact_layout = team):
    dane kontaktowe obok formularza „Napisz do nas”, pod spodem „Szczegółowy kontakt”: osoby z książki telefonicznej
    (panel → Książka telefoniczna) z zakresem spraw, telefonem i adresem e-mail, pogrupowane działami.
    Gdy w książce włączono ukrywanie numerów, osoby mają tu sam adres e-mail.

    Style w bloku <style> (klasy ct-*), żeby wygląd nie zależał od przebudowy Tailwinda na serwerze.
    Płasko, kolory marki; tekst #1D1D1A i #374151 na białym i #F3F4F6 ≥ 7:1, linki podkreślone, widoczny fokus.
--}}
@extends('layouts.site')

@section('title', 'Kontakt — ' . $siteSettings->site_name)
@section('meta_description', 'Skontaktuj się z ' . $siteSettings->site_name . ': adres, telefon, formularz i osoby kontaktowe.')

@section('breadcrumbs')
    @include('partials.breadcrumbs', ['items' => [['label' => 'Kontakt']]])
@endsection

@section('content')
    @php
        $hasOffice = $siteSettings->officeDiffersFromRegistered();
        $mainPhone = trim((string) $siteSettings->contact_phone);
        $mainTel = preg_replace('/[^0-9+]/', '', $mainPhone);
        $hideNumbers = (bool) $siteSettings->phonebook_hide_numbers;
        $people = collect($teamContacts ?? [])->filter(fn ($p) => filled($p['name'] ?? null));
        if (($siteSettings->phonebook_sort ?: 'manual') === 'alpha') {
            $people = $people->sortBy(fn ($p) => mb_strtolower($p['name']), SORT_NATURAL | SORT_FLAG_CASE);
        }
        $groups = $people->groupBy(fn ($p) => trim((string) ($p['group'] ?? '')));
        $grouped = $groups->keys()->filter(fn ($g) => $g !== '')->isNotEmpty();
        // Przycisk do książki telefonicznej: moduł z wpisami albo opublikowana strona książki (jak w pozostałych wariantach).
        $phoneBook = \Modules\Contact\Support\ContactSections::phoneBook($siteSettings);
        $phoneBookUrl = $phoneBook['url'] ?? null;
        $phoneBookTitle = $phoneBook['title'] ?? 'Książka telefoniczna';
    @endphp

    <style>
        .ct-wrap { max-width: 72rem; margin: 0 auto; padding: 2.5rem 1rem 3.5rem; color: #1d1d1a; }
        .ct-h1 { font-size: 2.25rem; font-weight: 800; line-height: 1.15; }
        .ct-intro { margin-top: 1rem; max-width: 46rem; }
        .ct-top { display: grid; gap: 2.5rem; margin-top: 2.5rem; }
        @media (min-width: 60rem) { .ct-top { grid-template-columns: minmax(0, 5fr) minmax(0, 7fr); gap: 3.5rem; align-items: start; } }
        .ct-h2 { font-size: 1.625rem; font-weight: 800; line-height: 1.2; }
        .ct-bar { display: block; width: 2.5rem; height: .25rem; margin-top: .625rem; background: var(--color-brand, #1e6dff); }
        .ct-org { margin-top: 1.25rem; font-size: 1.125rem; font-weight: 700; }
        .ct-data { margin: 1.25rem 0 0; display: grid; gap: 1.25rem; }
        .ct-data dt { font-size: .8125rem; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; color: #374151; }
        .ct-data dd { margin: .25rem 0 0; line-height: 1.6; }
        .ct-big { font-size: 1.375rem; font-weight: 800; }
        .ct-note { display: block; margin-top: .25rem; color: #374151; }
        .ct-link { color: var(--color-brand-dark, #1752bf); font-weight: 700; text-decoration: underline; text-underline-offset: .2em; overflow-wrap: anywhere; }
        .ct-link:hover { color: #1d1d1a; }
        .ct-link:focus-visible { outline: 3px solid var(--color-brand-dark, #1752bf); outline-offset: 2px; border-radius: .125rem; }
        .ct-book { margin-top: 1.75rem; }
        .ct-btn { display: inline-flex; min-height: 2.75rem; align-items: center; gap: .625rem; border-radius: .5rem; padding: .625rem 1.25rem; background: var(--color-brand-dark, #1752bf); color: #fff; font-weight: 700; text-decoration: none; }
        .ct-btn:hover { background: #1d1d1a; color: #fff; }
        .ct-btn:focus-visible { outline: 3px solid var(--color-brand-dark, #1752bf); outline-offset: 3px; }
        .ct-form { background: #f3f4f6; border-radius: .75rem; padding: 1.5rem; }
        @media (min-width: 48rem) { .ct-form { padding: 2rem; } }
        .ct-form-lead { margin: .875rem 0 1.25rem; color: #374151; }
        .ct-team { margin-top: 4rem; }
        .ct-team-lead { margin-top: 1rem; max-width: 46rem; color: #374151; }
        .ct-group-h { margin-top: 2.25rem; font-size: 1.25rem; font-weight: 800; }
        .ct-people { list-style: none; margin: 1.25rem 0 0; padding: 0; display: grid; gap: 1rem; grid-template-columns: repeat(auto-fill, minmax(17rem, 1fr)); }
        .ct-person { background: #f3f4f6; border-radius: .75rem; padding: 1.25rem; }
        .ct-person-name { font-size: 1.125rem; font-weight: 800; line-height: 1.3; }
        .ct-person-role { margin-top: .25rem; font-weight: 600; color: #374151; }
        .ct-person-topic { margin-top: .5rem; line-height: 1.5; }
        .ct-person-contact { list-style: none; margin: .875rem 0 0; padding: 0; display: grid; gap: .375rem; }
        .ct-person-hours { margin-top: .5rem; font-size: .9375rem; color: #374151; }
        .ct-rest { margin-top: 3rem; }
    </style>

    <div class="ct-wrap">
        <h1 class="ct-h1">Kontakt</h1>
        @if ($siteSettings->contact_intro)
            <div class="prose ct-intro">{!! $siteSettings->contact_intro !!}</div>
        @endif

        @include('contact.partials.closure-notice')
        @include('partials.correspondence-note')

        <div class="ct-top">
            <section aria-labelledby="ct-dane">
                <h2 id="ct-dane" class="ct-h2">Dane kontaktowe</h2>
                <span class="ct-bar" aria-hidden="true"></span>
                <p class="ct-org">{{ $siteSettings->site_name }}</p>
                <dl class="ct-data">
                    @if (filled($siteSettings->contact_address) || filled($siteSettings->contact_city))
                        <div>
                            <dt>{{ $hasOffice ? 'Adres rejestrowy' : 'Adres' }}</dt>
                            <dd>{{ $siteSettings->contact_address }}<br>{{ $siteSettings->contact_city }}</dd>
                        </div>
                    @endif
                    @if ($hasOffice)
                        <div>
                            <dt>Biuro i korespondencja</dt>
                            <dd>
                                @if (filled($siteSettings->contact_office_building))<strong>{{ $siteSettings->contact_office_building }}</strong><br>@endif
                                {{ $siteSettings->contact_office_address }}<br>{{ $siteSettings->contact_office_city }}
                                @if (filled($siteSettings->contact_office_note))<span class="ct-note">{!! nl2br(e($siteSettings->contact_office_note)) !!}</span>@endif
                            </dd>
                        </div>
                    @endif
                    @if ($mainPhone !== '')
                        <div>
                            <dt>Telefon</dt>
                            <dd>
                                <a class="ct-link ct-big" href="tel:{{ $mainTel }}">{{ $mainPhone }}</a>
                                @if (filled($siteSettings->contact_phone_hours))<span class="ct-note">{{ $siteSettings->contact_phone_hours }}</span>@endif
                            </dd>
                        </div>
                    @endif
                    @if (filled($siteSettings->contact_office_hours))
                        <div>
                            <dt>Godziny pracy biura</dt>
                            <dd>{!! nl2br(e($siteSettings->contact_office_hours)) !!}</dd>
                        </div>
                    @endif
                    @if (filled($siteSettings->contact_email))
                        <div>
                            <dt>E-mail</dt>
                            <dd><a class="ct-link" href="mailto:{{ $siteSettings->contact_email }}">{{ $siteSettings->contact_email }}</a></dd>
                        </div>
                    @endif
                </dl>
                @if ($phoneBookUrl)
                    <p class="ct-book">
                        <a class="ct-btn" href="{{ $phoneBookUrl }}"><i class="fa-solid fa-address-book" aria-hidden="true"></i>{{ $phoneBookTitle }}</a>
                        <span class="ct-note">Sprawdź, kto z naszego zespołu dzwoni i w jakiej sprawie.</span>
                    </p>
                @endif
            </section>

            <section id="formularz" class="ct-form scroll-mt-24" aria-labelledby="ct-formularz">
                <h2 id="ct-formularz" class="ct-h2">Napisz do nas</h2>
                @include('contact.partials.response-time', ['class' => 'ct-form-lead'])
                @include('contact.partials.form')
            </section>
        </div>

        @if ($people->isNotEmpty())
            <section class="ct-team" aria-labelledby="ct-zespol">
                <h2 id="ct-zespol" class="ct-h2">Szczegółowy kontakt</h2>
                <span class="ct-bar" aria-hidden="true"></span>
                <p class="ct-team-lead">Napisz albo zadzwoń od razu do osoby, która zajmuje się Twoją sprawą.</p>

                @foreach ($groups as $group => $members)
                    @if ($grouped)
                        <h3 class="ct-group-h">{{ $group !== '' ? $group : 'Pozostałe osoby' }}</h3>
                    @endif
                    <ul class="ct-people" role="list">
                        @foreach ($members as $p)
                            @php $tel = preg_replace('/[^0-9+]/', '', (string) ($p['phone'] ?? '')); @endphp
                            <li class="ct-person">
                                <{{ $grouped ? 'h4' : 'h3' }} class="ct-person-name">{{ $p['name'] }}</{{ $grouped ? 'h4' : 'h3' }}>
                                @if (filled($p['role'] ?? null))<p class="ct-person-role">{{ $p['role'] }}</p>@endif
                                @if (filled($p['topic'] ?? null))<p class="ct-person-topic"><span class="sr-only">W jakiej sprawie: </span>{{ $p['topic'] }}</p>@endif
                                @if (($tel !== '' && ! $hideNumbers) || filled($p['email'] ?? null))
                                    <ul class="ct-person-contact" role="list">
                                        @if ($tel !== '' && ! $hideNumbers)
                                            <li><span class="sr-only">Telefon: </span><a class="ct-link" href="tel:{{ $tel }}">{{ $p['phone'] }}</a></li>
                                        @endif
                                        @if (filled($p['email'] ?? null))
                                            <li><span class="sr-only">E-mail: </span><a class="ct-link" href="mailto:{{ $p['email'] }}">{{ $p['email'] }}</a></li>
                                        @endif
                                    </ul>
                                @endif
                                @if (filled($p['hours'] ?? null) && $tel !== '' && ! $hideNumbers)<p class="ct-person-hours">{{ $p['hours'] }}</p>@endif
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            </section>
        @endif

        <div class="ct-rest">
            @include('contact.partials.meetings')
            @include('contact.partials.shipping')
            @include('contact.partials.branches')
            @include('contact.partials.bank-accounts')
        </div>
    </div>

    @include('contact.partials.copy-script')
@endsection
