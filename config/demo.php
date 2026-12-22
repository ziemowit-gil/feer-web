<?php

/**
 * Ogólnodostępne demo SektorCMS (np. sektorcms-demo.feer.org.pl). Wyłączone na zwykłych instalacjach.
 *
 * `enabled`: /demo-panel wpuszcza do panelu na konto redaktora bez hasła, a DemoReadOnly odrzuca każdy zapis
 * (formularze, wgrywanie plików, usuwanie, API, MCP). Obie rzeczy działają tylko razem.
 */
return [
    'enabled' => (bool) env('DEMO_PUBLIC', false),
    'email' => env('DEMO_PUBLIC_EMAIL', 'redaktor@demo.feer.org.pl'),

    // Żądania POST, które niczego nie zapisują, a bez których edytor nie pokaże podglądu.
    'allow' => ['admin/edytor-blokowy/podglad-shortcode', 'admin/dostepnosc-tresci/sprawdz'],
];
