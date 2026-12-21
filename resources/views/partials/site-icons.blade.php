{{-- Ikona witryny z Ustawienia → Ogólne → Ikona strony (App\Support\SiteIcon). Bez ikony nie podajemy nic: przeglądarka pokaże swój znak. --}}
@if (Route::has('site-icon.favicon') && ($siteIcon = \App\Support\SiteIcon::for($siteSettings)))
    <link rel="icon" href="{{ route('site-icon.favicon', ['v' => $siteIcon->version()]) }}">
    @if ($siteIcon->hasImage())
        <link rel="apple-touch-icon" href="{{ route('site-icon.apple', ['v' => $siteIcon->version()]) }}">
    @endif
@endif
