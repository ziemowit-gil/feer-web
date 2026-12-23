{{--
    „Wesprzyj nas” (/wsparcie, moduł Wsparcie) w szablonie „kreatywni” — zamiast ogólnej strony FEER. Treści z tych
    samych pól co sekcja „Jak wesprzeć” na stronie głównej (Ustawienia → Szablon → Jak wesprzeć: nagłówek, tekst,
    sposoby wsparcia „Tytuł | opis | adres”), KRS i konto z Ustawienia → Kontakt. Układ: kremowy pas nagłówka,
    karty sposobów wsparcia, dane fundacji (KRS, NIP) i przelew, kontakt. Zmienne: $texts, $contactUrl.
--}}
@extends('layouts.site')

@section('title', 'Wesprzyj nas — '.$siteSettings->site_name)
@section('meta_description', new \Illuminate\Support\HtmlString(\Illuminate\Support\Str::limit(trim(implode(' ', $texts->paragraphs('support_text'))) ?: 'Wesprzyj fundację '.$siteSettings->site_name.': 1,5% podatku, darowizna albo zamówienie warsztatów.', 160)))

@section('breadcrumbs')
    @include('partials.breadcrumbs', ['items' => [['label' => 'Wesprzyj nas', 'url' => null]]])
@endsection

@php
    $kcWays = $texts->rows('support_items', 3);
    // Moduł „Darowizny i zbiórki”: kafelek „Darowizna” bez własnego linku prowadzi do zbiórki online.
    $kcDonateUrl = class_exists(\Modules\Donations\Support\SupportPage::class) ? \Modules\Donations\Support\SupportPage::donateUrl() : null;
    $kcIcons = ['fa-solid fa-percent', 'fa-solid fa-hand-holding-heart', 'fa-solid fa-palette', 'fa-solid fa-handshake', 'fa-solid fa-gift', 'fa-solid fa-heart'];
    $kcKrs = trim((string) $siteSettings->krs_number);
    $kcAccount = trim((string) $siteSettings->bank_account_number);
    $kcEmail = trim((string) $siteSettings->contact_email);
    $kcPhone = trim((string) $siteSettings->contact_phone);
    // Kotwice ze strony głównej („#oferta”) prowadzą na stronę główną, bo tu takich sekcji nie ma.
    $kcHref = function (string $link): ?string {
        $href = \App\Support\KreatywniTexts::href($link);

        return $href !== null && str_starts_with($href, '#') ? url('/').$href : $href;
    };
@endphp

