{{--
    Baner o zakończeniu ważności treści (HasExpiry) na górze strony wpisu, strony, oferty pracy lub wolontariatu.
    Model z danych widoku według trasy ($news, $offer, $ad, w pozostałych $page). Płasko: amber-950 na amber-50 (ok. 15:1), bez ramki;
    role="note" — stała informacja, data w <time> z pełną nazwą miesiąca czytaną przez czytniki ekranu.
--}}
@php
    // Model widoku wybieramy po trasie — $page bywa współdzielony przez inne widoki (np. menu).
    $expiryItem = match (true) {
        request()->routeIs('news.show', '*.news.show') => $news ?? null,
        request()->routeIs('praca.show', '*.praca.show') => $offer ?? null,
        request()->routeIs('volunteer.show', '*.volunteer.show') => $ad ?? null,
        default => $page ?? null,
    };
    if (! ($expiryItem instanceof \Illuminate\Database\Eloquent\Model && method_exists($expiryItem, 'isExpired') && $expiryItem->exists)) {
        $expiryItem = null;
    }
@endphp
@if ($expiryItem && $expiryItem->isExpired())
    <div class="mx-auto max-w-6xl px-4 pt-6">
        <div role="note" aria-labelledby="baner-waznosci" class="expiry-notice flex items-start gap-4 rounded-lg bg-amber-50 p-5 text-amber-950">
            <i class="fa-solid fa-calendar-xmark mt-1 shrink-0 text-xl text-amber-800" aria-hidden="true"></i>
            <div class="min-w-0">
                <p id="baner-waznosci" class="text-lg font-bold">
                    Uwaga: {{ $expiryItem->expiryNoticeSubject() }}
                    <time datetime="{{ $expiryItem->expiryMoment()->toIso8601String() }}">{{ $expiryItem->expiryDateLabel() }}</time>.
                </p>
                @if ($expiryItem->expiryAction() === 'archive')
                    <p class="mt-1 leading-relaxed">Ta treść jest w <a href="{{ url('/archiwum') }}" class="font-bold underline underline-offset-4 hover:no-underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-950">archiwum</a> i może być nieaktualna.</p>
                @endif
            </div>
        </div>
    </div>
@endif
