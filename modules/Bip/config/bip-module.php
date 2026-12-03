<?php

return [
    /*
     * Uruchomienie BIP z panelu usługi weCMS (cmslicense): witryna połączona z usługą (storage/app/wecms-hub.json)
     * ma BIP tylko wtedy, gdy przy witrynie zaznaczono „Uruchom BIP podmiotu” (snapshot `features.bip`).
     * auto = jak wyżej, niepołączona instalacja (np. feer.org.pl) ma BIP bez zmian;
     * hub = zawsze wymagaj zaznaczenia (bez połączenia BIP nieaktywny); off = nie sprawdzaj.
     */
    'activation' => env('BIP_ACTIVATION', 'auto'),

    // Plik stanu połączenia z usługą weCMS (moduł WecmsHub).
    'hub_state_path' => env('BIP_HUB_STATE_PATH'),

    // Ile wyników na stronie wyszukiwarki i rejestru wersji.
    'per_page' => 20,
];
