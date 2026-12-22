<?php

namespace App\Support;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Zapis na wiadomości o publikacjach: serwer przekazuje zgłoszenie do formularza Mautica (odpowiedź JSON, `ajax=1`).
 * Mautic zapisuje zgodę, wysyła prośbę o potwierdzenie i dopiero po kliknięciu linku dodaje osobę do segmentu.
 * Włączone, gdy w ustawieniach jest adres Mautica, a w .env MAUTIC_PUBLICATIONS_FORM (numer) i MAUTIC_PUBLICATIONS_FORM_NAME.
 */
class PublicationAlerts
{
    public static function enabled(): bool
    {
        return filled(self::baseUrl()) && (int) config('services.mautic.publications_form') > 0 && filled(config('services.mautic.publications_form_name'));
    }

    public static function subscribe(string $email, ?string $firstName = null): bool
    {
        $id = (int) config('services.mautic.publications_form');

        try {
            $res = Http::asForm()->acceptJson()->timeout(15)
                ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
                ->post(self::baseUrl()."/form/submit?formId={$id}&ajax=1", ['mauticform' => [
                    'formId' => $id,
                    'formName' => config('services.mautic.publications_form_name'),
                    'return' => '',
                    'imie' => (string) $firstName,
                    'email' => $email,
                    'zgoda' => ['tak'],
                ]]);

            return $res->successful() && (bool) $res->json('success');
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }

    private static function baseUrl(): string
    {
        return rtrim((string) SiteSetting::current()->newsletter_mautic_url, '/');
    }
}
