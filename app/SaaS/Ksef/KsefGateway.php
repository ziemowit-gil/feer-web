<?php

namespace App\SaaS\Ksef;

/** Połączenie z KSeF (w testach podmieniane). */
interface KsefGateway
{
    /**
     * Wysyła fakturę w sesji interaktywnej (otwarcie, wysyłka, zamknięcie).
     *
     * @return array{session: string, reference: string}
     */
    public function send(string $xml): array;

    /** @return array{code: int, description: string, details: array<int, string>, ksef_number: string|null} */
    public function status(string $session, string $reference): array;

    /** Urzędowe poświadczenie odbioru (XML) albo null, gdy jeszcze go nie ma. */
    public function upo(string $session, string $reference): ?string;
}
