{{--
    Podpis piktogramów dostępności (wymóg licencji CC BY-SA 4.0) jako ostatni wiersz stopki szablonu, zamiast osobnego
    szarego paska pod nią. Kolory dziedziczone ze stopki (jej tekst ma już sprawdzony kontrast na jej tle), linki
    podkreślone, bez przezroczystości. Style tutaj, żeby nie wymagać przebudowy CSS.
--}}
<div class="pictograms-credit-in">
    <p>{!! \App\Support\AccessibilityPictograms::attribution() !!}</p>
</div>
@once
    <style>
        .pictograms-credit-in { color: inherit; }
        .pictograms-credit-in p { max-width: 80rem; margin: 0 auto; padding: .5rem 1rem 1rem; font-size: .75rem; line-height: 1.5; text-align: center; color: inherit; opacity: 1; }
        .pictograms-credit-in a { color: inherit; text-decoration: underline; text-underline-offset: 2px; }
        .pictograms-credit-in a:hover, .pictograms-credit-in a:focus-visible { color: inherit; text-decoration-thickness: 2px; }
    </style>
@endonce
