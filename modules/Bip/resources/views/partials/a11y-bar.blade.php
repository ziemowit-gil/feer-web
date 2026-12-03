{{--
    Pasek dostępności stron BIP (WCAG 2.1 AA): odnośniki „przejdź do” (treść, menu BIP, wyszukiwarka),
    rozmiar tekstu i wersja kontrastowa żółto-czarna. Przyciski używają tych samych atrybutów co panel
    dostępności witryny (data-a11y-font, data-a11y-contrast), więc obsługuje je resources/js/app.js i ustawienie
    zapamiętuje się dla całej witryny. Strony BIP mają uproszczony nagłówek bez panelu, stąd ten pasek.
--}}
@once
<style>
    .bip-a11y { background: #1d1d1a; color: #fff; }
    .bip-a11y-in { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .5rem 1rem; max-width: 72rem; margin: 0 auto; padding: .35rem 1rem; }
    .bip-skip { display: flex; flex-wrap: wrap; gap: .25rem .75rem; margin: 0; padding: 0; list-style: none; }
    .bip-skip a { display: inline-flex; align-items: center; min-height: 2.75rem; padding: 0 .25rem; color: #fff; font-size: .8125rem; font-weight: 700; text-decoration: underline; text-underline-offset: 3px; }
    .bip-a11y-tools { display: flex; flex-wrap: wrap; align-items: center; gap: .35rem; }
    .bip-a11y-tools button { min-width: 2.75rem; min-height: 2.75rem; padding: 0 .65rem; border: 2px solid #fff; border-radius: .375rem; background: #1d1d1a; color: #fff; font: inherit; font-size: .8125rem; font-weight: 800; cursor: pointer; }
    .bip-a11y-tools button[aria-pressed="true"] { background: #ff0; color: #000; border-color: #ff0; }
    .bip-a11y-tools .bip-yb { background: #000; color: #ff0; border-color: #ff0; }
    .bip-a11y a:focus-visible, .bip-a11y button:focus-visible { outline: 3px solid #ff0; outline-offset: 2px; }
    @media print { .bip-a11y { display: none; } }
</style>
@endonce
<div class="bip-a11y" role="region" aria-label="Dostępność i skróty BIP">
    <div class="bip-a11y-in">
        <ul class="bip-skip">
            <li><a href="#main-content">Przejdź do treści</a></li>
            <li><a href="#bm-details">Przejdź do menu BIP</a></li>
            @if (\Illuminate\Support\Facades\Route::has('bip.search') && ($siteSettings->bip_mode ?? 'internal') !== 'external')
                <li><a href="{{ bip_route('bip.search') }}">Przejdź do wyszukiwarki</a></li>
            @endif
        </ul>
        <div class="bip-a11y-tools" role="group" aria-label="Wygląd tekstu">
            <button type="button" data-a11y-font="down" aria-label="Zmniejsz tekst">A−</button>
            <button type="button" data-a11y-font="reset" aria-label="Rozmiar tekstu 100% — przywróć domyślny"><span data-a11y-font-value>100%</span></button>
            <button type="button" data-a11y-font="up" aria-label="Powiększ tekst">A+</button>
            <button type="button" data-a11y-contrast="contrast-bw" class="bip-yb" aria-pressed="false">Wersja kontrastowa</button>
        </div>
    </div>
</div>
