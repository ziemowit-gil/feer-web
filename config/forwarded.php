<?php

/*
 * Witryny na własnej domenie serwowane przez Cloudflare Worker (proxy do feer.org.pl), gdy hosting nie pozwala
 * podpiąć domeny pod katalog aplikacji (np. materialy.feer.org.pl na dhosting). Worker wysyła X-Forwarded-Host
 * i tajny X-Feer-Proxy-Key; host jest podmieniany tylko przy zgodnym kluczu i domenie z listy (TrustedForwardedHost).
 */
return [
    'key' => env('FORWARDED_HOST_KEY'),
    'hosts' => array_values(array_filter(array_map('trim', explode(',', (string) env('FORWARDED_HOSTS', 'materialy.feer.org.pl'))))),
];
