<?php

return [
    /*
     * Tryb wielu instalacji (tenantów) SektorCMS. Wyłączony: aplikacja działa jak zwykła pojedyncza instalacja.
     * Włączony: każda instalacja ma własną bazę i pliki, a rozpoznaje się ją po własnej domenie
     * albo po pierwszym segmencie ścieżki na domenie centralnej (app.sektorcms.pl/<nazwa>).
     */
    'tenancy' => (bool) env('SEKTORCMS_TENANCY', false),

    'central_domain' => strtolower((string) env('SEKTORCMS_CENTRAL_DOMAIN', 'app.sektorcms.pl')),

    // Instalacja z dopiętą domeną: stary adres app.sektorcms.pl/<nazwa>/… przekierowuje (301) na domenę.
    'redirect_path_to_domain' => (bool) env('SEKTORCMS_REDIRECT_PATH_TO_DOMAIN', true),

    // Nazwy, których nie można nadać instalacji (zajęte przez aplikację centralną).
    'reserved_slugs' => [
        'admin', 'api', 'app', 'build', 'storage', 'up', 'install', 'login', 'logout', 'panel',
        'www', 'mail', 'sektorcms', 'static', 'assets', 'cdn', 'status', 'pomoc', 'cennik', 'rejestracja',
    ],
];
