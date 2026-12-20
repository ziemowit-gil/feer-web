<?php

return [
    /*
     * Tryb wielu instalacji (tenantów) SektorCMS. Wyłączony: aplikacja działa jak zwykła pojedyncza instalacja.
     * Włączony: każda instalacja ma własną bazę i pliki, a rozpoznaje się ją po własnej domenie
     * albo po pierwszym segmencie ścieżki na domenie centralnej (app.sektorcms.pl/<nazwa>).
     */
    'tenancy' => (bool) env('SEKTORCMS_TENANCY', false),

    'central_domain' => strtolower((string) env('SEKTORCMS_CENTRAL_DOMAIN', 'app.sektorcms.pl')),

    // Adres domeny centralnej ze schematem (lokalnie z portem, np. http://sektorcms.localhost:8820). Z niego biorą się
    // linki do instalacji, a schemat i port także dla własnych domen.
    'central_url' => rtrim((string) env('SEKTORCMS_CENTRAL_URL', 'https://'.strtolower((string) env('SEKTORCMS_CENTRAL_DOMAIN', 'app.sektorcms.pl'))), '/'),

    // Instalacja z dopiętą domeną: stary adres app.sektorcms.pl/<nazwa>/… przekierowuje (301) na domenę.
    'redirect_path_to_domain' => (bool) env('SEKTORCMS_REDIRECT_PATH_TO_DOMAIN', true),

    // Panel SektorCMS (baza centralna): app.sektorcms.pl/<panel_path>.
    'panel_path' => env('SEKTORCMS_PANEL_PATH', 'panel'),

    // Gdzie zakładać pliki baz instalacji, gdy połączenie `tenant` to SQLite (testy, środowisko lokalne).
    'sqlite_directory' => env('SEKTORCMS_SQLITE_DIRECTORY', storage_path('app/tenant-databases')),

    // Ważność jednorazowego linku logowania z panelu do instalacji (sekundy).
    'sso_ttl' => (int) env('SEKTORCMS_SSO_TTL', 60),

    // Adres pomocy na stronie wstrzymanej instalacji.
    'support_email' => env('SEKTORCMS_SUPPORT_EMAIL'),

    'billing' => [
        'number_prefix' => env('SEKTORCMS_PAYMENT_PREFIX', 'SCMS'),
        'payment_due_days' => (int) env('SEKTORCMS_PAYMENT_DUE_DAYS', 14),
        // Po tylu dniach zaległości instalacja zostaje wstrzymana (sektorcms:billing).
        'grace_days' => (int) env('SEKTORCMS_GRACE_DAYS', 14),
        'trial_warning_days' => (int) env('SEKTORCMS_TRIAL_WARNING_DAYS', 7),
    ],

    // Faktury FA(3) do należności (App\SaaS\Ksef\Invoicing): powstają przy opłaceniu albo przyciskiem w panelu.
    'invoices' => [
        'enabled' => (bool) env('SEKTORCMS_INVOICES', false),
        'number_prefix' => env('SEKTORCMS_INVOICE_PREFIX', 'FV'),
        // Miejsce wystawienia (P_1M), opcjonalne.
        'place' => env('SEKTORCMS_INVOICE_PLACE'),
        'seller' => [
            'nip' => env('SEKTORCMS_SELLER_NIP'),
            'name' => env('SEKTORCMS_SELLER_NAME'),
            // Pierwszy wiersz: ulica i numer, drugi: kod pocztowy i miejscowość.
            'address_line1' => env('SEKTORCMS_SELLER_ADDRESS_LINE1'),
            'address_line2' => env('SEKTORCMS_SELLER_ADDRESS_LINE2'),
            'email' => env('SEKTORCMS_SELLER_EMAIL'),
            'phone' => env('SEKTORCMS_SELLER_PHONE'),
            // Rachunek na fakturach do zapłaty (wystawionych przed opłaceniem).
            'bank_account' => env('SEKTORCMS_SELLER_BANK_ACCOUNT'),
            // Podstawa zwolnienia, gdy sprzedawca nie jest czynnym podatnikiem VAT, np. „art. 113 ust. 1 ustawy o VAT”.
            // Wtedy faktury mają stawkę „zw”, a plany muszą mieć VAT 0%.
            'vat_exemption' => env('SEKTORCMS_SELLER_VAT_EXEMPTION'),
        ],
    ],

    // Wysyłka faktur do KSeF (n1ebieski/ksef-php-client, komenda sektorcms:ksef co 15 minut).
    'ksef' => [
        'enabled' => (bool) env('SEKTORCMS_KSEF', false),
        // test (api-test.ksef.mf.gov.pl), demo albo production.
        'mode' => env('SEKTORCMS_KSEF_MODE', 'test'),
        // Token KSeF sprzedawcy albo certyfikat .p12 (pierwszeństwo ma certyfikat).
        'token' => env('SEKTORCMS_KSEF_TOKEN'),
        'certificate_path' => env('SEKTORCMS_KSEF_CERTIFICATE'),
        'certificate_passphrase' => env('SEKTORCMS_KSEF_CERTIFICATE_PASSPHRASE'),
    ],

    // Nazwy, których nie można nadać instalacji (zajęte przez aplikację centralną).
    'reserved_slugs' => [
        'admin', 'api', 'app', 'build', 'storage', 'up', 'install', 'login', 'logout', 'panel',
        'www', 'mail', 'sektorcms', 'static', 'assets', 'cdn', 'status', 'pomoc', 'cennik', 'rejestracja',
    ],
];