@section('content')
    @include('templates.kreatywni.partials.base-css')
    @once
        <style>
            .kc-sup-pay { display: grid; gap: 1.25rem; }
            @media (min-width: 800px) { .kc-sup-pay { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
            .kc-sup-pay .kc-card { background: var(--kc-mint); }
            .kc-sup-pay dl { margin: 1rem 0 0; display: grid; gap: .85rem; }
            .kc-sup-pay dt { font-size: .9rem; font-weight: 700; color: var(--kc-muted); }
            .kc-sup-pay dd { margin: .15rem 0 0; font-size: 1.15rem; font-weight: 800; color: var(--kc-forest); overflow-wrap: anywhere; }
            .kc-sup-copy { display: inline-flex; align-items: center; gap: .4rem; min-height: 2.75rem; margin-top: .35rem; padding: .35rem .9rem; border: 2px solid var(--kc-forest); border-radius: 999px; background: #fff; color: var(--kc-forest); font: inherit; font-size: .9rem; font-weight: 700; cursor: pointer; }
            .kc-sup-copy:hover { background: var(--kc-forest); color: #fff; }
            .kc-sup-contact { display: flex; flex-wrap: wrap; gap: .75rem; margin-top: 1.5rem; }
        </style>
    @endonce
    <div class="kc">
        <section class="kc-page-head" aria-labelledby="kc-page-title">
            <div class="kc-wrap">
                <p class="kc-eyebrow kc-hand">Wesprzyj nas</p>
                <h1 id="kc-page-title">{{ $texts->get('support_title') }}</h1>
                @foreach ($texts->paragraphs('support_text') as $p)
                    <p class="kc-lead">{{ $p }}</p>
                @endforeach
            </div>
        </section>

        @if ($kcWays !== [])
            <section class="kc-sec" aria-labelledby="kc-sup-ways">
                <div class="kc-wrap">
                    <h2 id="kc-sup-ways" class="kc-h2 kc-head">Sposoby wsparcia</h2>
                    <ul class="kc-grid {{ count($kcWays) === 2 ? 'kc-grid-2' : 'kc-grid-3' }}">
                        @foreach ($kcWays as $i => [$title, $text, $link])
                            @php $kcLink = $kcHref($link) ?: ($kcDonateUrl && str_contains(mb_strtolower($title), 'darowizn') ? $kcDonateUrl : null); @endphp
                            <li class="kc-card kc-support-card" style="background: var(--kc-cream)">
                                <span class="kc-badge kc-badge-lime" aria-hidden="true"><i class="{{ $kcIcons[$i % count($kcIcons)] }}"></i></span>
                                <h3>@if ($kcLink)<a href="{{ $kcLink }}">{{ $title }}</a>@else{{ $title }}@endif</h3>
                                @if ($text !== '')<p>{{ $text }}</p>@endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif

        @if ($kcKrs !== '' || $kcAccount !== '')
            <section class="kc-sec kc-sec-cream" aria-labelledby="kc-sup-pay">
                <div class="kc-wrap">
                    <h2 id="kc-sup-pay" class="kc-h2 kc-head">Dane do wsparcia</h2>
                    <div class="kc-sup-pay">
                        @if ($kcKrs !== '')
                            {{-- Dane z rejestru. Bez obietnicy 1,5% — tę część podatku dostają tylko organizacje ze statusem OPP. --}}
                            <div class="kc-card">
                                <span class="kc-badge kc-badge-lime" aria-hidden="true"><i class="fa-solid fa-landmark"></i></span>
                                <h3>Dane fundacji</h3>
                                <dl>
                                    <div><dt>Nazwa</dt><dd>{{ $siteSettings->site_name }}</dd></div>
                                    <div><dt>Numer KRS</dt><dd>{{ $kcKrs }}</dd></div>
                                    @if (trim((string) $siteSettings->nip_number) !== '')
                                        <div><dt>NIP</dt><dd>{{ trim((string) $siteSettings->nip_number) }}</dd></div>
                                    @endif
                                </dl>
                            </div>
                        @endif
                        @if ($kcAccount !== '')
                            <div class="kc-card" x-data="{ copied: false }">
                                <span class="kc-badge kc-badge-lime" aria-hidden="true"><i class="fa-solid fa-building-columns"></i></span>
                                <h3>Darowizna przelewem</h3>
                                @if ($kcDonateUrl)<p><a href="{{ $kcDonateUrl }}" class="kc-btn"><i class="fa-solid fa-heart" aria-hidden="true"></i> Wpłać online (BLIK, karta, przelew)</a></p>@endif
                                <p>Darowiznę na fundację możesz odliczyć od podatku.</p>
                                <dl>
                                    <div><dt>Odbiorca</dt><dd>{{ $siteSettings->site_name }}</dd></div>
                                    <div><dt>Numer konta</dt><dd>{{ $kcAccount }}</dd>
                                        <button type="button" class="kc-sup-copy" @click="navigator.clipboard?.writeText(@js(preg_replace('/\s+/', '', $kcAccount))); copied = true; setTimeout(() => copied = false, 2500)">
                                            <i class="fa-regular fa-copy" aria-hidden="true"></i> <span x-text="copied ? 'Skopiowano' : 'Kopiuj numer konta'">Kopiuj numer konta</span>
                                        </button>
                                        <span class="kc-sr" role="status" x-text="copied ? 'Numer konta skopiowany' : ''"></span>
                                    </div>
                                    <div><dt>Tytuł przelewu</dt><dd>Darowizna na cele statutowe</dd></div>
                                </dl>
                            </div>
                        @endif
                    </div>
                </div>
            </section>
        @endif

        <section class="kc-sec" aria-labelledby="kc-sup-contact">
            <div class="kc-wrap">
                <h2 id="kc-sup-contact" class="kc-h2">Chcesz pomóc inaczej?</h2>
                <p class="kc-lead">Napisz albo zadzwoń — razem znajdziemy sposób: wolontariat, materiały na warsztaty, partnerstwo albo zamówienie zajęć dla Twojej grupy.</p>
                <div class="kc-sup-contact">
                    @if ($kcEmail !== '')
                        <a href="mailto:{{ $kcEmail }}" class="kc-btn"><i class="fa-solid fa-envelope" aria-hidden="true"></i> {{ $kcEmail }}</a>
                    @endif
                    @if ($kcPhone !== '')
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $kcPhone) }}" class="kc-btn kc-btn-ghost"><i class="fa-solid fa-phone" aria-hidden="true"></i> {{ $kcPhone }}</a>
                    @endif
                    @if ($contactUrl)
                        <a href="{{ $contactUrl }}" class="kc-btn kc-btn-ghost">Formularz kontaktowy <span aria-hidden="true">→</span></a>
                    @endif
                </div>
            </div>
        </section>
    </div>
@endsection
