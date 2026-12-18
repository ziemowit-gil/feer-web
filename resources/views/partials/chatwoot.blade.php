@php
    $chatwoot = isset($siteSettings) ? $siteSettings->chatwootConfig() : null;
@endphp
@if ($chatwoot)
    {{-- Czat Chatwoot (własna instalacja FEER), ustawienia: Ustawienia witryny → SEO i statystyki. --}}
    <script>
        window.chatwootSettings = { locale: 'pl', position: 'right', type: 'standard', launcherTitle: 'Napisz do nas' };
        (function (d, t) {
            var BASE_URL = @json($chatwoot['url']);
            var g = d.createElement(t), s = d.getElementsByTagName(t)[0];
            g.src = BASE_URL + '/packs/js/sdk.js';
            g.defer = true;
            g.async = true;
            s.parentNode.insertBefore(g, s);
            g.onload = function () {
                window.chatwootSDK.run({ websiteToken: @json($chatwoot['token']), baseUrl: BASE_URL });
            };
        })(document, 'script');
    </script>
@endif
