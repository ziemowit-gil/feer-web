{{--
    Jak wesprzeć: nagłówek i jedno zdanie, numer KRS i konta (gdy są w Ustawieniach), pod spodem małe karty
    sposobów wsparcia (Tytuł | opis | opcjonalny adres).
--}}
@php
    $kcWays = $texts->rows('support_items', 3);
    $kcWayIcon = fn (string $title): string => match (true) {
        str_contains($title, '%') => 'fa-solid fa-percent',
        str_contains(mb_strtolower($title), 'darowizn') => 'fa-solid fa-hand-holding-heart',
        str_contains(mb_strtolower($title), 'warsztat') => 'fa-solid fa-palette',
        default => 'fa-solid fa-handshake',
    };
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
            <ul class="kc-grid {{ count($kcWays) === 2 ? 'kc-grid-2' : 'kc-grid-3' }}">
                @foreach ($kcWays as [$title, $text, $link])
                    @php $kcHref = \App\Support\KreatywniTexts::href($link); @endphp
                    <li class="kc-card kc-support-card">
                        <span class="kc-badge kc-badge-lime" aria-hidden="true"><i class="{{ $kcWayIcon($title) }}"></i></span>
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
