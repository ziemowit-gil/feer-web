<?php

return [
    /*
     * Adres (pierwszy segment ścieżki) wbudowanego BIP, domyślnie „bip” → /bip, /bip/rejestr-zmian, /bip/{dokument}.
     * Witryna przeniesiona z innego systemu, w którym /bip prowadziło gdzie indziej (np. Piętrus: /bip = sprawozdania),
     * może ustawić BIP_PATH=stronabip i dodać przekierowanie /bip w Przekierowaniach — stare linki nadal działają.
     */
    'path' => trim((string) env('BIP_PATH', 'bip'), '/') ?: 'bip',
];
