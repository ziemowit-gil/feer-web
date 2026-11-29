<?php

/**
 * Moduł Darowizny i zbiórki — konfiguracja techniczna. Wszystko, co widzi darczyńca
 * (teksty, progi, zgody, maile), jest w panelu: Darowizny → Teksty / Ustawienia.
 */
return [
    // Licencja modułu (osobna od licencji weCMS). Klucz można też wpisać w panelu.
    'license' => [
        'key' => env('DONATIONS_LICENSE_KEY', ''),
        // Serwer weryfikacji: POST {key, host, module, version} → {valid, plan, expires_at, message}.
        'check_url' => env('DONATIONS_LICENSE_URL', 'https://cmslicense.feer.org.pl/api/v1/modules/donations/check'),
        'timeout' => (int) env('DONATIONS_LICENSE_TIMEOUT', 5),
        // Ile godzin trzymamy wynik w cache, zanim zapytamy serwer ponownie.
        'cache_hours' => 12,
        // Okres karencji: tyle dni od ostatniej udanej weryfikacji moduł działa w pełnym
        // planie mimo braku łączności z serwerem licencji.
        'grace_days' => 14,
        // Hosty, które zawsze mają plan pro (instalacje FEER), łącznie z subdomenami.
        'always_pro_hosts' => ['feer.org.pl'],
        // Licencje przypisane do domeny (bez klucza i serwera licencji): host (z subdomenami) → plan i data ważności.
        // Po dacie ważności działa zwykła weryfikacja klucza (z okresem karencji liczonym od ostatniej weryfikacji).
        'host_grants' => [
            'knc.org.pl' => ['plan' => 'pro', 'expires_at' => '2027-06-30', 'note' => 'Fundacja „Kreatywni na co dzień”'],
        ],
        // Ręczne ustawianie planu i daty ważności w panelu (Ustawienia modułu → Plan licencji). Tylko na instalacjach,
        // którymi zarządza dostawca — inaczej każdy administrator mógłby sam włączyć sobie plan pro.
        'panel_override' => (bool) env('DONATIONS_LICENSE_PANEL', false),
        // Plan wymuszony (basic|pro) — do testów i demo; nie działa w produkcji bez klucza.
        'forced_plan' => env('DONATIONS_PLAN'),
    ],

    // Funkcje w planach. Basic ⊂ pro.
    'plans' => [
        'basic' => ['one_time', 'embed', 'offline', 'csv_export', 'ticker', 'goal_campaigns', 'rewards'],
        'pro' => ['one_time', 'embed', 'offline', 'csv_export', 'ticker', 'goal_campaigns', 'rewards',
            'multi_gateway', 'recurring', 'blik_level0', 'multistep', 'impact', 'pdf', 'outgoing_webhooks', 'xlsx_export', 'layout_builder'],
    ],

    // Ile bramek może być jednocześnie włączonych w planie bez `multi_gateway`.
    'basic_gateway_limit' => 1,

    'locales' => ['pl' => 'Polski', 'en' => 'English', 'uk' => 'Українська'],

    'currencies' => ['PLN', 'EUR', 'USD'],

    // Ponawianie nieudanych obciążeń cyklicznych: odstępy w dniach po kolejnych porażkach.
    'retry_schedule_days' => [1, 3, 7],

    // Po ilu dniach od wysłania wygasa link do zarządzania wpłatami.
    'manage_link_minutes' => 120,

    // Blokada atomowa przetwarzania webhooka (sekundy).
    'webhook_lock_seconds' => 15,

    'gateways' => [
        'test' => ['label' => 'Testowy dostawca płatności', 'sandbox_url' => '', 'live_url' => '', 'fields' => [], 'secret_fields' => []],
        'payu' => [
            'label' => 'PayU',
            'sandbox_url' => 'https://secure.snd.payu.com',
            'live_url' => 'https://secure.payu.com',
            'fields' => ['pos_id' => 'POS ID (pos_id)', 'second_key' => 'Drugi klucz (MD5)', 'client_id' => 'OAuth client_id', 'client_secret' => 'OAuth client_secret'],
            'secret_fields' => ['second_key', 'client_secret'],
        ],
        'tpay' => [
            'label' => 'Tpay',
            'sandbox_url' => 'https://openapi.sandbox.tpay.com',
            'live_url' => 'https://api.tpay.com',
            'fields' => ['merchant_id' => 'ID sprzedawcy', 'client_id' => 'Client ID (Open API)', 'client_secret' => 'Client secret (Open API)', 'security_code' => 'Kod bezpieczeństwa (md5sum)'],
            'secret_fields' => ['client_secret', 'security_code'],
            // Certyfikaty do weryfikacji podpisu JWS powiadomień.
            'jws_root_url' => 'https://secure.tpay.com/x509/tpay-jws-root.pem',
            'jws_allowed_prefixes' => ['https://secure.tpay.com/x509/', 'https://secure.sandbox.tpay.com/x509/'],
        ],
        'p24' => [
            'label' => 'Przelewy24',
            'sandbox_url' => 'https://sandbox.przelewy24.pl',
            'live_url' => 'https://secure.przelewy24.pl',
            'fields' => ['merchant_id' => 'ID sprzedawcy (merchantId)', 'pos_id' => 'ID sklepu (posId)', 'crc' => 'Klucz CRC', 'api_key' => 'Klucz do raportów (API)'],
            'secret_fields' => ['crc', 'api_key'],
        ],
    ],
];
