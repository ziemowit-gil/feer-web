<?php

namespace Database\Seeders;

use App\Models\FormDefinition;
use App\Models\SiteSetting;
use Illuminate\Database\Seeder;

/**
 * Formularz „Zapisy na warsztaty” (moduł Formularze) dla witryny w szablonie „kreatywni”: zapis na konkretny termin
 * z kalendarza warsztatów. Przycisk „Zapisz się” przy terminie (partials/workshop-card) otwiera
 * /formularz/zapisy-na-warsztaty?warsztat_i_termin=… z wpisanym warsztatem, datą i miejscem.
 * Powiadomienia na e-mail kontaktowy witryny (albo NOTIFY_EMAIL), odpowiedź do osoby zapisującej i kopia dla niej.
 *
 * Uruchom: SITE_SLUG=kreatywni php artisan db:seed --class=KreatywniWorkshopSignupFormSeeder --force (na serwerze php84).
 * Istniejącego formularza (też w koszu) NIE nadpisuje — zmiany z panelu zostają.
 */
class KreatywniWorkshopSignupFormSeeder extends Seeder
{
    public const SLUG = 'zapisy-na-warsztaty';

    /** Klucz pola z warsztatem i terminem (z nazwy pola „Warsztat i termin”) — parametr adresu przy „Zapisz się”. */
    public const TERM_KEY = 'warsztat_i_termin';

    /** Pytanie o adres zajęć (dodane 28.11.2026 także do istniejących formularzy — addAddressField()). */
    public const ADDRESS_LABEL = 'Adres, pod którym realizujemy warsztaty';

    public const ADDRESS_HELP = 'Jeśli warsztaty mają się odbyć u Was, podaj adres. Przy zapisie na termin z kalendarza miejsce jest już podane w polu wyżej.';

    public function run(): void
    {
        $existing = FormDefinition::withTrashed()->where('slug', self::SLUG)->first();
        if ($existing) {
            $this->command?->warn('Formularz „'.$existing->title.'” już istnieje (/formularz/'.self::SLUG.') — pominięto.');

            return;
        }

        $notify = $this->notifyEmail();
        FormDefinition::create([
            'title' => 'Zapisy na warsztaty',
            'slug' => self::SLUG,
            'description' => 'Zapisz się na warsztaty z naszego kalendarza. Potwierdzimy miejsce mailem albo telefonicznie.',
            'is_active' => true,
            'fields' => $this->fields(),
            'settings' => [
                'notification_email' => $notify,
                'confirmation_message' => 'Dziękujemy za zapis! Potwierdzimy miejsce na warsztatach mailem albo telefonicznie.',
                'notification_subject' => 'Nowy zapis na warsztaty',
                'delivery' => 'email',
                'reply_to_submitter' => true,
                'send_copy_to_submitter' => true,
                'submitter_copy_message' => 'Dziękujemy za zapis na warsztaty. Poniżej kopia przesłanych informacji — potwierdzimy miejsce wkrótce.',
            ],
        ]);

        $this->command?->info('Dodano formularz „Zapisy na warsztaty” — /formularz/'.self::SLUG
            .($notify !== '' ? ' (powiadomienia: '.$notify.')' : ' — uzupełnij e-mail powiadomień w panelu.'));
    }

    /**
     * Dopisuje pytanie o adres do istniejącego formularza (po polu „Warsztat i termin”), gdy go jeszcze nie ma.
     * Zwraca true, gdy pole dodano.
     */
    public static function addAddressField(FormDefinition $form): bool
    {
        $fields = array_values((array) $form->fields);
        foreach ($fields as $f) {
            if (($f['uid'] ?? null) === 'kwzaddr1' || ($f['label'] ?? null) === self::ADDRESS_LABEL) {
                return false;
            }
        }
        $new = ['uid' => 'kwzaddr1', 'label' => self::ADDRESS_LABEL, 'type' => 'text', 'required' => false,
            'placeholder' => 'ulica, numer, miejscowość', 'options' => null, 'help_text' => self::ADDRESS_HELP];
        $at = 0;
        foreach ($fields as $i => $f) {
            if (($f['uid'] ?? null) === 'kwzterm1') {
                $at = $i + 1;
                break;
            }
        }
        array_splice($fields, $at, 0, [$new]);
        $form->fields = $fields;
        $form->save();

        return true;
    }

    private function notifyEmail(): string
    {
        $env = trim((string) (getenv('NOTIFY_EMAIL') ?: ''));
        if ($env !== '') {
            return $env;
        }
        $slug = trim((string) (getenv('SITE_SLUG') ?: ''));
        $site = SiteSetting::query()->notTrashed()
            ->when($slug !== '', fn ($q) => $q->where(fn ($w) => $w->where('slug', $slug)->orWhere('site_name', $slug)))
            ->when($slug === '', fn ($q) => $q->where('site_template', 'kreatywni'))
            ->first();

        return trim((string) $site?->contact_email);
    }

    /** @return list<array<string, mixed>> */
    private function fields(): array
    {
        $field = fn (string $uid, string $label, string $type, array $extra = []) => $extra + [
            'uid' => $uid, 'label' => $label, 'type' => $type, 'required' => false,
            'placeholder' => null, 'options' => null, 'help_text' => null,
        ];

        return [
            $field('kwzterm1', 'Warsztat i termin', 'text', ['required' => true, 'placeholder' => 'np. Świece sojowe, 12 grudnia, 17:00',
                'help_text' => 'Wpisujemy go sami po kliknięciu „Zapisz się” w kalendarzu warsztatów.']),
            $field('kwzaddr1', self::ADDRESS_LABEL, 'text', ['placeholder' => 'ulica, numer, miejscowość',
                'help_text' => self::ADDRESS_HELP]),
            $field('kwzname1', 'Imię i nazwisko', 'text', ['required' => true, 'placeholder' => 'np. Anna Kowalska']),
            $field('kwzmail1', 'Adres e-mail', 'email', ['required' => true, 'placeholder' => 'np. anna@poczta.pl']),
            $field('kwztel01', 'Numer telefonu', 'tel', ['required' => true, 'placeholder' => 'np. 600 100 200']),
            $field('kwzcount', 'Liczba osób', 'number', ['required' => true, 'placeholder' => 'np. 2', 'help_text' => 'Ile osób zapisujesz razem z sobą?']),
            $field('kwzage01', 'Wiek uczestników', 'text', ['placeholder' => 'np. dorośli, dziecko 8 lat']),
            $field('kwznote1', 'Uwagi', 'textarea', ['placeholder' => 'Potrzeby uczestników (np. alergie, dostępność), pytania']),
            $field('kwzrodo1', 'Wyrażam zgodę na przetwarzanie moich danych osobowych w celu obsługi zapisu na warsztaty i kontaktu w tej sprawie.', 'consent', ['required' => true]),
        ];
    }
}
