<?php

return [
    // Adres usługi weCMS „licencje i płatności”. Może być własna domena na serwerze FEER.
    'url' => rtrim((string) env('WECMS_HUB_URL', 'https://cmslicense.feer.org.pl'), '/'),

    // Token witryny z panelu usługi (Witryny → Wygeneruj token API). Można też wkleić w panelu CMS
    // (System → Licencje i płatności) — wtedy trafia zaszyfrowany do storage/app/wecms-hub.json.
    'token' => env('WECMS_HUB_TOKEN', ''),

    'timeout' => (int) env('WECMS_HUB_TIMEOUT', 8),

    // Czy stosować klucze z usługi (wersja płatna, moduły), gdy w .env ich brak.
    'apply_keys' => (bool) env('WECMS_HUB_APPLY_KEYS', true),
];
