{{--
    Jak wesprzeć: nagłówek i jedno zdanie, numer KRS i konta (gdy są w Ustawieniach), pod spodem trzy małe karty
    sposobów wsparcia (Tytuł | opis | opcjonalny adres).
--}}
@php
    $kcWays = $texts->rows('support_items', 3);
    $kcWayIcons = ['fa-solid fa-percent', 'fa-solid fa-hand-holding-heart', 'fa-solid fa-palette', 'fa-solid fa-handshake'];
    $kcKrs = trim((string) $siteSettings->krs_number);
    $kcAccount = trim((string) $siteSettings->bank_account_number);
@endphp
@if ($kcWays !== [] || $texts->get('support_text') !== '')
<section id="wsparcie" class="kc-sec kc-sec-cream" aria-labelledby="kc-support-title">
    <div class="kc-wrap">
        <div class="kc-head kc-center">
            <h2 id="kc-support-title" class="kc-h2">{{ $texts->get('support_title') }}</h2>
            @foreach ($texts->paragraphs('support_text') as $p)
                <p class="kc-lead">{{ $p }}</p>
            @endforeach
            @if ($kcKrs !== '' || $kcAccount !== '')
                <p class="kc-lead">
                    @if ($kcKrs !== '')KRS: <span class="kc-krs">{{ $kcKrs }}</span>@endif
                    @if ($kcAccount !== '') @if ($kcKrs !== '')<br>@endif Konto: <span class="kc-krs">{{ $kcAccount }}</span>@endif
                </p>
            @endif
        </div>
        @if ($kcWays !== [])
            <ul class="kc-grid kc-grid-3">
                @foreach ($kcWays as $i => [$title, $text, $link])
                    @php $kcHref = \App\Support\KreatywniTexts::href($link); @endphp
                    <li class="kc-card kc-support-card">
                        <span class="kc-badge kc-badge-lime" aria-hidden="true"><i class="{{ $kcWayIcons[$i % count($kcWayIcons)] }}"></i></span>
                        <div>
                            <h3>@if ($kcHref)<a href="{{ $kcHref }}">{{ $title }}</a>@else{{ $title }}@endif</h3>
                            @if ($text !== '')<p>{{ $text }}</p>@endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
        @if ($siteSettings->isModuleEnabled('support') && \Illuminate\Support\Facades\Route::has('support.show'))
            <p class="kc-center" style="margin-top: 2rem"><a href="{{ route('support.show') }}" class="kc-btn">Wesprzyj nas <span aria-hidden="true">→</span></a></p>
        @endif
    </div>
</section>
@endif
