{{-- Sekcja układu strony zbiórki: Przelew tradycyjny z kodem QR i BLIK na telefon. Nadpisanie w szablonie witryny: templates/<szablon>/donations/sections/offline.blade.php --}}
@if ($open && ($bankAccounts->isNotEmpty() || $campaign->blik_phone))
    @include('donations::public._offline')
@endif
