{{--
    Moduł Kontakt — wariant strony /kontakt „Z zespołem” (contact_layout = team):
    po lewej dane kontaktowe i formularz „Napisz do nas”, po prawej „Szczegółowy kontakt”: osobno „Kontakt do działów” (wpisy książki oznaczone jako dział) i „Kontakt do osób” z książki telefonicznej
    (panel → Książka telefoniczna) z zakresem spraw, telefonem i adresem e-mail, pogrupowane działami.
    Gdy w książce włączono ukrywanie numerów, osoby mają tu sam adres e-mail. Bez osób w książce formularz stoi obok danych.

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
        $contacts = collect($teamContacts ?? [])->filter(fn ($p) => filled($p['name'] ?? null));
        // Wpisy oznaczone w książce jako „kontakt do działu” idą do osobnej części, reszta to osoby.
        $departments = $contacts->filter(fn ($p) => ! empty($p['is_department']))->values();
        $people = $contacts->reject(fn ($p) => ! empty($p['is_department']));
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
        @media (min-width: 60rem) { .ct-top--team { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); } }
        .ct-col { display: grid; gap: 3rem; align-content: start; }
        .ct-h2 { display: flex; align-items: baseline; gap: .75rem; font-size: 1.625rem; font-weight: 800; line-height: 1.2; }
        .ct-h2::before { content: ""; flex: none; width: .875rem; height: .875rem; background: var(--color-brand, #1e6dff); clip-path: polygon(0 0, 100% 0, 100% 100%); }
        .ct-card { margin-top: 1.5rem; background: #f3f4f6; border-radius: .75rem; padding: 1.5rem; }
        @media (min-width: 48rem) { .ct-card { padding: 2rem; } }
        .ct-org { font-size: 1.125rem; font-weight: 700; }
        .ct-data { margin: 1.25rem 0 0; display: grid; gap: 1.25rem; }
        .ct-data > div { display: grid; grid-template-columns: 1.5rem minmax(0, 1fr); column-gap: .75rem; }
        .ct-data > div > i { grid-row: span 2; margin-top: .125rem; color: var(--color-brand-dark, #1752bf); text-align: center; }
        .ct-data dt, .ct-data dd { grid-column: 2; }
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
        .ct-form-lead { margin: 0 0 1.25rem; color: #374151; }
        .ct-team-lead { margin-top: 1rem; color: #374151; }
        .ct-sub-h { margin-top: 1.75rem; padding-bottom: .5rem; box-shadow: inset 0 -2px 0 var(--color-brand, #1e6dff); font-size: 1.125rem; font-weight: 800; }
        .ct-group { margin-top: 1.75rem; }
        .ct-group-h { margin: 0; padding: .875rem 1.25rem; border-radius: .75rem .75rem 0 0; background: var(--color-brand-dark, #1752bf); color: #fff; font-size: 1.0625rem; font-weight: 700; }
        .ct-people { list-style: none; margin: 0; padding: 1.5rem 0 0; display: grid; gap: 2rem 1.5rem; }
        @media (min-width: 40rem) { .ct-people { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        .ct-person { display: flex; flex-direction: column; }
        .ct-person-name { font-size: 1.0625rem; font-weight: 800; line-height: 1.3; }
        .ct-person-role { margin-top: .75rem; padding-left: .875rem; box-shadow: inset 2px 0 0 #6b7280; font-size: .8125rem; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; line-height: 1.5; color: #374151; }
        .ct-person-topic { margin-top: .5rem; line-height: 1.5; }
        .ct-person-contact { list-style: none; margin: 1rem 0 0; padding: 1rem 1.25rem; display: grid; gap: .625rem; background: #f3f4f6; border-radius: .5rem; }
        .ct-person-contact li { display: grid; grid-template-columns: 1.25rem minmax(0, 1fr); column-gap: .625rem; align-items: baseline; }
        .ct-person-contact i { color: var(--color-brand-dark, #1752bf); text-align: center; }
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

        @php $hasTeam = $people->isNotEmpty() || $departments->isNotEmpty(); @endphp
        <div class="ct-top{{ $hasTeam ? ' ct-top--team' : '' }}">
            <div class="ct-col">
                <section aria-labelledby="ct-dane">
                    <h2 id="ct-dane" class="ct-h2">Dane kontaktowe</h2>
                    <div class="ct-card">
                        <p class="ct-org">{{ $siteSettings->site_name }}</p>
                        <dl class="ct-data">
                            @if (filled($siteSettings->contact_address) || filled($siteSettings->contact_city))
                                <div>
                                    <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                                    <dt>{{ $hasOffice ? 'Adres rejestrowy' : 'Adres' }}</dt>
                                    <dd>{{ $siteSettings->contact_address }}<br>{{ $siteSettings->contact_city }}</dd>
                                </div>
                            @endif
                            @if ($hasOffice)
                                <div>
                                    <i class="fa-solid fa-building" aria-hidden="true"></i>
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
                                    <i class="fa-solid fa-phone" aria-hidden="true"></i>
                                    <dt>Telefon</dt>
                                    <dd>
                                        <a class="ct-link ct-big" href="tel:{{ $mainTel }}">{{ $mainPhone }}</a>
                                        @if (filled($siteSettings->contact_phone_hours))<span class="ct-note">{{ $siteSettings->contact_phone_hours }}</span>@endif
                                    </dd>
                                </div>
                            @endif
                            @if (filled($siteSettings->contact_office_hours))
                                <div>
                                    <i class="fa-solid fa-clock" aria-hidden="true"></i>
                                    <dt>Godziny pracy biura</dt>
                                    <dd>{!! nl2br(e($siteSettings->contact_office_hours)) !!}</dd>
                                </div>
                            @endif
                            @if (filled($siteSettings->contact_email))
                                <div>
                                    <i class="fa-solid fa-envelope" aria-hidden="true"></i>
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
                    </div>
                </section>

                @if ($hasTeam)
                    <section id="formularz" class="scroll-mt-24" aria-labelledby="ct-formularz">
                        <h2 id="ct-formularz" class="ct-h2">Napisz do nas</h2>
                        <div class="ct-card">
                            @include('contact.partials.response-time', ['class' => 'ct-form-lead'])
                            @include('contact.partials.form')
                        </div>
                    </section>
                @endif
            </div>

            @if ($hasTeam)
                <section aria-labelledby="ct-zespol">
                    <h2 id="ct-zespol" class="ct-h2">Szczegółowy kontakt</h2>
                    <p class="ct-team-lead">Napisz albo zadzwoń od razu do osoby, która zajmuje się Twoją sprawą.</p>

                    @php
                        $card = function (array $p, string $tag) use ($hideNumbers) {
                            $tel = preg_replace('/[^0-9+]/', '', (string) ($p['phone'] ?? ''));
                            $showTel = $tel !== '' && ! $hideNumbers;
                            $h = '<li class="ct-person"><' . $tag . ' class="ct-person-name">' . e($p['name']) . '</' . $tag . '>';
                            if (filled($p['role'] ?? null)) { $h .= '<p class="ct-person-role">' . e($p['role']) . '</p>'; }
                            if (filled($p['topic'] ?? null)) { $h .= '<p class="ct-person-topic"><span class="sr-only">W jakiej sprawie: </span>' . e($p['topic']) . '</p>'; }
                            if ($showTel || filled($p['email'] ?? null)) {
                                $h .= '<ul class="ct-person-contact" role="list">';
                                if ($showTel) { $h .= '<li><i class="fa-solid fa-phone" aria-hidden="true"></i><span><span class="sr-only">Telefon: </span><a class="ct-link" href="tel:' . e($tel) . '">' . e($p['phone']) . '</a></span></li>'; }
                                if (filled($p['email'] ?? null)) { $h .= '<li><i class="fa-solid fa-envelope" aria-hidden="true"></i><span><span class="sr-only">E-mail: </span><a class="ct-link" href="mailto:' . e($p['email']) . '">' . e($p['email']) . '</a></span></li>'; }
                                $h .= '</ul>';
                            }
                            if (filled($p['hours'] ?? null) && $showTel) { $h .= '<p class="ct-person-hours">' . e($p['hours']) . '</p>'; }

                            return new \Illuminate\Support\HtmlString($h . '</li>');
                        };
                    @endphp

                    @if ($departments->isNotEmpty())
                        <div class="ct-group">
                            <h3 class="ct-group-h">Kontakt do działów</h3>
                            <ul class="ct-people" role="list">
                                @foreach ($departments as $p){{ $card($p, 'h4') }}@endforeach
                            </ul>
                        </div>
                    @endif

                    @if ($people->isNotEmpty())
                        <div class="ct-group">
                            <h3 class="ct-group-h">Kontakt do osób</h3>
                            @foreach ($groups as $group => $members)
                                @if ($grouped)
                                    <h4 class="ct-sub-h">{{ $group !== '' ? $group : 'Pozostałe osoby' }}</h4>
                                @endif
                                <ul class="ct-people" role="list">
                                    @foreach ($members as $p){{ $card($p, $grouped ? 'h5' : 'h4') }}@endforeach
                                </ul>
                            @endforeach
                        </div>
                    @endif
                </section>
            @else
                <section id="formularz" class="scroll-mt-24" aria-labelledby="ct-formularz">
                    <h2 id="ct-formularz" class="ct-h2">Napisz do nas</h2>
                    <div class="ct-card">
                        @include('contact.partials.response-time', ['class' => 'ct-form-lead'])
                        @include('contact.partials.form')
                    </div>
                </section>
            @endif
        </div>

        <div class="ct-rest">
            @include('contact.partials.meetings')
            @include('contact.partials.shipping')
            @include('contact.partials.branches')
            @include('contact.partials.bank-accounts')
        </div>
    </div>

    @include('contact.partials.copy-script')
@endsection
