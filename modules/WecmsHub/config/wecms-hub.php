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

    // Wersja demo: zamiast HTTP Basic strona „To jest wersja demo” z loginem i hasłem.
    // Dane ustawia usługa weCMS (witryna → Wersja demo); bez nich obowiązują te z .env.
    // WECMS_DEMO_PASSWORD może być jawne albo skrótem bcrypt ($2y$…).
    'demo' => [
        'login' => env('WECMS_DEMO_LOGIN', ''),
        'password' => env('WECMS_DEMO_PASSWORD', ''),
    ],
];
