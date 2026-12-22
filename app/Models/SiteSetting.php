<?php

namespace App\Models;

use App\Support\Color;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class SiteSetting extends Model implements HasMedia
{
    use InteractsWithMedia;
    // Wersjonowanie treści strony „Wesprzyj nas” (pola support_*): historia, porównanie i przywracanie
    // w panelu (Historia zmian). Zapis ustawień, który nie dotyka tych pól, nie tworzy wersji.
    use \App\Models\Concerns\HasRevisions;

    /** Kolor marki używany, gdy witryna nie ma własnego ani rodzica, od którego można go odziedziczyć. */
    public const DEFAULT_BRAND_COLOR = '#1e6dff';

    /**
     * Toggleable content modules, keyed by the identifier used in
     * `disabled_modules` and the `module:` route middleware.
     */
    public const MODULES = [
        'pages' => 'Podstrony',
        'news' => 'Aktualności',
        'polls' => 'Ankiety',
        'forms' => 'Kreator formularzy',
        'hero' => 'Slajder (hero)',
        'gallery' => 'Galeria',
        'projects' => 'Działania',
        'quick_actions' => 'Szybkie akcje',
        'feer_bands' => 'FEER Paski (paski z tekstem i przyciskami)',
        'partners' => 'Partnerzy',
        'strategy' => 'Strategia organizacji (planowanie działań)',
        'authorizations' => 'Rejestr pełnomocnictw i upoważnień',
        'events' => 'Szkolenia i wydarzenia',
        'courses' => 'Oferta szkoleń i zajęć (zapisy)',
        'changes2027' => 'Nowości i zmiany na 2027 rok (oferta i dokumenty)',
        'jobs' => 'Oferty pracy',
        'volunteering' => 'Wolontariat',
        'materials' => 'Materiały edukacyjne',
        'faq' => 'FAQ (pytania i odpowiedzi)',
        'bip' => 'BIP (Biuletyn Informacji Publicznej)',
        'support' => 'Wesprzyj nas',
        'reports' => 'Sprawozdania',
        'landing' => 'Landing page (kreator stron docelowych)',
        'timeline' => 'Oś czasu (historia organizacji)',
        'cooperation' => 'Zgłoszenia współpracy (formularz + skrzynka)',
        'help_map' => 'Mapa pomocy (punkty wsparcia na mapie)',
        'block_editor' => 'Edytor blokowy',
        'phone_book' => 'Książka telefoniczna (kto, numer i w jakiej sprawie dzwonić)',
        'contact' => 'Kontakt (strona kontaktu, formularz, podstrony i „Gdzie działamy”)',
        // Pozycje Działalności i Komunikacji wydzielone jako osobne moduły (22.11.2026): wyłączony moduł chowa
        // swoją pozycję w menu panelu, a jego ekrany w panelu pokazują „Moduł wyłączony”.
        'portals' => 'Portale (strony tematyczne kategorii działań)',
        'coordinators' => 'Koordynatorzy (osoby prowadzące działania)',
        'contact_inbox' => 'Wiadomości z formularza kontaktowego (skrzynka)',
        'meetings' => 'Zgłoszenia na spotkania (skrzynka)',
        'barriers' => 'Zgłoszenia barier dostępności (skrzynka)',
        'banners' => 'Bannery i strefy bannerów',
        'campaigns' => 'Kampanie i zbiórki (fundraising)',
        'donations' => 'Wpłaty (lista darowizn w panelu)',
        // Rozszerzenie z modules/Newsletter: aktywacja w Modułach systemu (globalnie) + przełącznik tej witryny.
        'newsletter' => 'Newsletter (zapisy i kampanie e-mail)',
        'podcasts' => 'Podcasty (odcinki i strona podcastów)',
        'persons' => 'Osoby (strony osób i ich lista w panelu)',
    ];

    /**
     * Moduły instalowane (modules/), które poza globalną aktywacją (Moduły systemu) można wyłączyć dla jednej witryny
     * w Ustawienia → Moduły — {@see isModuleEnabled()} bierze wtedy pod uwagę `disabled_modules`.
     */
    public const SITE_SWITCHABLE_PLUGINS = ['newsletter'];

    /**
     * Moduły bez osobnego uprawnienia w grupach użytkowników: Portale idą za Działaniami, Newsletter ma własne
     * uprawnienia (sekcja „Newsletter” w formularzu grupy), a skrzynki, koordynatorzy, bannery, zbiórki i wpłaty
     * są tylko dla administratora. Formularz grupy ich nie pokazuje na liście modułów.
     */
    public const MODULES_WITHOUT_GROUP_ACCESS = [
        'portals', 'coordinators', 'contact_inbox', 'meetings', 'barriers', 'banners', 'campaigns', 'donations', 'newsletter',
        // Osoby idą za uprawnieniem do Stron (lista osób jest w grupie tras Stron).
        'persons',
    ];

    /**
     * Grupy modułów w zakładce Ustawienia → Moduły (kolejność wyświetlania).
     * Moduł bez wpisu w MODULE_META trafia do grupy „Inne" — nic nie znika.
     */
    public const MODULE_GROUPS = [
        'content' => 'Treści',
        'community' => 'Komunikacja i społeczność',
        'organization' => 'Organizacja i dokumenty',
        'support' => 'Wsparcie i sprzedaż',
        'tools' => 'Narzędzia',
        'other' => 'Inne',
    ];

    /**
     * Opis modułów do widoku kart: grupa (klucz z MODULE_GROUPS), ikona Font
     * Awesome i jednozdaniowy opis. Jedno miejsce dla całego widoku modułów.
     */
    public const MODULE_META = [
        'pages' => ['group' => 'content', 'icon' => 'fa-file-lines', 'desc' => 'Strony z treścią, drzewo stron i ich szablony.'],
        'news' => ['group' => 'content', 'icon' => 'fa-newspaper', 'desc' => 'Aktualności z kategoriami, na stronie głównej i w archiwum.'],
        'hero' => ['group' => 'content', 'icon' => 'fa-images', 'desc' => 'Duży slajder z hasłami u góry strony głównej.'],
        'gallery' => ['group' => 'content', 'icon' => 'fa-camera', 'desc' => 'Albumy zdjęć z podpisami i tekstem alternatywnym.'],
        'projects' => ['group' => 'content', 'icon' => 'fa-diagram-project', 'desc' => 'Opisy działań i projektów organizacji.'],
        'timeline' => ['group' => 'content', 'icon' => 'fa-timeline', 'desc' => 'Najważniejsze wydarzenia z historii organizacji na osi czasu.'],
        'faq' => ['group' => 'content', 'icon' => 'fa-circle-question', 'desc' => 'Pytania i odpowiedzi pogrupowane tematycznie.'],
        'feer_bands' => ['group' => 'content', 'icon' => 'fa-grip-lines', 'desc' => 'Paski z tekstem i przyciskami wstawiane między sekcje strony.'],
        'events' => ['group' => 'community', 'icon' => 'fa-calendar-days', 'desc' => 'Kalendarz szkoleń i wydarzeń z zapisami.'],
        'courses' => ['group' => 'community', 'icon' => 'fa-chalkboard-user', 'desc' => 'Oferta szkoleń z terminami, limitem miejsc, listą rezerwową i zapisami.'],
        'changes2027' => ['group' => 'content', 'icon' => 'fa-wand-magic-sparkles', 'desc' => 'Zmiany w ofercie szkoleniowej i w dokumentach na 2027 rok, pokazywane na stronie blokiem „Nowości i zmiany 2027”.'],
        'volunteering' => ['group' => 'community', 'icon' => 'fa-hands-holding-child', 'desc' => 'Oferty wolontariatu i zgłoszenia chętnych.'],
        'cooperation' => ['group' => 'community', 'icon' => 'fa-handshake', 'desc' => 'Formularz zgłoszeń współpracy i skrzynka odpowiedzi.'],
        'polls' => ['group' => 'community', 'icon' => 'fa-square-poll-vertical', 'desc' => 'Krótkie ankiety dla odwiedzających stronę.'],
        'help_map' => ['group' => 'community', 'icon' => 'fa-map-location-dot', 'desc' => 'Punkty wsparcia zaznaczone na mapie.'],
        'partners' => ['group' => 'community', 'icon' => 'fa-people-group', 'desc' => 'Logotypy i opisy partnerów oraz sponsorów.'],
        'strategy' => ['group' => 'organization', 'icon' => 'fa-chess', 'desc' => 'Planowanie działań, zasobów i źródeł finansowania.'],
        'authorizations' => ['group' => 'organization', 'icon' => 'fa-file-signature', 'desc' => 'Rejestr pełnomocnictw i upoważnień z terminami ważności.'],
        'phone_book' => ['group' => 'organization', 'icon' => 'fa-address-book', 'desc' => 'Książka telefoniczna zespołu: kto, numer komórkowy i w jakiej sprawie dzwonić, z działami w tabelach.'],
        'contact' => ['group' => 'organization', 'icon' => 'fa-address-card', 'desc' => 'Strona kontaktu z podstronami w menu bocznym, formularz, „Gdzie działamy”, dojazd i dostępność biura, komunikat o zmianie godzin, wizytówka vCard.'],
        'reports' => ['group' => 'organization', 'icon' => 'fa-file-contract', 'desc' => 'Sprawozdania merytoryczne i finansowe do pobrania.'],
        'bip' => ['group' => 'organization', 'icon' => 'fa-landmark', 'desc' => 'Biuletyn Informacji Publicznej z dokumentami.'],
        'jobs' => ['group' => 'organization', 'icon' => 'fa-briefcase', 'desc' => 'Oferty pracy i rekrutacje.'],
        'support' => ['group' => 'support', 'icon' => 'fa-hand-holding-heart', 'desc' => 'Strona „Wesprzyj nas" z darowiznami i sposobami pomocy.'],
        'materials' => ['group' => 'support', 'icon' => 'fa-book-open', 'desc' => 'Materiały edukacyjne do pobrania lub zakupu.'],
        'forms' => ['group' => 'tools', 'icon' => 'fa-list-check', 'desc' => 'Własne formularze z polami do wyboru i listą zgłoszeń.'],
        'landing' => ['group' => 'tools', 'icon' => 'fa-rocket', 'desc' => 'Kreator stron docelowych, np. zapisów na webinar.'],
        'block_editor' => ['group' => 'tools', 'icon' => 'fa-cubes', 'desc' => 'Pełnoekranowy edytor z blokami dla stron, aktualności i działań. Wyłączony — treść edytujesz tylko zwykłym edytorem.'],
        'quick_actions' => ['group' => 'tools', 'icon' => 'fa-bolt', 'desc' => 'Skróty do najważniejszych akcji na stronie głównej.'],
        'portals' => ['group' => 'content', 'icon' => 'fa-table-columns', 'desc' => 'Portale kategorii działań pod adresem /portal/… z własnym opisem i kanałem RSS. Wyłączony — adresy portali zwracają 404.'],
        'coordinators' => ['group' => 'content', 'icon' => 'fa-user-tie', 'desc' => 'Lista koordynatorów działań w panelu (Działalność → Koordynatorzy).'],
        'contact_inbox' => ['group' => 'community', 'icon' => 'fa-envelope-open', 'desc' => 'Skrzynka wiadomości z formularza kontaktowego w panelu (Komunikacja → Skrzynka). Formularz na stronie działa dalej.'],
        'meetings' => ['group' => 'community', 'icon' => 'fa-handshake-angle', 'desc' => 'Skrzynka zgłoszeń na spotkania w panelu, z eksportem. Zapisy na stronie działają dalej.'],
        'barriers' => ['group' => 'community', 'icon' => 'fa-universal-access', 'desc' => 'Skrzynka zgłoszeń barier z deklaracji dostępności w panelu. Formularz na stronie zostaje (wymaga go ustawa) i wysyła e-mail.'],
        'banners' => ['group' => 'tools', 'icon' => 'fa-rectangle-ad', 'desc' => 'Bannery w strefach strony i ich statystyki. Wyłączony — strefy bannerów nic nie wyświetlają.'],
        'campaigns' => ['group' => 'support', 'icon' => 'fa-hand-holding-heart', 'desc' => 'Kampanie zbiórek z celem, paskiem postępu i wpłatami online, teksty podziękowań. Wyłączony — strony /kampanie zwracają 404.'],
        'podcasts' => ['group' => 'content', 'icon' => 'fa-podcast', 'desc' => 'Odcinki podcastu z odtwarzaczem i strona /podcasty. Wyłączony — znika z menu panelu, a /podcasty i odcinki zwracają 404.'],
        'persons' => ['group' => 'content', 'icon' => 'fa-address-card', 'desc' => 'Lista osób w panelu (Strony → Osoby): dodawanie, scalanie i usuwanie stron osób. Wyłączony — pozycja znika z menu, a ekrany listy osób są zablokowane.'],
        'newsletter' => ['group' => 'community', 'icon' => 'fa-envelope-open-text', 'desc' => 'Zapisy na newsletter na stronie i kampanie e-mail w panelu. Wyłączony — znika z menu panelu i ze strony (zapisy 404); wypis i preferencje z wysłanych maili działają dalej.'],
        'donations' => ['group' => 'support', 'icon' => 'fa-receipt', 'desc' => 'Lista wpłat w panelu: filtry, ręczne dodanie, zwrot, eksport CSV/XLSX. Płatności na stronie działają dalej.'],
    ];

    /**
     * Moduły z MODULES pogrupowane wg MODULE_GROUPS (puste grupy pominięte).
     *
     * @return array<string, array{label: string, modules: array<string, array{label: string, icon: string, desc: string}>}>
     */
    public static function groupedModules(): array
    {
        $groups = [];

        foreach (self::MODULES as $key => $label) {
            $meta = self::MODULE_META[$key] ?? [];
            $group = isset(self::MODULE_GROUPS[$meta['group'] ?? '']) ? $meta['group'] : 'other';

            $groups[$group]['modules'][$key] = [
                'label' => $label,
                'icon' => $meta['icon'] ?? 'fa-puzzle-piece',
                'desc' => $meta['desc'] ?? '',
            ];
        }

        $ordered = [];
        foreach (self::MODULE_GROUPS as $group => $groupLabel) {
            if (isset($groups[$group])) {
                $ordered[$group] = ['label' => $groupLabel, 'modules' => $groups[$group]['modules']];
            }
        }

        return $ordered;
    }

    /**
     * Profile w mediach społecznościowych (Ustawienia → Media i BIP), kolumna `<klucz>_url`. Kolejność = kolejność ikon
     * na stronie i pól w panelu. `host` = domena serwisu (dla skrótu „@nazwa” w polu), `hint` = podpowiedź pod polem.
     */
    public const SOCIAL_KEYS = [
        'facebook'       => ['label' => 'Facebook',        'icon' => 'bi bi-facebook', 'host' => 'www.facebook.com', 'placeholder' => 'https://www.facebook.com/…'],
        'facebook_group' => ['label' => 'Grupa na Facebooku', 'icon' => 'bi bi-people-fill', 'placeholder' => 'https://www.facebook.com/groups/…'],
        'instagram'      => ['label' => 'Instagram',       'icon' => 'bi bi-instagram', 'host' => 'www.instagram.com', 'placeholder' => 'https://www.instagram.com/… albo @nazwa'],
        'tiktok'         => ['label' => 'TikTok',          'icon' => 'bi bi-tiktok', 'host' => 'www.tiktok.com', 'at' => true, 'placeholder' => 'https://www.tiktok.com/@… albo @nazwa'],
        'youtube'        => ['label' => 'YouTube',         'icon' => 'bi bi-youtube', 'host' => 'www.youtube.com', 'at' => true, 'placeholder' => 'https://www.youtube.com/@… albo @nazwa'],
        'linkedin'       => ['label' => 'LinkedIn',        'icon' => 'bi bi-linkedin', 'placeholder' => 'https://www.linkedin.com/company/…'],
        'mastodon'       => ['label' => 'Mastodon',        'icon' => 'bi bi-mastodon', 'placeholder' => 'https://mastodon.social/@… albo @nazwa@serwer',
            'hint' => 'Adres profilu albo pełna nazwa @nazwa@serwer. Strona dostaje link rel="me", więc w Mastodonie przy adresie strony pojawi się zielony znaczek weryfikacji.'],
        'twitter'        => ['label' => 'Twitter / X',     'icon' => 'bi bi-twitter-x', 'host' => 'x.com', 'placeholder' => 'https://x.com/… albo @nazwa'],
        'substack'       => ['label' => 'Substack',        'icon' => 'bi bi-substack', 'placeholder' => 'https://nazwa.substack.com',
            'hint' => 'Najnowsze wpisy pojawią się na stronie głównej w sekcji „O tym piszemy” (kolejność ustawisz w zakładce „Strona główna”).'],
    ];

    /**
     * Adres profilu z pola w panelu: pełny adres zostaje (http → https), „@nazwa” albo „nazwa” zamienia się na adres
     * serwisu, „@nazwa@serwer” w Mastodonie na https://serwer/@nazwa, adres bez protokołu dostaje https://.
     * Zwraca null dla pustego pola, a niezmieniony tekst, gdy nie da się z niego zrobić adresu (walidacja go odrzuci).
     */
    public static function normalizeSocialUrl(string $key, mixed $value): ?string
    {
        $v = trim((string) $value);
        if ($v === '') {
            return null;
        }
        $meta = self::SOCIAL_KEYS[$key] ?? [];

        if ($key === 'mastodon' && preg_match('~^@?([A-Za-z0-9_]+)@([A-Za-z0-9.-]+\.[A-Za-z]{2,})$~', $v, $m)) {
            return 'https://'.strtolower($m[2]).'/@'.$m[1];
        }
        if (preg_match('~^http://~i', $v)) {
            return 'https://'.substr($v, 7);
        }
        if (preg_match('~^https://~i', $v)) {
            return $v;
        }
        if (isset($meta['host']) && preg_match('~^(?:@([A-Za-z0-9._-]+)|([A-Za-z0-9_-]+))$~', $v, $m)) {
            return 'https://'.$meta['host'].'/'.(! empty($meta['at']) ? '@' : '').($m[1] !== '' ? $m[1] : $m[2]);
        }
        if (preg_match('~^(www\.)?[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)+(/\S*)?$~', $v)) {
            return 'https://'.$v;
        }

        return $v;
    }

    /**
     * Wszystkie adresy profili witryny bez powtórzeń: z Media i BIP i z własnych ikon szablonu FEER (Ustawienia → Nagłówek).
     * Do danych strukturalnych (sameAs) i do linków rel="me".
     *
     * @return array<int, array{url: string, icon: string, label: string}>
     */
    public function allSocialProfiles(): array
    {
        $out = [];
        $rows = array_map(fn (array $l) => ['url' => $l[0], 'icon' => $l[1], 'label' => $l[2]], $this->socialLinks());
        if ($this->hasFixedHeader()) {
            foreach ($this->feerIcons() as $i) {
                $rows[] = ['url' => $i['url'], 'icon' => $i['icon'], 'label' => $i['label']];
            }
        }
        foreach ($rows as $r) {
            if (preg_match('~^https://~i', $r['url']) === 1) {
                $out[rtrim(strtolower($r['url']), '/')] ??= $r;
            }
        }

        return array_values($out);
    }

    /**
     * Profile w Mastodonie (pole Mastodon w Media i BIP albo własna ikona Mastodon): do <link rel="me"> w nagłówku strony,
     * dzięki któremu Mastodon weryfikuje adres strony w profilu.
     *
     * @return array<int, string>
     */
    public function mastodonProfileUrls(): array
    {
        return array_values(array_map(fn (array $r) => $r['url'], array_filter($this->allSocialProfiles(), fn (array $r) => $r['icon'] === 'bi bi-mastodon')));
    }

    /** Konto autora do <meta name="fediverse:creator"> („@nazwa@serwer”) z pierwszego profilu w Mastodonie; null bez profilu. */
    public function fediverseCreator(): ?string
    {
        foreach ($this->mastodonProfileUrls() as $url) {
            if (preg_match('~^https://([^/]+)/@([A-Za-z0-9_]+)/?$~i', $url, $m)) {
                return '@'.$m[2].'@'.strtolower($m[1]);
            }
        }

        return null;
    }

    /**
     * Tabs of the site-settings admin screen, keyed by the value used in the
     * `?tab=` query param and the in-page Alpine state. Single source of truth
     * shared by the settings form and the sidebar sub-menu, so the two never
     * drift apart.
     */
    public const SETTINGS_TABS = [
        'general' => 'Ogólne',
        'header'  => 'Nagłówek',
        'colors' => 'Kolory',
        'maintenance' => 'Serwis',
        'seo' => 'SEO',
        'contact' => 'Kontakt',
        'social' => 'Media i BIP',
        'registry' => 'Dane rejestrowe',
        'accessibility' => 'Dostępność',
        'support' => 'Wesprzyj nas',
        'content' => 'Treści',
        'modules' => 'Moduły',
        'homepage' => 'Strona główna',
        'template' => 'Szablon strony',
        'login' => 'Logowanie',
        'mail' => 'Poczta',
        'join' => 'Dołącz do nas',
        'szo' => 'SZO',
    ];

    /**
     * Podział zakładek ustawień na kategorie w menu bocznym panelu (zamiast jednej listy
     * szesnastu pozycji). Każda zakładka z SETTINGS_TABS musi trafić do dokładnie jednej kategorii.
     */
    /** Teksty strony „Dołącz do nas" (klucz => [etykieta w panelu, wartość domyślna]). */
    public const JOIN_US_TEXTS = [
        'intro' => ['Zdanie pod tytułem (gdy strona „Dołącz do nas” nie ma własnego wstępu)', 'Wybierz, jak chcesz się zaangażować.'],
        'paths_label' => ['Kafle — nazwa dla czytników ekranu', 'Sposoby zaangażowania'],
        'vol_title' => ['Kafel Wolontariat — tytuł', 'Wolontariat'],
        'vol_text' => ['Kafel Wolontariat — opis', 'Działaj z nami i podaruj czas oraz umiejętności.'],
        'job_title' => ['Kafel Praca — tytuł', 'Praca'],
        'job_text' => ['Kafel Praca — opis', 'Dołącz do zespołu i sprawdź aktualne oferty.'],
        'coop_title' => ['Kafel Współpraca — tytuł', 'Współpraca'],
        'coop_text' => ['Kafel Współpraca — opis', 'Zostań partnerem: biznes, samorząd, nauka lub NGO.'],
        'support_title' => ['Kafel Wsparcie — tytuł', 'Wsparcie'],
        'support_text' => ['Kafel Wsparcie — opis', 'Wesprzyj nasze działania darowizną.'],
        'news_title' => ['Kafel Newsletter — tytuł', 'Newsletter'],
        'news_text' => ['Kafel Newsletter — opis', 'Zapisz się, bądź na bieżąco i opowiedz o nas innym.'],
        'hub_title' => ['Własne kafelki ze strony — nagłówek', 'Na skróty'],
        'vol_h' => ['Sekcja wolontariatu — nagłówek', 'Oferty wolontariatu'],
        'vol_sub' => ['Sekcja wolontariatu — zdanie pod nagłówkiem', 'Dołącz do konkretnego działania. Każda oferta opisuje, na czym polega pomoc.'],
        'vol_more' => ['Sekcja wolontariatu — link „Wszystkie”', 'Wszystkie oferty'],
        'vol_empty' => ['Sekcja wolontariatu — tekst, gdy brak ofert', 'Obecnie nie prowadzimy naboru wolontariuszy. Zajrzyj wkrótce albo napisz do nas, chętnie porozmawiamy o Twoich pomysłach.'],
        'vol_cta' => ['Karta oferty — napis', 'Zobacz ofertę'],
        'job_h' => ['Sekcja pracy — nagłówek', 'Oferty pracy'],
        'job_sub' => ['Sekcja pracy — zdanie pod nagłówkiem (puste = „Dołącz do zespołu [nazwa organizacji]”)', ''],
        'job_more' => ['Sekcja pracy — link „Wszystkie”', 'Wszystkie oferty'],
        'job_empty' => ['Sekcja pracy — tekst, gdy brak ofert', 'Obecnie nie prowadzimy rekrutacji. Jeśli chcesz z nami pracować w przyszłości, napisz do nas.'],
        'job_cta' => ['Karta oferty — napis', 'Zobacz ofertę'],
        'how_h' => ['„Jak to działa” — nagłówek', 'Jak to działa'],
        'how_1_t' => ['Krok 1 — tytuł', 'Wybierz formę'],
        'how_1' => ['Krok 1 — opis', 'Wolontariat, praca, współpraca albo wsparcie.'],
        'how_2_t' => ['Krok 2 — tytuł', 'Zgłoś się'],
        'how_2' => ['Krok 2 — opis', 'Wypełnij krótki formularz przy ofercie albo napisz do nas.'],
        'how_3_t' => ['Krok 3 — tytuł', 'Działamy razem'],
        'how_3' => ['Krok 3 — opis', 'Odezwiemy się, ustalimy szczegóły i zaczniemy wspólnie.'],
        'contact_text' => ['Ramka kontaktu — tekst', 'Nie wiesz, która forma jest dla Ciebie? Napisz, doradzimy, gdzie Twoja pomoc przyda się najbardziej.'],
        'contact_btn' => ['Ramka kontaktu — napis przycisku', 'Skontaktuj się z nami'],
    ];

    /** Tekst strony „Dołącz do nas": własny (jeśli wpisany) albo domyślny. */
    public function joinText(string $key): string
    {
        $own = is_array($this->join_us_texts) ? ($this->join_us_texts[$key] ?? null) : null;

        return is_string($own) && trim($own) !== '' ? $own : (self::JOIN_US_TEXTS[$key][1] ?? '');
    }

    public const SETTINGS_TAB_GROUPS = [
        'Wygląd' => ['general', 'header', 'colors', 'template', 'homepage'],
        'Stan witryny' => ['maintenance'],
        'Treści i dane' => ['content', 'contact', 'social', 'support', 'join', 'registry'],
        'Funkcje i integracje' => ['modules', 'login', 'mail', 'szo'],
        'SEO i dostępność' => ['seo', 'accessibility'],
    ];

    /**
     * Reorderable sections of the homepage. "ankieta" bundles the poll and
     * quick-actions blocks, which always render side by side as one section.
     */
    public const HOMEPAGE_SECTIONS = [
        'hero' => 'Slajder (hero)',
        'news' => 'Aktualności',
        'events' => 'Szkolenia i wydarzenia',
        'ankieta' => 'Ankieta i szybkie akcje',
        'gallery' => 'Galeria',
        'substack' => 'O tym piszemy (Substack)',
    ];

    /**
     * Available site templates, keyed by the value stored in `site_template`.
     */
    public const SITE_TEMPLATES = [
        'default'      => 'Domyślny (NGO/fundacja — klasyczny)',
        'ngo'          => 'NGO / fundacja (rozbudowany)',
        'ngo_mix'      => 'NGO / fundacja (mieszany — klasyczna belka i stopka, rozbudowana strona główna)',
        'feer'         => 'FEER (dedykowany szablon Fundacji FEER wg Brand booka 2024 — własna paleta, Montserrat, płasko)',
        'municipality' => 'Gmina / urząd',
        'federation'   => 'Federacja organizacji (wielobarwna, nowoczesna)',
        'wrzos'        => 'Federacja organizacji (czerwono-biała, pasek dostępności, siatka wartości)',
        'ngo_3'        => 'NGO / fundacja (rozbudowany 3 — hero, skróty, statystyki, newsletter)',
        'test2'        => 'Test 2 (urząd/jednostka miejska — biały nagłówek, menu z kreskami, slider z kaflami skrótów)',
        'test3'        => 'Test 3 (portal miejski — pasek ułatwień, kolorowe belki kategorii, slider z kaflami, aktualności z filtrem, liczby, galeria)',
        'elearning'    => 'eLearning (platforma kursów — granatowy nagłówek, hero, kursy w kategoriach, liczby, dla kogo, eksperci, partnerzy, FAQ)',
        'podcasts'     => 'Podcasty (ciemny nagłówek, najnowszy odcinek z odtwarzaczem, siatka odcinków, partnerzy)',
        'materialy'    => 'Materiały edukacyjne (biblioteka na stronie głównej: najnowsze, wyszukiwarka i filtry, karty materiałów)',
        'vm'           => 'VM — fundacja (slider z kartą, blok powitalny, Wiedza, newsletter; styl Vis Maior)',
        'bu2'          => 'BU2 — jednostka uczelni (biały nagłówek z mega menu, menu boczne z drzewa menu, slider z panelem, aktualności, kontakt)',
        'pietrus'      => 'Piętrus — fundacja pomocowa (pomarańcz i grafit, Roboto Slab, hero ze zdjęciem, „Jak pomagamy”, 1,5% podatku, podstrony z menu bocznym)',
        'bezpieczenstwo' => 'Bezpieczeństwo — instytut/organizacja strażnicza, wzór bezpieczenstwo.org (grafit, niebieski i czerwony, Work Sans, zakładki odbiorców, hero ze zdjęciem i kartą, manifest, „Jak pomagamy”)',
        'ready4it'     => 'Ready4IT — społeczność IT i meetupy (granat i pomarańcz, Mona Sans, pasek najbliższego wydarzenia, mozaika projektów, kalendarz)',
    ];

    /**
     * Krótkie nazwy i jednozdaniowe opisy szablonów — do kart wyboru w panelu (łatwiej je odróżnić niż po długich
     * etykietach z SITE_TEMPLATES). [nazwa, opis, kolor akcentu].
     */
    public const SITE_TEMPLATE_BRIEF = [
        'default'      => ['Klasyczny', 'Prosty układ NGO: belka, treść, stopka. Neutralny i spokojny.', '#475569'],
        'ngo'          => ['NGO rozbudowany', 'Hero, trzy aktualności, działania, wydarzenia i karuzela.', '#0f766e'],
        'ngo_mix'      => ['NGO mieszany', 'Klasyczna belka i stopka, ale bogata strona główna ze szkoleniami.', '#0e7490'],
        'ngo_3'        => ['NGO 3', 'Hero, skróty, statystyki i newsletter — nowocześniejszy NGO.', '#1d4ed8'],
        'feer'         => ['FEER', 'Szablon Fundacji FEER wg brand booka: Montserrat, płasko, ciemny pasek.', '#0b5fff'],
        'municipality' => ['Gmina / urząd', 'Formalny układ urzędu: skróty, aktualności, pasek ułatwień.', '#7c2d12'],
        'federation'   => ['Federacja', 'Wielobarwny i nowoczesny, dla federacji organizacji.', '#7e22ce'],
        'wrzos'        => ['Wrzos', 'Czerwono-biały, pasek dostępności, siatka wartości.', '#b91c1c'],
        'test2'        => ['Urząd — białe menu', 'Biały nagłówek, menu z kreskami, slider z kaflami skrótów.', '#334155'],
        'test3'        => ['Portal miejski', 'Kolorowe belki kategorii, slider, aktualności z filtrem, galeria.', '#c2410c'],
        'elearning'    => ['eLearning', 'Granatowy nagłówek, kursy w kategoriach, eksperci, FAQ.', '#1e3a8a'],
        'podcasts'     => ['Podcasty', 'Ciemny nagłówek, najnowszy odcinek z odtwarzaczem, siatka odcinków.', '#111827'],
        'materialy'    => ['Materiały edukacyjne', 'Biblioteka materiałów jako strona główna: najnowsze, wyszukiwarka, karty.', '#1a5fe0'],
        'vm'           => ['VM — Vis Maior', 'Slider z kartą, blok powitalny, sekcja Wiedza, newsletter.', '#15803d'],
        'bu2'          => ['BU2', 'Uczelniany: mega menu, menu boczne, zakładki i kafle podstron, slider z panelem.', '#00488e'],
        'pietrus'      => ['Piętrus', 'Ciepła fundacja: pomarańcz i grafit, hero ze zdjęciem, „Jak pomagamy”, 1,5% podatku, menu boczne.', '#b83a07'],
        'bezpieczenstwo' => ['Bezpieczeństwo', 'Jak bezpieczenstwo.org: grafit, niebieski i czerwony, zdjęcie z kartą, manifest, ciemny blok usług.', '#2b6cb0'],
        'ready4it'     => ['Ready4IT', 'Meetupy i społeczność IT: granat i pomarańcz, najbliższe wydarzenie, mozaika projektów, kalendarz.', '#ff6a1f'],
    ];

    /**
     * Warianty motywu FEER (podmodel szablonu `feer`): nagłówek, stopka i podstrony zostają FEER, zmienia się układ
     * strony głównej. Wariant działa tylko przy szablonie `feer`.
     */
    public const THEME_VARIANTS = [
        'default'  => 'Standardowy FEER (hero, skróty, aktualności, szkolenia, działania)',
        'feer_is'  => 'FEER IS (portal usług, układ jak gov.pl: zakładki odbiorców, siatka usług, aktualności)',
    ];

    /**
     * Link „Powrót do portalu Fundacji” dla witryny w sieci (zawsze widoczny w górnym pasku); napis i adres można
     * zmienić w ustawieniach tej witryny. Witryna główna nie ma takiego linku.
     *
     * @return array{label: string, url: string}|null
     */
    public function parentPortalLink(): ?array
    {
        if (! $this->parent_site_id) {
            return null;
        }

        $parent = static::query()->find($this->parent_site_id);

        return [
            'label' => trim((string) ($this->parent_link_label ?? '')) ?: 'Powrót do portalu Fundacji',
            'url' => trim((string) ($this->parent_link_url ?? '')) ?: ($parent ? current_site_url($parent) : rtrim((string) config('app.url'), '/')),
        ];
    }

    /** Nazwa sekcji działań: w motywie FEER IS (instytucja szkoleniowa) „Nasze szkolenia”. */
    public function projectsLabel(): string
    {
        return $this->themeVariant() === 'feer_is' ? 'Nasze szkolenia' : 'Nasze działania';
    }

    /**
     * Moduły zbędne w witrynie instytucji szkoleniowej (motyw FEER IS): działania (zastąpione ofertą szkoleń), praca,
     * wolontariat, ankiety, mapa pomocy, strategia, pełnomocnictwa, oś czasu, sprawozdania, landing page, BIP,
     * materiały edukacyjne i galeria. Zostają m.in. podstrony, aktualności, formularze, slajder, wydarzenia, szkolenia,
     * FAQ, partnerzy i wsparcie. Stosuje FeerIsModulesSeeder; potem można je włączać z powrotem w Ustawienia → Moduły.
     */
    public const FEER_IS_DISABLED_MODULES = [
        'projects', 'jobs', 'volunteering', 'polls', 'help_map', 'strategy', 'authorizations',
        'timeline', 'reports', 'landing', 'bip', 'materials', 'gallery',
    ];

    /**
     * Oddziały na stronie kontaktowej: tylko wiersze z nazwą (puste zalążki z formularza pomijamy).
     *
     * @return list<array<string, string>>
     */
    public function contactBranches(): array
    {
        return collect($this->contact_branches ?? [])
            ->filter(fn ($b) => is_array($b) && filled($b['name'] ?? null))
            ->values()->all();
    }

    /** Czy formularz zapisu na szkolenia (moduł „Szkolenia i zajęcia”) jest włączony; brak ustawienia = włączony. */
    public function coursesRegistrationEnabled(): bool
    {
        $value = $this->getAttribute('courses_registration_enabled');

        return $value === null || (bool) $value;
    }

    /** Wariant motywu: `feer_is` tylko przy szablonie FEER, w pozostałych przypadkach `default`. */
    public function themeVariant(): string
    {
        return ($this->site_template ?? 'default') === 'feer'
            && array_key_exists((string) ($this->theme_variant ?? ''), self::THEME_VARIANTS)
            ? (string) $this->theme_variant
            : 'default';
    }

    /**
     * Zakładki odbiorców portalu usług z pola „Etykieta|slug strony|ikona”, jedna na wiersz (ikona opcjonalna, np.
     * mi-groups). Usługi w zakładce to opublikowane podstrony wskazanej strony.
     *
     * @return list<array{label: string, slug: string, icon: string}>
     */
    public function servicesTabs(): array
    {
        $tabs = [];

        foreach (preg_split('/\R/u', (string) ($this->services_tabs ?? '')) ?: [] as $line) {
            [$label, $slug, $icon] = array_pad(array_map('trim', explode('|', $line, 3)), 3, '');

            if ($label !== '' && $slug !== '') {
                $tabs[] = ['label' => $label, 'slug' => ltrim($slug, '/'), 'icon' => preg_match('/^(mi-|fa-|bi-)?[a-z0-9 _-]+$/i', $icon) ? $icon : ''];
            }
        }

        return $tabs;
    }

    /**
     * Layouts for the main navigation bar, keyed by the value stored in
     * `header_layout`.
     */
    /** Układy sekcji „Numery rachunków bankowych" na stronie kontaktowej. */
    public const BANK_ACCOUNTS_LAYOUTS = [
        'cards'     => 'Karty w siatce (ikona, przeznaczenie, numer, „Kopiuj")',
        'list'      => 'Lista wierszy (przeznaczenie po lewej, numer po prawej)',
        'table'     => 'Tabela (przeznaczenie | numer | kopiuj) — jak w BIP',
        'highlight' => 'Wyróżniony główny rachunek + pozostałe jako lista',
    ];

    public const HEADER_LAYOUTS = [
        'classic' => 'Klasyczny (menu na białym tle, obok logo)',
        'brand_bar' => 'Pasek w kolorze marki (menu na osobnym pasku pod logo)',
        'brand_bar_inline' => 'Pasek w kolorze marki (menu w jednym rzędzie z logo)',
        'wide_mission' => 'Wide (logo | misja | 3×social + CTA) — menu na pasku poniżej',
        'office_bar' => 'Urzędowy (logo | nr konta | BIP + social + szukajka z boku) — menu na pasku poniżej',
        'institutional' => 'Instytucjonalny (logo | logotypy partnerów — pod linią menu z ciemnymi panelami, BIP, dostępność i szukaj)',
    ];

    /**
     * Rozmieszczenie elementów w nagłówku „Szeroka belka", wg wartości
     * w `wide_mission_layout`.
     */
    public const WIDE_MISSION_LAYOUTS = [
        'right' => 'Wszystko po prawej (social + CTA, pod spodem numer konta)',
        'bar'   => 'Pasek wsparcia nad belką (numer konta i „Wesprzyj" osobno, w belce social + CTA)',
    ];

    /**
     * Warianty wyglądu strony kontaktowej, wg wartości w `contact_layout`.
     */
    public const CONTACT_LAYOUTS = [
        'classic' => 'Klasyczny (jedna kolumna: formularz + dane z boku, sekcje pod spodem)',
        'split'   => 'Kafelkowy (nagłówek z kaflami kontaktu, formularz w karcie, dane w przyklejonym panelu)',
        'card'    => 'Wizytówka (na wierzchu adres biura, telefon i e-mail, pod spodem formularz)',
        'feer'    => 'FEER (dane po lewej, formularz w karcie po prawej — dedykowany szablonowi FEER)',
        'tabs'    => 'Instytucjonalny (ciemny pas z tytułem, pasek zakładek, dane teleadresowe zamiast mapy)',
        'team'    => 'Z zespołem (dane i formularz obok siebie, pod spodem osoby z książki telefonicznej: zakres spraw, telefon, e-mail)',
    ];

    /**
     * Rich text editor used for page/news/project content fields.
     */
    public const EDITORS = [
        'tinymce' => 'TinyMCE',
        'ckeditor' => 'CKEditor 5',
    ];

    /**
     * Target audience of a project/news, driving which colour palette its page
     * uses: the default brand colour or the dedicated NGO colour.
     */
    public const AUDIENCES = [
        'brand' => 'Kolor marki (domyślny)',
        'ngo' => 'NGO (dedykowany kolor)',
    ];

    /**
     * BIP display modes: 'internal' uses the built-in document module,
     * 'external' shows a link to a separately hosted BIP service.
     */
    public const BIP_MODES = [
        'internal' => 'Własny BIP (dokumenty wbudowane)',
        'external' => 'Zewnętrzny BIP (odnośnik do innej strony)',
    ];

    /**
     * Rodzaje witryn sieci: zwykła sub-witryna albo Biuletyn Informacji
     * Publicznej — witryna, której stroną główną jest BIP (np. bip.feer.org.pl),
     * z własnymi dokumentami, logo i nagłówkiem.
     */
    public const SITE_KINDS = [
        'standard' => 'Zwykła witryna',
        'bip' => 'Biuletyn Informacji Publicznej (BIP)',
    ];

    /**
     * Mail gateway modes selectable in the admin panel. "default" keeps the
     * .env configuration; "smtp" uses the panel-provided SMTP settings.
     */
    public const MAIL_TRANSPORTS = [
        'default' => 'Dziedzicz z serwera (.env)',
        'smtp' => 'Własny serwer SMTP',
        'sendmail' => 'Wbudowana poczta PHP (sendmail)',
        'msgraph' => 'Microsoft 365 (Graph API)',
    ];

    /**
     * SMTP encryption options; empty value means no encryption.
     */
    public const MAIL_ENCRYPTIONS = [
        '' => 'Brak',
        'tls' => 'TLS (STARTTLS)',
        'ssl' => 'SSL',
    ];

    /**
     * Moduł strategii jest opcjonalny (opt-in): każdy nowo utworzony rekord
     * ustawień startuje z nim na liście wyłączonych — admin włącza go
     * świadomie w Ustawienia → Moduły.
     */
    protected $attributes = [
        'disabled_modules' => '["strategy"]',
    ];

    protected $fillable = [
        'slug', 'domain', 'parent_site_id', 'site_kind',
        'site_name', 'site_name_genitive', 'tagline', 'brand_color', 'brand_color_2', 'brand_color_3', 'brand_color_4', 'brand_skip_contrast', 'nav_dark_text', 'ngo_skip_contrast', 'meta_description', 'allow_indexing', 'ga_measurement_id', 'matomo_url', 'matomo_site_id', 'matomo_cookieless', 'clarity_project_id', 'chatwoot_url', 'chatwoot_website_token', 'disabled_modules', 'homepage_section_order', 'homepage_sections_hidden', 'events_home_color', 'quick_actions_panel_negative',
        'bip_url', 'bip_intro', 'bip_editor_name', 'bip_editor_email', 'bip_gov_url', 'bip_mode', 'bip_show_reports', 'home_search_enabled', 'join_us_texts', 'facebook_url', 'facebook_group_url', 'twitter_url', 'instagram_url', 'linkedin_url', 'youtube_url', 'substack_url', 'tiktok_url', 'mastodon_url',
        'contact_address', 'contact_city', 'contact_email', 'contact_phone', 'contact_phone_hours', 'contact_office_hours', 'contact_intro', 'contact_bank_accounts', 'contact_bank_accounts_note', 'contact_bank_accounts_layout',
        'contact_correspondence_title', 'contact_correspondence_note',
        'contact_meeting_title', 'contact_online_meeting_url', 'contact_online_meeting_label', 'contact_online_meeting_text',
        'contact_schedule_title', 'contact_schedule', 'contact_schedule_enabled', 'contact_no_schedule_note', 'contact_remote_note', 'contact_meeting_notify_email',
        'contact_edelivery_address',
        'contact_show_form', 'contact_show_bank_accounts', 'contact_show_coordinators',
        'contact_shipping_note', 'contact_paczkomat_code', 'contact_paczkomat_address', 'contact_paczkomat_location', 'contact_shipping_phone', 'contact_shipping_visible',
        'contact_box_text', 'contact_box_link_label', 'contact_box_link_url', 'contact_box_visible_from', 'contact_box_visible_until',
        'homepage_banner_text', 'homepage_banner_link_label', 'homepage_banner_link_url', 'homepage_banner_visible_from', 'homepage_banner_visible_until',
        'newsletter_code', 'newsletter_mailer', 'newsletter_from_address', 'newsletter_from_name', 'newsletter_reply_to', 'newsletter_ses_key', 'newsletter_ses_secret', 'newsletter_ses_region', 'newsletter_mailgun_domain', 'newsletter_mailgun_secret', 'newsletter_mailgun_endpoint', 'newsletter_postmark_token', 'newsletter_smtp_host', 'newsletter_smtp_port', 'newsletter_smtp_username', 'newsletter_smtp_password', 'newsletter_smtp_encryption', 'newsletter_rate_per_minute', 'newsletter_rate_per_day', 'newsletter_webhook_secret', 'newsletter_sms_provider', 'newsletter_sms_token', 'newsletter_sms_sender', 'newsletter_turnstile_site_key', 'newsletter_turnstile_secret', 'newsletter_doi_ttl_days', 'newsletter_retention_days', 'newsletter_track_opens', 'newsletter_track_clicks', 'newsletter_webpush_enabled', 'newsletter_szo_sync', 'newsletter_szo_form', 'newsletter_crm_sync', 'newsletter_crm_webhook_url', 'newsletter_crm_webhook_secret', 'newsletter_require_approval', 'newsletter_mautic_sync', 'newsletter_mautic_url', 'newsletter_mautic_username', 'newsletter_mautic_password', 'newsletter_mautic_segment', 'newsletter_mautic_confirm_email', 'newsletter_mautic_campaigns', 'newsletter_mailerlite_token', 'newsletter_getresponse_token', 'header_layout', 'blocked_options', 'federation_hero_tiles', 'federation_join_benefits', 'federation_hero_heading', 'federation_hero_intro', 'federation_colorful_nav', 'federation_colorful_nav_items', 'federation_show_org_spotlight', 'federation_show_members_banner', 'show_topbar_bip', 'show_topbar_social', 'content_editor',
        'wrzos_intro_heading', 'wrzos_intro_text', 'wrzos_values',
        'ngo_3_stats',
        'vm_intro_heading', 'vm_intro_text', 'vm_intro_buttons', 'vm_knowledge_page_id',
        'vm_newsletter_text', 'vm_header_badge_alt', 'vm_footer_note',
        'infobar_show_date', 'infobar_show_nameday', 'office_show_account', 'office_show_search',
        'contact_layout', 'contact_office_address', 'contact_office_city', 'contact_office_building',
        'contact_office_note', 'contact_office_photo_alt', 'contact_hero_photo', 'contact_options', 'footer_options', 'header_options',
        'site_url', 'maintenance_mode', 'maintenance_message', 'under_construction', 'under_construction_message', 'mourning_mode', 'mourning_from', 'mourning_until',
        'notice_enabled', 'notice_title', 'notice_text', 'notice_style', 'notice_on_home', 'notice_on_contact',
        'phonebook_title', 'phonebook_lead', 'phonebook_layout', 'phonebook_sort', 'phonebook_hide_numbers',
        'microsoft_login_enabled', 'microsoft_only_login', 'emergency_login_token', 'microsoft_client_id', 'microsoft_client_secret', 'microsoft_tenant_id',
        'google_login_enabled', 'google_client_id', 'google_client_secret',
        'member_login_enabled', 'member_allowed_domains', 'metka_mode', 'metka_types', 'metka_entity', 'metka_show_entity', 'metka_shared_accounts', 'sso_enabled', 'sso_only_login', 'passkey_login_enabled', 'sso_name', 'sso_issuer', 'sso_client_id', 'sso_client_secret', 'sso_scopes', 'ai_enabled', 'ai_api_key', 'ai_model', 'menu_highlight_color', 'szo_api_url', 'szo_enabled', 'szo_token', 'szo_default_form', 'szo_donation_form', 'szo_timeout', 'cleantalk_enabled', 'cleantalk_access_key', 'yubico_client_id', 'yubico_secret_key', 'two_factor_required_admins',
        'przelewy24_sandbox', 'przelewy24_merchant_id', 'przelewy24_pos_id', 'przelewy24_crc', 'przelewy24_api_key',
        'unsplash_access_key', 'cookie_banner_enabled', 'cookie_banner_text', 'show_cms_credit',
        'mail_transport', 'mail_from_address', 'mail_from_name', 'mail_host', 'mail_port', 'mail_username', 'mail_password', 'mail_encryption',
        'msgraph_tenant_id', 'msgraph_client_id', 'msgraph_client_secret', 'msgraph_sender', 'msgraph_save_to_sent', 'forms_mail_via_msgraph',
        'show_coordinators', 'ngo_color', 'sub_brands',
        'logo_alt', 'logo_only',
        'news_layout', 'projects_layout', 'project_sections_nav', 'paid_activity_info', 'paid_info_page_id', 'projects_terms_enabled', 'projects_subprojects_enabled', 'projects_extras_enabled', 'portals_enabled', 'show_print_button', 'force_panel_nav', 'projects_stages_enabled', 'projects_team_funding_enabled', 'volunteer_layout',
        'site_template', 'podcasts_template', 'is_cta_label', 'is_cta_url', 'parent_link_label', 'parent_link_url', 'contact_branches', 'contact_branches_title', 'courses_registration_enabled', 'theme_variant', 'services_tabs', 'services_all_label', 'services_all_url', 'municipality_shortcuts_slug', 'municipality_carousel_title',
        'municipality_weather_lat', 'municipality_weather_lon', 'municipality_show_google_translate',
        'wide_mission_social_1', 'wide_mission_social_2', 'wide_mission_social_3', 'wide_mission_layout', 'wide_mission_cta_label', 'wide_mission_cta_url', 'wide_mission_cta2_label', 'wide_mission_cta2_url', 'wide_mission_cta_color', 'wide_mission_cta2_color', 'wide_mission_show_mission', 'wide_mission_highlight_account', 'wide_mission_nav_align', 'wide_mission_search_in_nav', 'wide_mission_sidebar', 'wide_mission_sidebar_style', 'wide_mission_nav_style', 'wide_mission_nav_hover_white', 'wide_mission_nav_active_white', 'wide_mission_nav_icons_white', 'hero_mission_slide', 'hero_mission_bg', 'hero_mission_order', 'hero_single',
        'krs_number', 'nip_number', 'regon_number', 'projects_intro', 'materials_intro', 'materials_notice',
        'accessibility_entity_name', 'accessibility_status', 'accessibility_status_note',
        'accessibility_page_published_at', 'accessibility_page_updated_at', 'accessibility_declaration_date',
        'accessibility_review_method', 'accessibility_contact_name', 'accessibility_contact_email',
        'accessibility_contact_phone', 'accessibility_architectural',
        'bank_account_number', 'bank_account_tax_number',
        'donation_amounts', 'donation_intro', 'donation_headline', 'donation_impacts', 'donation_use_note', 'donation_reports_url', 'fundraising_texts',
        'support_intro', 'support_quick_transfer_url', 'support_buycoffee_url',
        'support_wplacam_url', 'support_method4_title', 'support_method4_text', 'support_method4_cta_label',
        'support_show_partners', 'support_steps_hidden', 'support_steps_title', 'support_steps_subtitle', 'support_step1_title', 'support_step1_text', 'support_step2_title', 'support_step2_text', 'support_step3_title', 'support_step3_text', 'support_testimonial_quote', 'support_testimonial_author', 'support_testimonial_role',
        'support_fundraiser_title', 'support_fundraiser_text', 'support_fundraiser_goal', 'support_fundraiser_raised',
        'support_fundraiser_url', 'support_fundraiser_cta_label',
        'support_hero_badge', 'support_hero_title', 'support_hero_subtitle', 'support_hero_cta_label',
        'support_benefits_title', 'support_benefits_subtitle',
        'support_benefit1_icon', 'support_benefit1_title', 'support_benefit1_text',
        'support_benefit2_icon', 'support_benefit2_title', 'support_benefit2_text',
        'support_benefit3_icon', 'support_benefit3_title', 'support_benefit3_text',
        'support_methods_title', 'support_faq',
        'support_method1_title', 'support_method1_account_label', 'support_method1_tax_label',
        'support_transfer_title', 'support_method1_transfer_label',
        'support_method2_title', 'support_method2_text', 'support_method2_cta_label',
        'support_method3_title', 'support_method3_text', 'support_method3_cta_label',
        'support_outro_title', 'support_outro_subtitle',
        'cache_config',
    ];

    /**
     * Built-in copy for the /wsparcie page. Each of these fields is editable in
     * the admin settings; when its column is empty the value here is shown, so
     * the page renders identically before an admin ever touches it.
     */
    public const SUPPORT_DEFAULTS = [
        'support_hero_badge' => 'Wesprzyj nas',
        'support_hero_title' => 'Razem uczymy empatii i dostępności',
        'support_hero_subtitle' => 'Prowadzimy szkolenia dla osób z dysfunkcją wzroku, zajęcia o niepełnosprawności dla dzieci i młodzieży oraz wspieramy technologicznie organizacje pozarządowe. Twoja darowizna pozwala nam robić to dalej.',
        'support_hero_cta_label' => 'Wpłać teraz',

        'support_steps_title' => 'Jak wesprzeć w trzech krokach',
        'support_steps_subtitle' => 'Wpłata zajmuje chwilę. Wybierz sposób, który jest dla Ciebie najwygodniejszy.',
        'support_step1_title' => 'Wybierz sposób',
        'support_step1_text' => 'Darowizna online, przelew tradycyjny albo wirtualna kawa na BuyCoffee.',
        'support_step2_title' => 'Wpłać',
        'support_step2_text' => 'Online zapłacisz BLIK-iem, szybkim przelewem lub kartą (Przelewy24). Numer konta i tytuł przelewu znajdziesz niżej na tej stronie.',
        'support_step3_title' => 'Zdecyduj o liście wpłat',
        'support_step3_text' => 'Przy darowiźnie online wybierasz, czy Twoje imię ma pojawić się na liście ostatnich wpłat.',

        'support_benefits_title' => 'Na co przeznaczamy darowizny',
        'support_benefits_subtitle' => 'Część naszych działań jest bezpłatna. Przy części prosimy uczestników o dołożenie się do kosztów. Darowizny pozwalają te koszty obniżać i docierać tam, gdzie brakuje środków.',
        'support_benefit1_icon' => 'fa-solid fa-universal-access',
        'support_benefit1_title' => 'Szkolenia dla osób z dysfunkcją wzroku',
        'support_benefit1_text' => 'Uczymy obsługi komputera i sprzętu wspomagającego, aby więcej osób mogło samodzielnie korzystać z technologii.',
        'support_benefit2_icon' => 'fa-solid fa-children',
        'support_benefit2_title' => 'Empatia i wiedza o niepełnosprawności',
        'support_benefit2_text' => 'Tworzymy materiały i prowadzimy zajęcia, dzięki którym dzieci i młodzież poznają niepełnosprawność bez lęku i uprzedzeń.',
        'support_benefit3_icon' => 'fa-solid fa-laptop-code',
        'support_benefit3_title' => 'Technologie dla organizacji',
        'support_benefit3_text' => 'Pomagamy organizacjom pozarządowym w sprawach technologicznych, żeby mogły skupić się na swojej misji.',

        'support_methods_title' => 'Jak możesz pomóc',
        'support_method1_title' => 'Darowizna na cele statutowe',
        'support_method1_account_label' => 'Numer konta',
        'support_method1_tax_label' => 'Konto na 1,5% podatku',
        'support_method1_transfer_label' => 'Tytuł przelewu',
        'support_transfer_title' => 'Darowizna na cele statutowe',
        'support_method2_title' => 'Szybki przelew',
        'support_method2_text' => 'Wpłać darowiznę od razu, bez przepisywania numeru konta.',
        'support_method2_cta_label' => 'Przejdź do szybkiego przelewu',
        'support_method3_title' => 'BuyCoffee',
        'support_method3_text' => 'Postaw nam kawę i wesprzyj naszą pracę drobną kwotą.',
        'support_method3_cta_label' => 'Postaw kawę',
        'support_method4_title' => 'wpłacam.ngo.pl',
        'support_method4_text' => 'Bezpieczna wpłata online przez zaufany portal dla organizacji pozarządowych.',
        'support_method4_cta_label' => 'Wpłać przez wpłacam.ngo.pl',

        'support_outro_title' => 'Dzięki Tobie uczymy się razem, bez barier.',
        'support_outro_subtitle' => 'Dziękujemy, że jesteś z nami.',
    ];

    /**
     * The editable value of a /wsparcie text field, falling back to the built-in
     * default when the admin has left it blank.
     */
    /** Pola strony „Wesprzyj nas” objęte historią wersji. */
    public function revisionFields(): array
    {
        return array_values(array_filter($this->getFillable(), fn (string $f) => str_starts_with($f, 'support_')));
    }

    /** Etykiety pól wersjonowanych (widok porównania wersji). */
    public function revisionFieldLabels(): array
    {
        return [
            'support_intro' => 'Wstęp do sposobów wsparcia',
            'support_hero_badge' => 'Nagłówek: plakietka',
            'support_hero_title' => 'Nagłówek: tytuł',
            'support_hero_subtitle' => 'Nagłówek: podtytuł',
            'support_hero_cta_label' => 'Nagłówek: etykieta przycisku',
            'support_steps_title' => 'Trzy kroki: tytuł',
            'support_steps_subtitle' => 'Trzy kroki: podtytuł',
            'support_step1_title' => 'Trzy kroki: krok 1, tytuł',
            'support_step1_text' => 'Trzy kroki: krok 1, opis',
            'support_step2_title' => 'Trzy kroki: krok 2, tytuł',
            'support_step2_text' => 'Trzy kroki: krok 2, opis',
            'support_step3_title' => 'Trzy kroki: krok 3, tytuł',
            'support_step3_text' => 'Trzy kroki: krok 3, opis',
            'support_steps_hidden' => 'Trzy kroki: ukryta sekcja',
            'support_benefits_title' => 'Korzyści: tytuł',
            'support_benefits_subtitle' => 'Korzyści: podtytuł',
            'support_methods_title' => 'Sposoby pomocy: tytuł',
            'support_outro_title' => 'Ramka końcowa: tytuł',
            'support_outro_subtitle' => 'Ramka końcowa: podtytuł',
            'support_testimonial_quote' => 'Cytat: treść',
            'support_testimonial_author' => 'Cytat: autor',
            'support_testimonial_role' => 'Cytat: rola',
            'support_fundraiser_title' => 'Zbiórka: tytuł',
            'support_fundraiser_text' => 'Zbiórka: opis',
            'support_fundraiser_goal' => 'Zbiórka: cel (zł)',
            'support_fundraiser_raised' => 'Zbiórka: zebrano (zł)',
            'support_faq' => 'Pytania i odpowiedzi',
        ] + collect($this->revisionFields())->mapWithKeys(fn ($f) => [$f => $f])->all();
    }

    /** Tytuł rekordu w historii zmian. */
    public function getTitleAttribute(): string
    {
        return 'Strona „Wesprzyj nas” — '.($this->site_name ?: 'serwis');
    }

    /**
     * Pytania i odpowiedzi strony wsparcia: linie „Pytanie | Odpowiedź” z panelu
     * albo, gdy pole jest puste, krótki zestaw domyślny.
     *
     * @return array<int, array{q: string, a: string}>
     */
    public function supportFaq(): array
    {
        $faq = [];
        foreach (preg_split('/\R/', (string) $this->support_faq, -1, PREG_SPLIT_NO_EMPTY) as $line) {
            if (! str_contains($line, '|')) {
                continue;
            }
            [$q, $a] = array_map('trim', explode('|', $line, 2));
            if ($q !== '' && $a !== '') {
                $faq[] = ['q' => $q, 'a' => $a];
            }
        }

        return $faq ?: [
            ['q' => 'Na co zostanie przeznaczona moja darowizna?', 'a' => 'Na cele statutowe Fundacji: szkolenia dla osób z dysfunkcją wzroku, zajęcia i materiały o niepełnosprawności dla dzieci i młodzieży oraz wsparcie technologiczne dla organizacji pozarządowych. Rozliczenia publikujemy w zakładce Sprawozdania.'],
            ['q' => 'Dlaczego część zajęć jest płatna?', 'a' => 'Niektóre działania prowadzimy bezpłatnie. Przy tych, na które nie mamy środków albo mamy ich za mało, prosimy uczestników o dołożenie się do kosztów. Darowizny pozwalają nam obniżać te kwoty.'],
            ['q' => 'Czy płatność online jest bezpieczna?', 'a' => 'Płatności obsługuje Przelewy24. Możesz zapłacić BLIK-iem, szybkim przelewem lub kartą. Nie przechowujemy danych Twojej karty ani konta bankowego.'],
            ['q' => 'Czy mogę wspierać regularnie?', 'a' => 'Tak. Najprościej ustawić w banku zlecenie stałe na nasz numer konta (dane znajdziesz w sekcji „Przelew tradycyjny”). Stała pomoc pozwala nam planować działania z wyprzedzeniem.'],
            ['q' => 'Czy mogę wpłacić anonimowo?', 'a' => 'Tak. Przy darowiźnie online wybierasz, czy Twoje imię ma pojawić się na liście ostatnich wpłat.'],
            ['q' => 'Do kogo mogę się zwrócić z pytaniami?', 'a' => 'Napisz do nas. Dane kontaktowe znajdziesz na stronie Kontakt.'],
        ];
    }

    public function supportText(string $key): string
    {
        $value = $this->{$key} ?? null;

        return trim((string) $value) !== '' ? $value : (self::SUPPORT_DEFAULTS[$key] ?? '');
    }

    /**
     * Whether any registry number is set, so the footer widget can hide
     * itself cleanly instead of rendering an empty box.
     */
    public function hasRegistryData(): bool
    {
        return (bool) ($this->krs_number || $this->nip_number || $this->regon_number);
    }

    /** Kolor wyróżnienia pozycji menu (górne i boczne): ustawiony w panelu albo kolor główny; dobrany do kontrastu WCAG ≥ 4,5:1 na bieli. */
    public function menuHighlightColor(): string
    {
        $raw = Color::isValid($this->menu_highlight_color ?? null) ? $this->menu_highlight_color : $this->brand_color;

        return $this->contrastSafeColor($raw ?: '#1e6dff');
    }

    /** Modele Claude do wyboru w ustawieniach asystenta AI (identyfikator => nazwa). */
    public const AI_MODELS = [
        'claude-sonnet-5-5' => 'Claude Sonnet 5.5 (zalecany — szybki i dokładny)',
        'claude-opus-5-5' => 'Claude Opus 5.5 (najdokładniejszy, wolniejszy i droższy)',
        'claude-haiku-5-5' => 'Claude Haiku 5.5 (najszybszy i najtańszy)',
    ];

    /** Klucz API asystenta: z ustawień, a gdy pusty — z .env (ANTHROPIC_API_KEY). */
    public function aiApiKey(): ?string
    {
        $key = trim((string) ($this->ai_api_key ?? ''));

        return $key !== '' ? $key : (config('services.anthropic.key') ?: null);
    }

    /** Czy asystent AI jest włączony i ma klucz (przed migracją kolumn — wyłączony). */
    public function aiAssistantEnabled(): bool
    {
        return (bool) ($this->ai_enabled ?? false) && $this->aiApiKey() !== null;
    }

    public function aiModel(): string
    {
        return array_key_exists((string) $this->ai_model, self::AI_MODELS) ? $this->ai_model : 'claude-sonnet-5-5';
    }

    /** Konta wspólne, z których publikacja pyta o osobę publikującą (gdy w ustawieniach pusto). */
    public const METKA_SHARED_DEFAULT = ['ziemowit.gil@feer.org.pl', 'strona@feer.org.pl', 'webmaster@ziemowitgil.pl'];

    /** Adresy kont wspólnych (małe litery) — z ustawień albo domyślne. */
    public function metkaSharedEmails(): array
    {
        $raw = trim((string) ($this->metka_shared_accounts ?? ''));
        $list = $raw === '' ? self::METKA_SHARED_DEFAULT : preg_split('/[\s,;]+/', $raw, -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_unique(array_map(fn ($e) => mb_strtolower(trim($e)), $list)));
    }

    /** Czy użytkownik publikuje z konta wspólnego — wtedy wskazuje, kto faktycznie publikuje. */
    public function isMetkaSharedAccount(?User $user): bool
    {
        return $user !== null && in_array(mb_strtolower((string) $user->email), $this->metkaSharedEmails(), true);
    }

    protected $casts = [
        'metka_types' => 'array',
        'metka_show_entity' => 'boolean',
        'hero_single' => 'boolean',
        'allow_indexing' => 'boolean',
        'quick_actions_panel_negative' => 'boolean',
        'bip_show_reports' => 'boolean',
        'home_search_enabled' => 'boolean',
        'join_us_texts' => 'array',
        'disabled_modules' => 'array',
        'blocked_options' => 'array',
        'federation_hero_tiles' => 'array',
        'federation_join_benefits' => 'array',
        'federation_colorful_nav' => 'boolean',
        'federation_colorful_nav_items' => 'array',
        'federation_show_org_spotlight' => 'boolean',
        'federation_show_members_banner' => 'boolean',
        'wrzos_values' => 'array',
        'ngo_3_stats' => 'array',
        'vm_intro_buttons' => 'array',
        'vm_knowledge_page_id' => 'integer',
        'homepage_section_order' => 'array',
        'homepage_sections_hidden' => 'array',
        'contact_bank_accounts' => 'array',
        'contact_branches' => 'array',
        'contact_schedule' => 'array',
        'contact_schedule_enabled' => 'boolean',
        'contact_options' => 'array',
        'footer_options' => 'array',
        'header_options' => 'array',
        'fundraising_texts' => 'array',
        'show_topbar_bip' => 'boolean',
        'force_panel_nav' => 'boolean',
        'show_topbar_social' => 'boolean',
        'contact_show_form' => 'boolean',
        'contact_show_bank_accounts' => 'boolean',
        'contact_show_coordinators' => 'boolean',
        'contact_shipping_visible' => 'boolean',
        'cookie_banner_enabled' => 'boolean',
        'portals_enabled' => 'boolean',
        'matomo_cookieless' => 'boolean',
        'show_cms_credit' => 'boolean',
        'support_show_partners' => 'boolean',
        'support_steps_hidden' => 'boolean',
        'support_fundraiser_goal' => 'integer',
        'support_fundraiser_raised' => 'integer',
        'wide_mission_nav_hover_white' => 'boolean',
        'wide_mission_nav_active_white' => 'boolean',
        'wide_mission_nav_icons_white' => 'boolean',
        'logo_only' => 'boolean',
        'maintenance_mode' => 'boolean',
        'under_construction' => 'boolean',
        'mourning_mode' => 'boolean',
        'mourning_from' => 'date',
        'mourning_until' => 'date',
        'notice_enabled' => 'boolean',
        'notice_on_home' => 'boolean',
        'notice_on_contact' => 'boolean',
        'phonebook_hide_numbers' => 'boolean',
        'microsoft_login_enabled' => 'boolean',
        'microsoft_only_login' => 'boolean',
        'microsoft_client_secret' => 'encrypted',
        'cleantalk_enabled' => 'boolean',
        'cleantalk_access_key' => 'encrypted',
        'szo_enabled' => 'boolean',
        'sso_enabled' => 'boolean',
        'sso_only_login' => 'boolean',
        'passkey_login_enabled' => 'boolean',
        'sso_client_secret' => 'encrypted',
        'szo_token' => 'encrypted',
        'ai_api_key' => 'encrypted',
        'ai_enabled' => 'boolean',
        'newsletter_ses_key' => 'encrypted', 'newsletter_ses_secret' => 'encrypted', 'newsletter_mailgun_secret' => 'encrypted', 'newsletter_postmark_token' => 'encrypted',
        'newsletter_smtp_password' => 'encrypted', 'newsletter_webhook_secret' => 'encrypted', 'newsletter_sms_token' => 'encrypted', 'newsletter_turnstile_secret' => 'encrypted',
        'newsletter_crm_webhook_secret' => 'encrypted', 'newsletter_mautic_password' => 'encrypted', 'newsletter_mautic_sync' => 'boolean', 'newsletter_mautic_campaigns' => 'boolean', 'newsletter_mailerlite_token' => 'encrypted', 'newsletter_getresponse_token' => 'encrypted',
        'newsletter_track_opens' => 'boolean', 'newsletter_track_clicks' => 'boolean', 'newsletter_webpush_enabled' => 'boolean', 'newsletter_szo_sync' => 'boolean',
        'newsletter_crm_sync' => 'boolean', 'newsletter_require_approval' => 'boolean',
        'newsletter_rate_per_minute' => 'integer', 'newsletter_rate_per_day' => 'integer', 'newsletter_doi_ttl_days' => 'integer', 'newsletter_retention_days' => 'integer', 'newsletter_smtp_port' => 'integer',
        'szo_timeout' => 'integer',
        'google_login_enabled' => 'boolean',
        'google_client_secret' => 'encrypted',
        'member_login_enabled' => 'boolean',
        'yubico_secret_key' => 'encrypted',
        'two_factor_required_admins' => 'boolean',
        'przelewy24_sandbox' => 'boolean',
        'przelewy24_crc' => 'encrypted',
        'przelewy24_api_key' => 'encrypted',
        'unsplash_access_key' => 'encrypted',
        'mail_password' => 'encrypted',
        'mail_port' => 'integer',
        'msgraph_client_secret' => 'encrypted',
        'msgraph_save_to_sent' => 'boolean',
        'forms_mail_via_msgraph' => 'boolean',
        'show_coordinators' => 'boolean',
        'brand_skip_contrast' => 'boolean',
        'nav_dark_text' => 'boolean',
        'ngo_skip_contrast' => 'boolean',
        'sub_brands' => 'array',
        'contact_box_visible_from' => 'datetime',
        'contact_box_visible_until' => 'datetime',
        'homepage_banner_visible_from' => 'datetime',
        'homepage_banner_visible_until' => 'datetime',
        'accessibility_page_published_at' => 'date',
        'accessibility_page_updated_at' => 'date',
        'accessibility_declaration_date' => 'date',
        'cache_config' => 'array',
        'municipality_show_google_translate' => 'boolean',
        'infobar_show_date' => 'boolean',
        'infobar_show_nameday' => 'boolean',
        'office_show_account' => 'boolean',
        'office_show_search' => 'boolean',
        'contact_hero_photo' => 'boolean',
        'municipality_weather_lat' => 'decimal:6',
        'municipality_weather_lon' => 'decimal:6',
    ];

    /** Status zgodności z ustawą o dostępności cyfrowej (deklaracja dostępności). */
    public const ACCESSIBILITY_STATUSES = [
        'compliant' => 'Zgodna',
        'partially' => 'Częściowo zgodna',
        'none' => 'Niezgodna',
    ];

    /** Sposób sporządzenia deklaracji: samoocena podmiotu lub audyt zewnętrzny. */
    public const ACCESSIBILITY_REVIEW_METHODS = [
        'self' => 'samooceny podmiotu publicznego',
        'external' => 'oceny podmiotu zewnętrznego',
    ];

    /** Nazwa podmiotu w deklaracji dostępności — własna lub nazwa strony. */
    public function accessibilityEntityName(): string
    {
        return trim((string) $this->accessibility_entity_name) ?: $this->site_name;
    }

    /** Adres e-mail do zgłaszania barier — dedykowany lub ogólny kontaktowy. */
    public function accessibilityContactEmail(): ?string
    {
        return filled($this->accessibility_contact_email)
            ? $this->accessibility_contact_email
            : ($this->contact_email ?: null);
    }

    /** Telefon do zgłaszania barier — dedykowany lub ogólny kontaktowy. */
    public function accessibilityContactPhone(): ?string
    {
        return filled($this->accessibility_contact_phone)
            ? $this->accessibility_contact_phone
            : ($this->contact_phone ?: null);
    }

    /** Czytelna etykieta statusu zgodności. */
    public function accessibilityStatusLabel(): string
    {
        return self::ACCESSIBILITY_STATUSES[$this->accessibility_status] ?? self::ACCESSIBILITY_STATUSES['partially'];
    }

    /**
     * Polish plural weekday names for recurring schedule entries, keyed by the
     * ISO weekday number (1 = Monday … 7 = Sunday) stored in the schedule.
     */
    public const WEEKDAYS = [
        1 => 'poniedziałki',
        2 => 'wtorki',
        3 => 'środy',
        4 => 'czwartki',
        5 => 'piątki',
        6 => 'soboty',
        7 => 'niedziele',
    ];

    /**
     * The stationary schedule, normalised for display: each entry gets its next
     * occurrence (a Carbon date), a human "when" label and a place/note. One-off
     * dates already in the past are dropped, the list is sorted by soonest, and
     * the first (nearest) entry is flagged `is_next` so the view can highlight it.
     *
     * Entry shape in `contact_schedule`:
     *   ['type' => 'date',   'date' => 'Y-m-d', 'time' => '10:00–14:00', 'where' => '…', 'note' => '…']
     *   ['type' => 'weekly', 'weekday' => 1..7,  'time' => '…',          'where' => '…', 'note' => '…']
     *
     * @return array<int, array<string, mixed>>
     */
    public function contactScheduleUpcoming(): array
    {
        $today = now()->startOfDay();
        $result = [];

        foreach ($this->contact_schedule ?? [] as $entry) {
            $type = $entry['type'] ?? 'date';
            $time = trim((string) ($entry['time'] ?? ''));
            $where = trim((string) ($entry['where'] ?? ''));
            $note = trim((string) ($entry['note'] ?? ''));
            $timeSuffix = $time !== '' ? ', '.$time : '';

            if ($type === 'weekly') {
                $weekday = (int) ($entry['weekday'] ?? 0);
                if (! isset(self::WEEKDAYS[$weekday])) {
                    continue;
                }
                // Soonest upcoming occurrence of this weekday, today included.
                $next = $today->copy()->addDays((($weekday - $today->isoWeekday()) + 7) % 7);
                $label = 'W '.self::WEEKDAYS[$weekday].$timeSuffix;
                $recurring = true;
            } else {
                $date = trim((string) ($entry['date'] ?? ''));
                if ($date === '') {
                    continue;
                }
                try {
                    $next = Carbon::parse($date)->startOfDay();
                } catch (\Throwable) {
                    continue;
                }
                if ($next->lt($today)) {
                    continue; // przeszły jednorazowy termin — nie pokazujemy
                }
                $label = $next->locale('pl')->isoFormat('D MMMM YYYY').$timeSuffix;
                $recurring = false;
            }

            $result[] = [
                'next' => $next,
                'when_label' => $label,
                'where' => $where,
                'note' => $note,
                'recurring' => $recurring,
                'is_next' => false,
            ];
        }

        usort($result, fn ($a, $b) => $a['next'] <=> $b['next']);

        if ($result !== []) {
            $result[0]['is_next'] = true;
        }

        return $result;
    }

    /**
     * Recipient for "Daj znać, że przyjdziesz" notices and the CC copy of
     * schedule-change notifications: the dedicated address if set, else the
     * general contact inbox.
     */
    public function meetingNotifyEmail(): ?string
    {
        return filled($this->contact_meeting_notify_email)
            ? $this->contact_meeting_notify_email
            : ($this->contact_email ?: null);
    }

    /** Układ nagłówka „Szeroka belka" sprowadzony do obsługiwanej wartości. */
    public function wideMissionLayoutValue(): string
    {
        return array_key_exists((string) $this->wide_mission_layout, self::WIDE_MISSION_LAYOUTS)
            ? $this->wide_mission_layout
            : 'right';
    }

    /** Wariant strony kontaktowej sprowadzony do obsługiwanej wartości. */
    public function contactLayoutValue(): string
    {
        $layout = array_key_exists((string) $this->contact_layout, self::CONTACT_LAYOUTS)
            ? $this->contact_layout
            : 'tabs';

        // Szablon FEER ma własny układ kontaktu; „Instytucjonalny” (zakładki) zastępuje go tylko w tym szablonie.
        return ($this->site_template ?? 'default') === 'feer' && $layout === 'tabs' ? 'feer' : $layout;
    }

    /**
     * Układ nagłówka sprowadzony do jednej z obsługiwanych opcji. Starsze bazy
     * mają tu wartości spoza listy (np. „default”) — bez normalizacji żaden
     * radio w ustawieniach nie byłby zaznaczony, przeglądarka nie wysłałaby
     * pola, a wymagana walidacja odrzucałaby cały zapis ustawień.
     */
    public function headerLayoutValue(): string
    {
        // Szablon FEER ma własny, niezmienny nagłówek (dwa rzędy: logo + przycisk, pod spodem menu) — budowany w gałęzi „classic”.
        if ($this->hasFixedHeader()) {
            return 'classic';
        }

        return array_key_exists((string) $this->header_layout, self::HEADER_LAYOUTS)
            ? $this->header_layout
            : 'classic';
    }

    /** Szablon z dedykowanym nagłówkiem, którego układu nie można zmienić w ustawieniach (FEER). */
    public function hasFixedHeader(): bool
    {
        return ($this->site_template ?? 'default') === 'feer';
    }

    /**
     * Grupy opcji, których wybrane warianty wdrażający może zablokować w kreatorze
     * instalacyjnym (patrz `blocked_options`) — klucz grupy => [wartość => etykieta].
     *
     * @return array<string, array<string, string>>
     */
    public static function blockableOptionGroups(): array
    {
        return [
            'page_types' => Page::types(),
            'page_templates' => Page::TEMPLATES,
            'news_layouts' => array_map(fn (array $layout) => $layout['label'], News::ARTICLE_LAYOUTS),
            'header_layouts' => self::HEADER_LAYOUTS,
            'contact_layouts' => self::CONTACT_LAYOUTS,
            'site_templates' => self::SITE_TEMPLATES,
            'news_post_types' => array_map(fn (array $type) => $type['label'], News::POST_TYPES),
            'event_types' => Event::TYPES,
            'nav_item_types' => NavItem::TYPES,
            'content_block_types' => ContentBlock::TYPES,
            'side_nav_styles' => Page::SIDE_NAV_STYLES,
            'bank_accounts_layouts' => self::BANK_ACCOUNTS_LAYOUTS,
        ];
    }

    /** Nagłówki grup z blockableOptionGroups() w Ustawienia → Moduły („Typy treści i układy"). */
    public const BLOCKABLE_GROUP_LABELS = [
        'page_types' => 'Typy stron',
        'page_templates' => 'Szablony stron',
        'news_layouts' => 'Układy artykułu (aktualności)',
        'header_layouts' => 'Układy nagłówka',
        'contact_layouts' => 'Układy strony kontaktu',
        'site_templates' => 'Szablony serwisu',
        'news_post_types' => 'Typy wpisów (aktualności)',
        'event_types' => 'Rodzaje wydarzeń',
        'nav_item_types' => 'Typy pozycji menu',
        'content_block_types' => 'Bloki treści w edytorze',
        'side_nav_styles' => 'Style nawigacji po podstronach',
        'bank_accounts_layouts' => 'Układy listy rachunków bankowych',
    ];

    /**
     * Opcje, których nie da się zablokować — bezpieczny wariant awaryjny
     * (np. nowa strona bez wybranego typu/szablonu).
     */
    public const UNBLOCKABLE_OPTIONS = [
        'page_types' => ['standard'],
        'page_templates' => ['default'],
        'news_layouts' => ['default'],
        'news_post_types' => ['standard'],
        'nav_item_types' => ['link'],
        'side_nav_styles' => ['sidebar'],
        'bank_accounts_layouts' => ['cards'],
    ];

    /**
     * Czy dana wartość w danej grupie opcji jest zablokowana dla tej instalacji
     * (ustalone przez wdrażającego w kreatorze instalacyjnym — patrz `blocked_options`).
     */
    public function isOptionBlocked(string $group, string $value): bool
    {
        return in_array($value, $this->blocked_options[$group] ?? [], true);
    }

    /**
     * Opcje grupy do pokazania na liście wyboru: bez zablokowanych, ale z bieżącą
     * wartością edytowanej treści (żeby zapis nie zmieniał jej po cichu).
     *
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function availableOptions(string $group, array $options, ?string $keep = null): array
    {
        return array_filter($options, fn ($v, $k) => (string) $k === (string) $keep || ! $this->isOptionBlocked($group, (string) $k), ARRAY_FILTER_USE_BOTH);
    }

    /** Wartości zablokowane w grupie z pominięciem bieżącej — do reguły Rule::notIn przy zapisie. */
    public function blockedOptionsExcept(string $group, ?string $keep = null): array
    {
        return array_values(array_diff($this->blocked_options[$group] ?? [], [(string) $keep]));
    }

    /**
     * Kafelki bloku hero na stronie głównej szablonu "federation" — edytowalne
     * w panelu (Ustawienia → Strona główna, tylko dla tego szablonu). Zwraca
     * sensowny domyślny układ, gdy admin nic jeszcze nie zapisał.
     *
     * @return array<int, array{title: string, value: ?string, icon: ?string, wide: bool, color: int}>
     */
    public function federationHeroTiles(): array
    {
        if (filled($this->federation_hero_tiles)) {
            return $this->federation_hero_tiles;
        }

        return [
            ['title' => 'rok powstania federacji', 'value' => '1998', 'icon' => null, 'wide' => true, 'color' => 1],
            ['title' => 'Organizacje członkowskie', 'value' => null, 'icon' => 'fa-solid fa-people-group', 'wide' => false, 'color' => 2],
            ['title' => 'Partnerska współpraca', 'value' => null, 'icon' => 'fa-solid fa-handshake-angle', 'wide' => false, 'color' => 4],
            ['title' => 'Razem dla Krakowa i jego mieszkańców', 'value' => null, 'icon' => 'fa-solid fa-city', 'wide' => true, 'color' => 3],
        ];
    }

    /**
     * Nagłówek bloku hero na stronie głównej szablonu "federation" — edytowalny
     * w panelu (Ustawienia → Strona główna) albo bezpośrednio na stronie (edycja "na żywo").
     */
    public function federationHeroHeading(): string
    {
        return filled($this->federation_hero_heading)
            ? $this->federation_hero_heading
            : 'Razem dla lepszego jutra';
    }

    /**
     * Tekst wstępu bloku hero na stronie głównej szablonu "federation" — HTML
     * (akapity), edytowany "na żywo" tak samo jak treść podstrony.
     */
    public function federationHeroIntro(): string
    {
        if (filled($this->federation_hero_intro)) {
            return $this->federation_hero_intro;
        }

        return '<p>' . e($this->site_name) . ' jest jedną z pierwszych w Małopolsce federacji organizacji pozarządowych.'
            . ' Od 1998 roku działamy nieprzerwanie, aby szybciej i skuteczniej rozwiązywać problemy w działalności'
            . ' organizacji pozarządowych oraz lokalnej społeczności. Pracujemy na rzecz rozwoju społeczeństwa'
            . ' obywatelskiego, reprezentujemy interesy organizacji i grup nieformalnych, budujemy ich rzetelny'
            . ' wizerunek oraz promujemy partnerską współpracę z administracją publiczną.</p>'
            . '<p>Najważniejszy jest dla nas człowiek, dlatego nieustannie niesiemy pomoc osobom w trudnej sytuacji'
            . ' życiowej, rodzinom, jak również organizacjom, które niosą wsparcie potrzebującym.</p>';
    }

    /**
     * Karty „Dlaczego warto?" na stronie „Dołącz do nas" szablonu "federation" —
     * edytowalne w panelu (Ustawienia → Strona główna, tylko dla tego szablonu).
     *
     * @return array<int, array{icon: string, title: string, text: string}>
     */
    public function federationJoinBenefits(): array
    {
        if (filled($this->federation_join_benefits)) {
            return $this->federation_join_benefits;
        }

        return [
            ['icon' => 'fa-people-group', 'title' => 'Wspólny głos', 'text' => 'Reprezentujemy interesy organizacji członkowskich wobec administracji publicznej.'],
            ['icon' => 'fa-graduation-cap', 'title' => 'Szkolenia i wiedza', 'text' => 'Dostęp do szkoleń, warsztatów i wymiany doświadczeń między organizacjami.'],
            ['icon' => 'fa-hands-holding-circle', 'title' => 'Wsparcie w trudnych sprawach', 'text' => 'Pomoc formalna i merytoryczna w bieżącej działalności organizacji.'],
            ['icon' => 'fa-network-wired', 'title' => 'Sieć kontaktów', 'text' => 'Współpraca z innymi organizacjami, instytucjami i partnerami federacji.'],
        ];
    }

    /**
     * Czy dana pozycja menu głównego szablonu "federation" (wg indeksu 0..3)
     * ma być kolorowa. Zawsze false, gdy kolorowe menu jest globalnie wyłączone.
     */
    public function isNavItemColorful(int $index): bool
    {
        if (! $this->federation_colorful_nav) {
            return false;
        }

        if (! filled($this->federation_colorful_nav_items)) {
            return true;
        }

        return in_array($index, $this->federation_colorful_nav_items, true);
    }

    /**
     * Nagłówek bloku "Kim jesteśmy?" na stronie głównej szablonu "wrzos" —
     * edytowalny w panelu (Ustawienia → Strona główna, tylko dla tego szablonu).
     */
    public function wrzosIntroHeading(): string
    {
        return filled($this->wrzos_intro_heading) ? $this->wrzos_intro_heading : 'Kim jesteśmy?';
    }

    /**
     * Tekst wprowadzenia na stronie głównej szablonu "wrzos" — HTML (akapity).
     */
    public function wrzosIntroText(): string
    {
        if (filled($this->wrzos_intro_text)) {
            return $this->wrzos_intro_text;
        }

        return '<p>' . e($this->site_name) . ' jest związkiem stowarzyszeń i innych osób prawnych działających'
            . ' na rzecz profesjonalizacji działań pomocowych, przy zachowaniu zasad tolerancji, równouprawnienia'
            . ' i otwartości.</p>'
            . '<p>Głównym celem jest stworzenie forum wymiany informacji i doświadczeń między organizacjami'
            . ' pozarządowymi działającymi w obszarze polityki społecznej, a sektorem administracji publicznej'
            . ' i sektorem prywatnym.</p>';
    }

    /**
     * Karty wartości na stronie głównej szablonu "wrzos" — edytowalne w panelu
     * (Ustawienia → Strona główna, tylko dla tego szablonu).
     *
     * @return array<int, array{icon: string, title: string, text: string}>
     */
    public function wrzosValues(): array
    {
        if (filled($this->wrzos_values)) {
            return $this->wrzos_values;
        }

        return [
            ['icon' => 'fa-solid fa-people-group', 'title' => 'Niezależność', 'text' => 'Wolność w decydowaniu o misji, celach oraz metodach pracy, dywersyfikacja źródeł finansowania, apolityczność.'],
            ['icon' => 'fa-solid fa-hands-holding-circle', 'title' => 'Tolerancja', 'text' => 'Oparta na szanowaniu tak w ramach organizacji, jak i poza nią każdej osoby, instytucji, organizacji i partnera.'],
            ['icon' => 'fa-solid fa-file-signature', 'title' => 'Transparentność', 'text' => 'Udostępnianie swojego programu, statutu i zasad pracy oraz podawanie do publicznej wiadomości sprawozdań.'],
            ['icon' => 'fa-solid fa-list-check', 'title' => 'Rzetelność', 'text' => 'Podejmowanie działań na miarę możliwości finansowych i kompetencji, wywiązywanie się z podjętych zobowiązań.'],
            ['icon' => 'fa-solid fa-diagram-project', 'title' => 'Otwartość współpracy', 'text' => 'Poszukiwanie partnerów społecznych, równouprawnienie i umiejętność dochodzenia do kompromisu.'],
            ['icon' => 'fa-solid fa-circle-info', 'title' => 'Nasza misja', 'text' => 'Przy zachowaniu zasad tolerancji, równouprawnienia i otwartości działamy na rzecz profesjonalizacji działań pomocowych w Polsce.'],
        ];
    }

    /**
     * Pasek liczników na stronie głównej szablonu "ngo_3" — edytowalny w panelu
     * (Ustawienia → Strona główna, tylko dla tego szablonu). Zwraca sensowny
     * domyślny układ, gdy admin nic jeszcze nie zapisał.
     *
     * @return array<int, array{value: string, label: string, icon: ?string}>
     */
    public function ngo3Stats(): array
    {
        if (filled($this->ngo_3_stats)) {
            return $this->ngo_3_stats;
        }

        return [
            ['value' => '10+', 'label' => 'Lat działania', 'icon' => 'fa-solid fa-calendar-days'],
            ['value' => '50+', 'label' => 'Zrealizowanych działań', 'icon' => 'fa-solid fa-diagram-project'],
            ['value' => '100+', 'label' => 'Wolontariuszy', 'icon' => 'fa-solid fa-people-group'],
            ['value' => '1000+', 'label' => 'Osób, którym pomogliśmy', 'icon' => 'fa-solid fa-hand-holding-heart'],
        ];
    }

    /** Zdjęcie tła sekcji hero szablonu "wrzos" albo null, gdy nie wgrano. */
    public function wrzosHeroImageUrl(): ?string
    {
        return $this->getFirstMediaUrl('wrzos_hero_image') ?: null;
    }

    /**
     * Nagłówek bloku powitalnego szablonu "vm" (pigułka w kolorze marki) —
     * domyślnie nazwa organizacji.
     */
    public function vmIntroHeading(): string
    {
        return filled($this->vm_intro_heading) ? $this->vm_intro_heading : (string) $this->site_name;
    }

    /** Tekst bloku powitalnego szablonu "vm" — HTML (akapity), edytowalny w panelu i inline. */
    public function vmIntroText(): string
    {
        if (filled($this->vm_intro_text)) {
            return $this->vm_intro_text;
        }

        return '<p>W ' . e($this->site_name) . ' wspieramy samodzielność i aktywność osób z niepełnosprawnościami'
            . ' oraz budujemy dla nich przyjazne otoczenie.</p>'
            . '<p><strong>Zapraszamy — skontaktuj się z nami. Czekamy na Twoje pytania!</strong></p>';
    }

    /**
     * Przyciski pod blokiem powitalnym szablonu "vm". Gdy nie ustawiono ich
     * w panelu, pokazujemy te, które mają dokąd prowadzić (włączone moduły).
     *
     * @return array<int, array{label: string, url: string}>
     */
    public function vmIntroButtons(): array
    {
        if (filled($this->vm_intro_buttons)) {
            return $this->vm_intro_buttons;
        }

        return array_values(array_filter([
            $this->isModuleEnabled('support') ? ['label' => 'Wesprzyj nas', 'url' => route('support.show', absolute: false)] : null,
            $this->isModuleEnabled('volunteering') ? ['label' => 'Wolontariat', 'url' => route('volunteer.index', absolute: false)] : null,
            ['label' => 'Kontakt', 'url' => route('contact.show', absolute: false)],
        ]));
    }

    /** Tekst zachęty nad formularzem newslettera w szablonie "vm". */
    public function vmNewsletterText(): string
    {
        return filled($this->vm_newsletter_text)
            ? $this->vm_newsletter_text
            : 'Zapisz się do newslettera, a będziesz na bieżąco z najświeższymi informacjami z życia ' . $this->site_name . '.';
    }

    /** Logo partnera / programu (np. znak finansowania) obok logo w nagłówku szablonu "vm". */
    /**
     * Logotypy partnerów / źródeł finansowania w nagłówku „Instytucjonalnym"
     * (kolekcja wielu plików, kolejność wgrania; tekst alternatywny trzymany w polu `name` mediów).
     *
     * @return array<int, array{id: int, url: string, alt: string}>
     */
    public function headerPartnerLogos(): array
    {
        return $this->getMedia('header_partners')
            ->map(fn ($m) => ['id' => $m->id, 'url' => $m->getUrl(), 'alt' => (string) $m->name])
            ->all();
    }

    public function vmHeaderBadgeUrl(): ?string
    {
        return $this->getFirstMediaUrl('vm_header_badge') ?: null;
    }

    /** Zdjęcie sekcji „Wiedza" szablonu "vm" albo null, gdy nie wgrano. */
    public function vmKnowledgeImageUrl(): ?string
    {
        return $this->getFirstMediaUrl('vm_knowledge_image') ?: null;
    }

    /**
     * Proponowane kwoty na stronie „Darowizna jednorazowa" (w złotych),
     * z pola „30, 60, 100, 250" w panelu. Najwyżej 6, bez duplikatów.
     *
     * @return array<int, int>
     */
    public function donationAmounts(): array
    {
        $amounts = collect(preg_split('/[\s,;]+/', (string) $this->donation_amounts, -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn ($v) => (int) $v)
            ->filter(fn ($v) => $v >= 5 && $v <= 50000)
            ->unique()
            ->take(6)
            ->values()
            ->all();

        return $amounts ?: [30, 60, 100, 250];
    }

    /**
     * Opisy efektu poszczególnych kwot („60 | Materiały dla jednej grupy”),
     * jedna pozycja na linię w polu z panelu. Zwraca [kwota => opis];
     * linie bez poprawnej kwoty są pomijane.
     *
     * @return array<int, string>
     */
    public function donationImpacts(): array
    {
        $impacts = [];
        foreach (preg_split('/\R/', (string) $this->donation_impacts, -1, PREG_SPLIT_NO_EMPTY) as $line) {
            if (! preg_match('/^\s*(\d{1,5})\s*(?:zł)?\s*[|:\-–—]\s*(.+?)\s*$/u', $line, $m)) {
                continue;
            }
            $impacts[(int) $m[1]] = $m[2];
        }

        return $impacts;
    }

    /** Edytor treści sprowadzony do jednej z obsługiwanych opcji (patrz wyżej). */
    public function contentEditorValue(): string
    {
        return array_key_exists((string) $this->content_editor, self::EDITORS)
            ? $this->content_editor
            : 'tinymce';
    }

    /** Czy na /kontakt pokazać wyróżnioną uwagę o kierowaniu korespondencji. */
    public function hasCorrespondenceNote(): bool
    {
        return filled($this->contact_correspondence_note);
    }

    /** Czy podano osobny adres biura / do korespondencji. */
    public function hasOfficeAddress(): bool
    {
        return filled($this->contact_office_address) || filled($this->contact_office_city);
    }

    /** Adres biura w jednej linii (do linku do map). */
    public function officeAddressLine(): string
    {
        return trim(trim((string) $this->contact_office_address).', '.trim((string) $this->contact_office_city), ', ');
    }

    /**
     * Czy adres biura/korespondencyjny różni się od rejestrowego. Gdy oba są
     * takie same, nie ma sensu pokazywać dwóch identycznych pozycji — strona
     * kontaktowa pokazuje wtedy jeden adres.
     */
    public function officeDiffersFromRegistered(): bool
    {
        if (! $this->hasOfficeAddress()) {
            return false;
        }

        $normalize = fn (string $value) => mb_strtolower(preg_replace('/[^\p{L}\p{N}]+/u', '', $value) ?? '');

        return $normalize($this->officeAddressLine()) !== $normalize($this->registeredAddressLine());
    }

    /** Adres rejestrowy w jednej linii (do linku do map). */
    public function registeredAddressLine(): string
    {
        return trim(trim((string) $this->contact_address).', '.trim((string) $this->contact_city), ', ');
    }

    /** Nagłówek uwagi o korespondencji — własny albo domyślny. */
    public function correspondenceTitle(): string
    {
        return filled($this->contact_correspondence_title)
            ? $this->contact_correspondence_title
            : 'Ważne: kierowanie korespondencji';
    }

    /**
     * Whether the optional contact notice box should currently be shown: it
     * needs some content, and — if a schedule is set — "now" must fall within
     * the visible-from / visible-until window (either bound may be open).
     */
    public function contactBoxIsVisible(): bool
    {
        $hasContent = filled($this->contact_box_text)
            || (filled($this->contact_box_link_label) && filled($this->contact_box_link_url));

        if (! $hasContent) {
            return false;
        }

        $now = now();

        if ($this->contact_box_visible_from && $now->lt($this->contact_box_visible_from)) {
            return false;
        }

        if ($this->contact_box_visible_until && $now->gt($this->contact_box_visible_until)) {
            return false;
        }

        return true;
    }

    /**
     * Whether the optional homepage information bar should currently be shown:
     * it needs some text, and — if a schedule is set — "now" must fall within
     * the visible-from / visible-until window (either bound may be open).
     */
    public function homepageBannerIsVisible(): bool
    {
        if (blank($this->homepage_banner_text)) {
            return false;
        }

        $now = now();

        if ($this->homepage_banner_visible_from && $now->lt($this->homepage_banner_visible_from)) {
            return false;
        }

        if ($this->homepage_banner_visible_until && $now->gt($this->homepage_banner_visible_until)) {
            return false;
        }

        return true;
    }

    /**
     * Konfiguracja logowania Microsoft 365 dla Laravel Socialite. Wartości
     * z panelu mają pierwszeństwo, a puste pola dziedziczą z config/services
     * (czyli z .env), więc obie metody konfiguracji mogą współistnieć.
     */
    public function microsoftConfig(): array
    {
        return [
            'client_id' => $this->microsoft_client_id ?: config('services.microsoft.client_id'),
            'client_secret' => $this->microsoft_client_secret ?: config('services.microsoft.client_secret'),
            'tenant' => $this->microsoft_tenant_id ?: config('services.microsoft.tenant', 'common'),
            'redirect' => config('services.microsoft.redirect') ?: url('/auth/microsoft/callback'),
        ];
    }

    /**
     * Czy lokalny login hasłem jest zablokowany na rzecz wyłącznie MS365.
     * Uwzględnia maintenance_mode (wówczas oba tryby wracają do normalnego stanu).
     */
    public function microsoftOnlyLogin(): bool
    {
        if ($this->maintenance_mode) {
            return false;
        }

        return (bool) $this->microsoft_only_login && $this->microsoftLoginEnabled();
    }

    /**
     * Czy logowanie MS365 jest aktywne: włączone przełącznikiem i faktycznie
     * skonfigurowane (są Client ID oraz Client Secret — z panelu lub z .env).
     */
    public function microsoftLoginEnabled(): bool
    {
        // Podczas przerwy technicznej logowanie SSO jest całkowicie zablokowane,
        // aby w tym czasie nikt niepowołany nie dostał się do panelu.
        if ($this->maintenance_mode) {
            return false;
        }

        if (! $this->microsoft_login_enabled) {
            return false;
        }

        $config = $this->microsoftConfig();

        return filled($config['client_id']) && filled($config['client_secret']);
    }

    /**
     * Konfiguracja logowania Google dla Laravel Socialite (natywny sterownik,
     * bez dodatkowego pakietu). Wartości z panelu mają pierwszeństwo, a puste
     * pola dziedziczą z config/services (czyli z .env).
     */
    public function googleConfig(): array
    {
        return [
            'client_id' => $this->google_client_id ?: config('services.google.client_id'),
            'client_secret' => $this->google_client_secret ?: config('services.google.client_secret'),
            'redirect' => config('services.google.redirect') ?: url('/auth/google/callback'),
        ];
    }

    /**
     * Czy logowanie Google jest aktywne: włączone przełącznikiem i faktycznie
     * skonfigurowane (są Client ID oraz Client Secret — z panelu lub z .env).
     */
    public function googleLoginEnabled(): bool
    {
        if ($this->maintenance_mode) {
            return false;
        }

        if (! $this->google_login_enabled) {
            return false;
        }

        $config = $this->googleConfig();

        return filled($config['client_id']) && filled($config['client_secret']);
    }

    /**
     * Dane Przelewy24 (moduł Sklep) — z panelu, z fallbackiem do .env
     * (config/przelewy24.php), gdy pole w bazie jest puste.
     */
    public function przelewy24Config(): array
    {
        return [
            'merchant_id' => $this->przelewy24_merchant_id ?: config('przelewy24.merchant_id'),
            'pos_id' => $this->przelewy24_pos_id ?: config('przelewy24.pos_id'),
            'crc' => $this->przelewy24_crc ?: config('przelewy24.crc'),
            'api_key' => $this->przelewy24_api_key ?: config('przelewy24.api_key'),
            'sandbox' => $this->przelewy24_sandbox ?? config('przelewy24.sandbox', true),
        ];
    }

    public function przelewy24Configured(): bool
    {
        $config = $this->przelewy24Config();

        return filled($config['merchant_id']) && filled($config['pos_id'])
            && filled($config['crc']) && filled($config['api_key']);
    }

    /**
     * Konfiguracja MS365 dla logowania współpracowników do stron wewnętrznych.
     * Reużywa tej samej aplikacji Azure co panel, ale z osobnym adresem powrotu
     * (redirect URI), aby callback trafił do guardu „member".
     */
    public function memberMicrosoftConfig(): array
    {
        return array_merge($this->microsoftConfig(), [
            'redirect' => url('/strefa/microsoft/callback'),
        ]);
    }

    /** Czy osobne logowanie do stron wewnętrznych (MS365) jest aktywne. */
    public function memberLoginEnabled(): bool
    {
        if ($this->maintenance_mode || ! $this->member_login_enabled) {
            return false;
        }

        $config = $this->memberMicrosoftConfig();

        return filled($config['client_id']) && filled($config['client_secret']);
    }

    /**
     * Dozwolone domeny e-mail dla logowania współpracowników (małe litery).
     * Pusta lista = dowolne konto z tenanta skonfigurowanego w Azure.
     *
     * @return array<int, string>
     */
    public function memberAllowedDomains(): array
    {
        return collect(explode(',', (string) $this->member_allowed_domains))
            ->map(fn ($domain) => strtolower(trim(ltrim($domain, '@'))))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /** Czy podany e-mail należy do dozwolonej domeny (lub gdy brak ograniczeń). */
    public function memberEmailAllowed(?string $email): bool
    {
        $domains = $this->memberAllowedDomains();

        if (empty($domains)) {
            return true;
        }

        $emailDomain = strtolower(trim((string) strrchr((string) $email, '@')));
        $emailDomain = ltrim($emailDomain, '@');

        return in_array($emailDomain, $domains, true);
    }

    /**
     * Nadpisania config/cleantalk.php z panelu. Wartości z panelu mają pierwszeństwo przed .env;
     * puste pola dziedziczą. Zwracane są tylko klucze ustawione przez administratora.
     *
     * @return array<string, mixed>
     */
    public function cleantalkConfigOverrides(): array
    {
        $overrides = [];

        if ($this->cleantalk_enabled !== null) {
            $overrides['cleantalk.enabled'] = (bool) $this->cleantalk_enabled;
        }
        if (filled($this->cleantalk_access_key)) {
            $overrides['cleantalk.apikey'] = trim($this->cleantalk_access_key);
        }

        return $overrides;
    }

    /**
     * Konfiguracja klienta SZO (config/szo.php) z nadpisaniami z panelu.
     * Wartości z panelu mają pierwszeństwo; puste pola dziedziczą z .env,
     * więc obie metody konfiguracji mogą współistnieć. Zwracane są wyłącznie
     * klucze, które administrator faktycznie ustawił w panelu.
     *
     * @return array<string, mixed>
     */
    public function szoConfigOverrides(): array
    {
        $overrides = [];

        if (filled($this->szo_api_url)) {
            $overrides['szo.url'] = rtrim(trim($this->szo_api_url), '/');
        }
        if (filled($this->szo_token)) {
            $overrides['szo.token'] = $this->szo_token;
        }
        if ($this->szo_enabled !== null) {
            $overrides['szo.enabled'] = (bool) $this->szo_enabled;
        }
        if (filled($this->szo_default_form)) {
            $overrides['szo.default_form'] = trim($this->szo_default_form);
        }
        if (filled($this->szo_donation_form)) {
            $overrides['szo.donation_form'] = trim($this->szo_donation_form);
        }
        if ($this->szo_timeout) {
            $overrides['szo.timeout'] = (int) $this->szo_timeout;
        }

        return $overrides;
    }

    /** Logowanie kluczem dostępu (passkey / WebAuthn) — domyślnie włączone; przed migracją kolumny brak = wyłączone. */
    public function passkeyLoginEnabled(): bool
    {
        return array_key_exists('passkey_login_enabled', $this->getAttributes()) && (bool) $this->passkey_login_enabled;
    }

    /** SSO przez OpenID Connect: włączone i skonfigurowane (adres dostawcy, klient, sekret). */
    public function ssoLoginEnabled(): bool
    {
        return (bool) ($this->sso_enabled ?? false) && filled($this->sso_issuer) && filled($this->sso_client_id) && filled($this->sso_client_secret);
    }

    /** Tryb „tylko SSO”: na stronie logowania wyłącznie przycisk dostawcy tożsamości (i klucze dostępu). */
    public function ssoOnlyLogin(): bool
    {
        return $this->ssoLoginEnabled() && (bool) ($this->sso_only_login ?? false);
    }

    /** Napis na przycisku SSO, np. „Zaloguj się przez Keycloak”. */
    public function ssoButtonLabel(): string
    {
        return 'Zaloguj się przez '.(trim((string) $this->sso_name) ?: 'SSO organizacji');
    }

    /** Czy skonfigurowano adres systemu SZO (integracja komunikatów strefy). */
    public function szoConfigured(): bool
    {
        return filled($this->szo_api_url);
    }

    /**
     * Pełny adres endpointu listy komunikatów SZO
     * ({adres bazowy}/api/komunikaty/list.php) albo null, gdy brak konfiguracji.
     */
    public function szoKomunikatyUrl(): ?string
    {
        if (! $this->szoConfigured()) {
            return null;
        }

        return rtrim(trim($this->szo_api_url), '/').'/api/komunikaty/list.php';
    }

    /**
     * Adres Panelu Współpracownika w Systemie Zarządzania Organizacją (adres
     * bazowy SZO) albo null, gdy brak konfiguracji — pełny dostęp jest tam,
     * a strefa na stronie pokazuje tylko komunikaty i odnośniki.
     */
    public function szoPanelUrl(): ?string
    {
        return $this->szoConfigured() ? rtrim(trim($this->szo_api_url), '/') : null;
    }

    /**
     * Adres zarządzania tożsamością współpracownika w SZO
     * ({adres bazowy SZO}/tozsamosc) albo null, gdy brak konfiguracji SZO.
     */
    public function szoTozsamoscUrl(): ?string
    {
        $base = $this->szoPanelUrl();

        return $base ? $base.'/tozsamosc' : null;
    }

    /** Czy uwierzytelnianie kluczem YubiKey jest skonfigurowane (Yubico API). */
    public function yubicoConfigured(): bool
    {
        return filled($this->yubico_client_id) && filled($this->yubico_secret_key);
    }

    /** Domyślny komunikat trybu konserwacji, gdy admin nie podał własnego. */
    public const DEFAULT_MAINTENANCE_MESSAGE = 'Trwa przerwa techniczna. Wprowadzamy zmiany na stronie — zapraszamy wkrótce.';

    /** Domyślny tekst strony „dopiero tworzymy”, gdy admin nie podał własnego. */
    public const DEFAULT_UNDER_CONSTRUCTION_MESSAGE = 'Dopiero tworzymy tę witrynę. Pracujemy nad treściami i już wkrótce będzie tu można znaleźć więcej informacji. Zapraszamy za jakiś czas.';

    /** Style ramki z komunikatem (kontrast tekstu ≥ 4,5:1 w każdym). */
    public const NOTICE_STYLES = ['info' => 'Informacja (niebieska)', 'warning' => 'Ważne (pomarańczowa)'];

    /** Czy ramka z komunikatem ma się pokazać w miejscu $place ('home' albo 'contact'). */
    public function showsNoticeOn(string $place): bool
    {
        return (bool) $this->notice_enabled
            && filled(trim(strip_tags((string) $this->notice_text)))
            && (bool) ($place === 'home' ? $this->notice_on_home : $this->notice_on_contact);
    }

    public function underConstructionMessage(): string
    {
        return trim((string) $this->under_construction_message) ?: self::DEFAULT_UNDER_CONSTRUCTION_MESSAGE;
    }

    /** Treść komunikatu przerwy technicznej (własna lub domyślna). */
    public function maintenanceMessage(): string
    {
        return trim((string) $this->maintenance_message) ?: self::DEFAULT_MAINTENANCE_MESSAGE;
    }

    /**
     * Alt text for the logo image: the admin-provided value, falling back to
     * the site name so the logo is never unlabelled (WCAG 1.1.1).
     */
    public function logoAltText(): string
    {
        if (trim((string) $this->logo_alt) !== '') {
            return $this->logo_alt;
        }

        // Logo dziedziczone z witryny głównej: jej opis alternatywny, a gdy go nie ma, nazwa tej witryny.
        if ($this->usesInheritedLogo()) {
            $parentAlt = trim((string) static::query()->find($this->parent_site_id)?->logo_alt);
            if ($parentAlt !== '') {
                return $parentAlt;
            }
        }

        return $this->site_name;
    }

    /**
     * Whether the header should show the logo on its own, hiding the site name
     * and tagline. Only takes effect when a logo is actually uploaded.
     */
    public function showLogoOnly(): bool
    {
        return $this->logo_only && $this->logoUrl() !== null;
    }

    /**
     * Czat Chatwoot: adres instalacji (bez końcowego /) i token skrzynki; null, gdy brak któregoś z nich.
     *
     * @return array{url: string, token: string}|null
     */
    public function chatwootConfig(): ?array
    {
        $url = rtrim(trim((string) ($this->chatwoot_url ?? '')), '/');
        $token = trim((string) ($this->chatwoot_website_token ?? ''));

        if ($url === '' || $token === '') {
            return null;
        }

        return ['url' => $url, 'token' => $token];
    }

    /**
     * Konfiguracja Matomo dla kodu śledzenia albo null, gdy nie skonfigurowano.
     * Adres zawsze z ukośnikiem na końcu (do niego dopisujemy matomo.php / matomo.js).
     *
     * @return array{url: string, site_id: string, cookieless: bool}|null
     */
    public function matomoConfig(): ?array
    {
        $url = trim((string) $this->matomo_url);
        $siteId = trim((string) $this->matomo_site_id);

        if ($url === '' || $siteId === '') {
            return null;
        }

        return [
            'url' => rtrim($url, '/').'/',
            'site_id' => $siteId,
            'cookieless' => (bool) ($this->matomo_cookieless ?? true),
        ];
    }

    /** Domyślny tekst banera cookies, gdy admin nie podał własnego. */
    public const DEFAULT_COOKIE_BANNER_TEXT = 'Używamy niezbędnych plików cookies, aby strona działała. Za Twoją zgodą użyjemy też plików cookies statystycznych, które pomagają nam ulepszać serwis. Decyzję możesz zmienić w każdej chwili w stopce (Ustawienia cookies).';

    /** Treść banera cookies (własna lub domyślna). */
    public function cookieBannerText(): string
    {
        return trim((string) $this->cookie_banner_text) ?: self::DEFAULT_COOKIE_BANNER_TEXT;
    }

    /** Klucz Unsplash: z panelu, a gdy pusty — z konfiguracji (.env). */
    /**
     * Tekst domyślny: objaśnienie odpłatnej działalności pożytku publicznego (ustawa o działalności pożytku publicznego
     * i o wolontariacie) i sposobu, w jaki działa w naszej organizacji. Akapity rozdzielone pustą linią.
     * UWAGA: część „Jak to działa u nas" opisuje ogólną zasadę — dostosuj ją w ustawieniach do faktycznych reguł organizacji.
     */
    public const PAID_ACTIVITY_DEFAULT = "Nasza fundacja nie zarabia na swoich działaniach. Nie prowadzimy działalności gospodarczej i na nikim nie robimy zysku.\n\nWiększość naszej pracy jest bezpłatna dzięki dotacjom, wolontariuszom i naszemu zapałowi. Niektóre działania, na które nie mamy środków albo mamy ich za mało, robimy jako odpłatną działalność pożytku publicznego. Cena to wtedy tylko suma kosztów, które musimy ponieść: wynagrodzenie prowadzącego, platforma i infrastruktura oraz przygotowanie certyfikatów i zaświadczeń.\n\nDzięki odpłatnym działaniom możemy działać od razu, gdy pojawia się potrzeba, bez czekania na granty i dotacje, które nie zawsze są dostępne na dany temat.";

    /** Opublikowana strona z pełnym objaśnieniem odpłatnej działalności (wybrana w ustawieniach albo o domyślnym adresie). */
    public function paidInfoPage(): ?Page
    {
        $page = $this->paid_info_page_id
            ? Page::whereKey($this->paid_info_page_id)->first()
            : Page::where('slug', 'odplatna-dzialalnosc-pozytku-publicznego')->first();

        return $page && $page->is_published && ! $page->is_disabled ? $page : null;
    }

    public function paidActivityInfo(): string
    {
        return filled($this->paid_activity_info) ? $this->paid_activity_info : self::PAID_ACTIVITY_DEFAULT;
    }

    public function unsplashAccessKey(): ?string
    {
        return filled($this->unsplash_access_key)
            ? $this->unsplash_access_key
            : (config('services.unsplash.access_key') ?: null);
    }

    /** Domyślne wartości konfiguracji cache — używane gdy brak własnej konfiguracji. */
    public const CACHE_DEFAULTS = [
        'news_enabled'          => true,
        'events_enabled'        => true,
        'pages_enabled'         => true,
        'news_item_ttl'         => 3600,
        'news_categories_ttl'   => 86400,
        'event_item_ttl'        => 3600,
        'events_upcoming_ttl'   => 900,
        'page_item_ttl'         => 3600,
    ];

    /** Czy cache jest włączony dla danej grupy (news / events / pages). */
    public function cacheEnabled(string $group): bool
    {
        $config = $this->cache_config ?? [];
        $key = "{$group}_enabled";

        return (bool) ($config[$key] ?? self::CACHE_DEFAULTS[$key] ?? true);
    }

    /** TTL (sekundy) dla danego klucza cache. Minimum 60 s. */
    public function cacheTtl(string $key, int $default): int
    {
        $config = $this->cache_config ?? [];
        $ttlKey = "{$key}_ttl";

        return max(60, (int) ($config[$ttlKey] ?? self::CACHE_DEFAULTS[$ttlKey] ?? $default));
    }

    private static ?self $cached = null;

    /**
     * Container binding key used to override `current()` for the duration of
     * a request — set by `ResolveSiteByDomain`/`EnsureSiteBySlug` on the
     * public side and by `ResolveAdminActiveSite` in the admin panel, so a
     * sub-site's own row is returned instead of the main (id 1) one.
     */
    public const CURRENT_SITE_BINDING = 'currentSite';

    /**
     * The site (main or sub-site) active for this request/admin session, or
     * the main install (id 1, auto-created) when nothing overrode it.
     */
    public static function current(): self
    {
        if (app()->bound(self::CURRENT_SITE_BINDING)) {
            return app(self::CURRENT_SITE_BINDING);
        }

        return static::$cached ??= static::main();
    }

    /**
     * Witryna główna instalacji: ta bez rodzica (przy kilku — najstarsza). Otwiera się pod adresem serwera, z niej czytają
     * zadania w tle i ustawienia całej instalacji. Zmienia ją App\Support\MainSite (panel Witryny, witryny:glowna);
     * dopóki nikt jej nie zmienił, to jak dawniej witryna id 1 (zakładana, gdy tabela jest pusta).
     */
    public static function main(): self
    {
        return static::query()->whereNull('parent_site_id')->notTrashed()->orderBy('id')->first()
            ?? static::query()->firstOrCreate(['id' => 1]);
    }

    protected static function booted(): void
    {
        static::deleted(function (self $site) {
            \Illuminate\Support\Facades\Cache::forget(\App\Http\Middleware\ResolveCurrentSite::SLUG_MAP_CACHE_KEY);
            SiteAddressRedirect::forgetSite($site);
        });

        // Adres, który witryna właśnie zajęła, przestaje być czyimś dawnym adresem: żywy adres wygrywa z przekierowaniem.
        static::created(fn (self $site) => SiteAddressRedirect::releaseAddressesOf($site));

        // Dotychczasowy adres subwitryny zostaje przekierowaniem 301 na nowy (ResolveCurrentSite).
        static::updated(function (self $site) {
            SiteAddressRedirect::rememberChanges($site);
            if ($site->wasChanged(['slug', 'domain'])) {
                SiteAddressRedirect::releaseAddressesOf($site);
            }
        });

        static::saved(function (self $site) {
            static::$cached = null;
            \Illuminate\Support\Facades\Cache::forget(\App\Http\Middleware\ResolveCurrentSite::SLUG_MAP_CACHE_KEY);
            if (app()->bound(self::CURRENT_SITE_BINDING) && app(self::CURRENT_SITE_BINDING)->is($site)) {
                app()->instance(self::CURRENT_SITE_BINDING, $site);
            }
        });
    }

    /** Dni w koszu, po których witryna jest usuwana trwale (witryny:oproznij-kosz). */
    public const TRASH_DAYS = 30;

    /**
     * Witryny poza koszem. Kolumnę sprawdzamy raz na żądanie — kod trafia na serwer (auto-pull) przed migracją,
     * a warunek na nieistniejącą kolumnę dałby błąd 500 na całej stronie.
     */
    public function scopeNotTrashed(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return self::hasTrashColumn() ? $query->whereNull($this->qualifyColumn('trashed_at')) : $query;
    }

    public function scopeOnlyTrashed(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return self::hasTrashColumn() ? $query->whereNotNull($this->qualifyColumn('trashed_at')) : $query->whereRaw('1 = 0');
    }

    public static function hasTrashColumn(): bool
    {
        return once(fn () => \Illuminate\Support\Facades\Schema::hasColumn('site_settings', 'trashed_at'));
    }

    public function isTrashed(): bool
    {
        return $this->trashed_at !== null;
    }

    /** Kiedy witryna z kosza zostanie usunięta trwale. */
    public function purgeAt(): ?\Illuminate\Support\Carbon
    {
        return $this->trashed_at ? \Illuminate\Support\Carbon::parse($this->trashed_at)->addDays(self::TRASH_DAYS) : null;
    }

    /** Sub-sites belonging to this federation site. */
    public function subsites(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(self::class, 'parent_site_id');
    }

    /** The federation site this sub-site belongs to, if any. */
    public function parentSite(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_site_id');
    }

    public function isSubsite(): bool
    {
        return $this->parent_site_id !== null;
    }

    /** Witryna sieci, której stroną główną jest BIP. */
    public function isBipSite(): bool
    {
        return ($this->site_kind ?? 'standard') === 'bip';
    }

    /** Witryna BIP tej witryny: ona sama (rodzaj „bip”) albo jej sub-witryna rodzaju „bip”. */
    public function bipSite(): ?self
    {
        if ($this->isBipSite()) {
            return $this;
        }

        static $hasKindColumn = null;
        $hasKindColumn ??= \Illuminate\Support\Facades\Schema::hasColumn($this->getTable(), 'site_kind');

        if (! $this->exists || ! $hasKindColumn) {
            return null;
        }

        if (! array_key_exists('bipSite', $this->relations)) {
            $this->setRelation('bipSite', $this->subsites()->notTrashed()->where('site_kind', 'bip')->orderBy('id')->first());
        }

        return $this->getRelation('bipSite');
    }

    /** Czy link do BIP prowadzi poza sieć (tryb „external” bez witryny BIP w sieci). */
    public function bipIsExternal(): bool
    {
        return ! $this->bipSite() && ($this->bip_mode ?? 'internal') === 'external';
    }

    /**
     * Adres BIP do linków w nagłówkach i stopkach: witryna BIP sieci (gdy jest),
     * zewnętrzny BIP (tryb „external”) albo wbudowana strona /bip tej witryny.
     * Null, gdy tryb zewnętrzny nie ma podanego adresu.
     */
    /**
     * Czy witryna ma być teraz w odcieniach szarości (żałoba): włączona ręcznie albo dziś mieści się w przedziale
     * „od – do” (obie daty włącznie; sama data „od” działa bez końca, sama „do” od zawsze do tego dnia).
     */
    public function mourningActive(): bool
    {
        if ($this->mourning_mode) {
            return true;
        }
        if (! $this->mourning_from && ! $this->mourning_until) {
            return false;
        }
        $today = today();

        return (! $this->mourning_from || $today->gte($this->mourning_from->startOfDay()))
            && (! $this->mourning_until || $today->lte($this->mourning_until->startOfDay()));
    }

    public function bipHref(): ?string
    {
        $bipSite = $this->bipSite();

        if ($bipSite?->is($this)) {
            return site_route('home');
        }

        if ($bipSite) {
            return current_site_url($bipSite);
        }

        if (($this->bip_mode ?? 'internal') === 'external') {
            return filled($this->bip_url) ? $this->bip_url : null;
        }

        return site_route('bip');
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('logo')->singleFile();
        $this->addMediaCollection('og_image')->singleFile();
        $this->addMediaCollection('support_image')->singleFile();
        $this->addMediaCollection('news_default_image')->singleFile();
        $this->addMediaCollection('bip_logo')->singleFile();
        $this->addMediaCollection('hero_mission_image')->singleFile();
        $this->addMediaCollection('wrzos_hero_image')->singleFile();
        // Szablon "vm": logo partnera/programu obok logo w nagłówku i zdjęcie sekcji „Wiedza".
        $this->addMediaCollection('vm_header_badge')->singleFile();
        $this->addMediaCollection('vm_knowledge_image')->singleFile();
        // Zdjęcie biura / wejścia do budynku pokazywane na stronie kontaktowej.
        $this->addMediaCollection('office_photo')->singleFile();
        // Osobna galeria dla strony „Wesprzyj nas" (wiele zdjęć, niezależna od
        // głównej galerii strony) — kolaż „działamy" jako dowód aktywności.
        $this->addMediaCollection('support_gallery');
        $this->addMediaCollection('header_partners');
        // Moduł zbiórek: globalne zdjęcie strony podziękowania i grafika e-maila z podziękowaniem
        // (kampania może je nadpisać własnymi — FundraisingTexts::imageUrl()).
        $this->addMediaCollection('fundraising_thanks_image')->singleFile();
        $this->addMediaCollection('fundraising_thanks_email_image')->singleFile();
        // Ikona strony (App\Support\SiteIcon): kwadratowy obraz i opcjonalny własny favicon.ico.
        $this->addMediaCollection('site_icon')->singleFile()->acceptsMimeTypes(['image/png', 'image/jpeg', 'image/webp']);
        $this->addMediaCollection('site_favicon')->singleFile();
    }

    /** Rozmiary ikony strony (App\Support\SiteIcon::SIZES) od razu przy wgraniu, bez kolejki. */
    public function registerMediaConversions(?\Spatie\MediaLibrary\MediaCollections\Models\Media $media = null): void
    {
        foreach (\App\Support\SiteIcon::SIZES as $size) {
            $this->addMediaConversion('icon-'.$size)
                ->performOnCollections('site_icon')
                ->fit(\Spatie\Image\Enums\Fit::Contain, $size, $size)
                ->format('png')
                ->nonQueued();
        }
    }

    /** Zdjęcie biura (wejścia do budynku) albo null, gdy nie wgrano. */
    public function officePhotoUrl(): ?string
    {
        return $this->getFirstMediaUrl('office_photo') ?: null;
    }

    /**
     * Zdjęcie biura do tła nagłówka strony kontaktowej — null, gdy nie wgrano
     * albo gdy tło wyłączono w ustawieniach. Samo zdjęcie zostaje wtedy przy
     * danych biura, więc wyłączenie tła nie usuwa go z serwisu.
     */
    public function contactHeroPhotoUrl(): ?string
    {
        return ($this->contact_hero_photo ?? true) ? $this->officePhotoUrl() : null;
    }

    public function missionSlideImageUrl(): ?string
    {
        return $this->getFirstMediaUrl('hero_mission_image') ?: null;
    }

    /** Zdjęcia dedykowanej galerii strony „Wesprzyj nas" (posortowane). */
    public function supportGalleryImages(): Collection
    {
        return $this->getMedia('support_gallery');
    }

    /** Czy pokazać blok zbiórki na /wsparcie (potrzebny tytuł i cel > 0). */
    public function hasFundraiser(): bool
    {
        return filled($this->support_fundraiser_title) && (int) $this->support_fundraiser_goal > 0;
    }

    /** Postęp zbiórki w procentach (0–100), przycięty do celu. */
    public function fundraiserProgress(): int
    {
        $goal = (int) $this->support_fundraiser_goal;

        if ($goal <= 0) {
            return 0;
        }

        return (int) min(100, round(((int) $this->support_fundraiser_raised / $goal) * 100));
    }

    public function bipLogoUrl(): ?string
    {
        return $this->getFirstMediaUrl('bip_logo') ?: null;
    }

    /**
     * Fallback image shown for news without their own photo.
     */
    public function newsDefaultImageUrl(): ?string
    {
        return $this->getFirstMediaUrl('news_default_image') ?: null;
    }

    /** Stopka: ustawienia domyślne (tak wyglądała stopka FEER przed edycją w panelu). */
    public const FOOTER_DEFAULTS = [
        'copyright' => '© {rok} Wszystkie prawa zastrzeżone',
        'show_accessibility' => true,
        'show_sitemap' => true,
        'show_cookies' => true,
        'show_rss' => true,
        'staff_link' => true,
        'staff_url' => '/strefa-wspolpracownika-feer',
        'staff_label' => 'Strefa współpracownika',
        'show_admin_link' => true,
    ];

    /**
     * Ustawienia stopki (Ustawienia → Ogólne → Stopka) z wartościami domyślnymi; bez kolumny (kod przed migracją)
     * — same wartości domyślne. Tekst praw autorskich z `{rok}` zamienionym na bieżący rok jest w kluczu `copyright_text`.
     *
     * @return array<string, mixed>
     */
    public function footerOptions(): array
    {
        $o = self::normalizeFooterOptions(is_array($raw = $this->getAttribute('footer_options')) ? $raw : []);
        $o['copyright_text'] = trim(str_replace('{rok}', (string) now()->year, $o['copyright']));

        return $o;
    }

    /** @param array<string, mixed> $in @return array<string, mixed> */
    public static function normalizeFooterOptions(array $in): array
    {
        $d = self::FOOTER_DEFAULTS;
        $out = [];
        foreach ($d as $key => $default) {
            if (is_bool($default)) {
                $out[$key] = array_key_exists($key, $in) ? filter_var($in[$key], FILTER_VALIDATE_BOOLEAN) : $default;
            } else {
                $out[$key] = array_key_exists($key, $in) ? mb_substr(trim((string) $in[$key]), 0, $key === 'staff_url' ? 500 : 200) : $default;
            }
        }
        if ($out['staff_url'] !== '' && preg_match('~^(https?://\S+|/(?!/)\S*)$~i', $out['staff_url']) !== 1) {
            $out['staff_url'] = $d['staff_url'];
        }
        $out['staff_label'] = $out['staff_label'] !== '' ? mb_substr($out['staff_label'], 0, 60) : $d['staff_label'];

        return $out;
    }

    /**
     * Prawa strona nagłówka FEER (Ustawienia → Nagłówek): ikony social i przycisk. Puste `social` = pierwsze pięć ustawionych
     * profili, pusty napis/adres przycisku = „Materiały edukacyjne” i lista materiałów (jak przed tą opcją).
     */
    public const HEADER_DEFAULTS = [
        'show_social' => true,
        'social' => [],
        'show_cta' => true,
        'cta_label' => '',
        'cta_url' => '',
        'cta_icon' => 'fa-book-open',
        'icons' => null,
    ];

    /** Ikony do wyboru dla przycisku w nagłówku (klasa Font Awesome => opis w panelu). */
    public const HEADER_CTA_ICONS = [
        'fa-book-open' => 'Książka',
        'fa-graduation-cap' => 'Czapka absolwenta',
        'fa-calendar-days' => 'Kalendarz',
        'fa-hand-holding-heart' => 'Dłoń z sercem',
        'fa-heart' => 'Serce',
        'fa-envelope' => 'Koperta',
        'fa-users' => 'Ludzie',
        'fa-circle-info' => 'Informacja',
        'fa-arrow-right' => 'Strzałka',
    ];

    /** Najwięcej ikon social w nagłówku FEER (więcej się nie mieści obok przycisku). */
    public const HEADER_SOCIAL_MAX = 5;

    /** Najwięcej własnych ikon social szablonu FEER (Ustawienia → Nagłówek → Własne ikony). */
    public const FEER_ICONS_MAX = 12;

    /** Ikony do wyboru dla własnych ikon social szablonu FEER (klasa ikony => nazwa w panelu i domyślny podpis). */
    public const FEER_ICON_CHOICES = [
        'bi bi-facebook' => 'Facebook',
        'bi bi-people-fill' => 'Grupa na Facebooku',
        'bi bi-messenger' => 'Messenger',
        'bi bi-instagram' => 'Instagram',
        'bi bi-threads' => 'Threads',
        'bi bi-tiktok' => 'TikTok',
        'bi bi-youtube' => 'YouTube',
        'bi bi-vimeo' => 'Vimeo',
        'bi bi-twitch' => 'Twitch',
        'bi bi-linkedin' => 'LinkedIn',
        'bi bi-twitter-x' => 'X (Twitter)',
        'bi bi-bluesky' => 'Bluesky',
        'bi bi-mastodon' => 'Mastodon',
        'bi bi-substack' => 'Substack',
        'fa-solid fa-pen-nib' => 'Blog',
        'bi bi-pinterest' => 'Pinterest',
        'bi bi-spotify' => 'Spotify',
        'bi bi-mic' => 'Podcast',
        'bi bi-whatsapp' => 'WhatsApp',
        'bi bi-telegram' => 'Telegram',
        'bi bi-signal' => 'Signal',
        'bi bi-discord' => 'Discord',
        'bi bi-github' => 'GitHub',
        'bi bi-envelope' => 'E-mail',
        'bi bi-globe2' => 'Strona internetowa',
        'bi bi-rss' => 'RSS',
        'bi bi-heart' => 'Wsparcie',
        'bi bi-link-45deg' => 'Link',
    ];

    /** @return array<string, mixed> */
    public function headerOptions(): array
    {
        return self::normalizeHeaderOptions(is_array($raw = $this->getAttribute('header_options')) ? $raw : []);
    }

    /** @param array<string, mixed> $in @return array<string, mixed> */
    public static function normalizeHeaderOptions(array $in): array
    {
        $d = self::HEADER_DEFAULTS;
        $bool = fn (string $k) => array_key_exists($k, $in) ? filter_var($in[$k], FILTER_VALIDATE_BOOLEAN) : $d[$k];
        $chosen = array_map('strval', array_filter((array) ($in['social'] ?? []), 'is_scalar'));
        $social = array_slice(array_values(array_filter(array_keys(self::SOCIAL_KEYS), fn ($k) => in_array($k, $chosen, true))), 0, self::HEADER_SOCIAL_MAX);
        $url = mb_substr(trim((string) ($in['cta_url'] ?? '')), 0, 500);
        if ($url !== '' && preg_match('~^(https?://\S+|/(?!/)\S*)$~i', $url) !== 1) {
            $url = '';
        }
        $icon = (string) ($in['cta_icon'] ?? $d['cta_icon']);

        return [
            'show_social' => $bool('show_social'),
            // Stary wybór profili w nagłówku — używany tylko do pierwszego wypełnienia listy ikon (feerIcons()).
            'social' => $social,
            'show_cta' => $bool('show_cta'),
            'cta_label' => mb_substr(trim((string) ($in['cta_label'] ?? '')), 0, 60),
            'cta_url' => $url,
            'cta_icon' => array_key_exists($icon, self::HEADER_CTA_ICONS) ? $icon : $d['cta_icon'],
            // Lista ikon social FEER: null = jeszcze nie edytowana (formularz wysyła icons_set, więc pusta lista = brak ikon).
            'icons' => is_array($in['icons'] ?? null) || filter_var($in['icons_set'] ?? false, FILTER_VALIDATE_BOOLEAN)
                ? self::normalizeFeerIcons($in['icons'] ?? [])
                : null,
        ];
    }

    /**
     * Ikony social szablonu FEER: lista {icon, label, url, header, footer} w kolejności z panelu. Wiersz bez adresu
     * albo z nieobsługiwaną ikoną/adresem jest pomijany; pusty podpis = nazwa ikony (tekst dla czytników ekranu).
     *
     * @return array<int, array{icon: string, label: string, url: string, header: bool, footer: bool}>
     */
    public static function normalizeFeerIcons(mixed $rows): array
    {
        $out = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            if (! is_array($row)) {
                continue;
            }
            $icon = (string) ($row['icon'] ?? '');
            $url = mb_substr(trim((string) ($row['url'] ?? '')), 0, 500);
            if (! array_key_exists($icon, self::FEER_ICON_CHOICES) || $url === '' || preg_match('~^(https?://\S+|mailto:\S+@\S+|/(?!/)\S*)$~i', $url) !== 1) {
                continue;
            }
            $label = mb_substr(trim((string) ($row['label'] ?? '')), 0, 60);
            $out[] = [
                'icon' => $icon,
                'label' => $label !== '' ? $label : self::FEER_ICON_CHOICES[$icon],
                'url' => $url,
                'header' => filter_var($row['header'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'footer' => filter_var($row['footer'] ?? false, FILTER_VALIDATE_BOOLEAN),
            ];
            if (count($out) >= self::FEER_ICONS_MAX) {
                break;
            }
        }

        return $out;
    }

    /**
     * Ikony social szablonu FEER (Ustawienia → Nagłówek). Dopóki listy nie zapisano, wypełniamy ją profilami z Media i BIP
     * tak, by strona wyglądała jak dotąd: w nagłówku wybrane profile (bez wyboru pierwsze pięć), w stopce wszystkie.
     *
     * @return array<int, array{icon: string, label: string, url: string, header: bool, footer: bool}>
     */
    public function feerIcons(): array
    {
        $o = $this->headerOptions();
        if ($o['icons'] !== null) {
            return $o['icons'];
        }

        $rows = [];
        foreach (self::SOCIAL_KEYS as $key => $meta) {
            $url = trim((string) ($this->{$key.'_url'} ?? ''));
            if ($url !== '') {
                $rows[] = ['icon' => $meta['icon'], 'label' => $meta['label'], 'url' => $url, 'header' => false, 'footer' => true, 'key' => $key];
            }
        }
        $headerKeys = $o['social'] !== [] ? $o['social'] : array_slice(array_column($rows, 'key'), 0, self::HEADER_SOCIAL_MAX);

        return array_map(function (array $r) use ($headerKeys) {
            $r['header'] = in_array($r['key'], $headerKeys, true);
            unset($r['key']);

            return $r;
        }, $rows);
    }

    /** @return array<int, array{0: string, 1: string, 2: string}> */
    private function feerIconLinks(?string $place = null): array
    {
        $icons = $this->feerIcons();
        if ($place !== null) {
            $icons = array_filter($icons, fn (array $i) => $i[$place]);
        }

        return array_values(array_map(fn (array $i) => [$i['url'], $i['icon'], $i['label']], $icons));
    }

    /**
     * Ikony social do paska górnego i menu mobilnego: w szablonie FEER cała lista ikon z Ustawienia → Nagłówek,
     * w pozostałych szablonach ustawione profile (socialLinks()).
     *
     * @return array<int, array{0: string, 1: string, 2: string}>
     */
    public function templateSocials(): array
    {
        return $this->hasFixedHeader() ? $this->feerIconLinks() : $this->socialLinks();
    }

    /**
     * Ikony social stopki FEER: ikony z zaznaczonym „W stopce”.
     *
     * @return array<int, array{0: string, 1: string, 2: string}>
     */
    public function footerSocials(): array
    {
        return $this->feerIconLinks('footer');
    }

    /**
     * Ikony social w nagłówku FEER: ikony z zaznaczonym „W nagłówku”, najwyżej HEADER_SOCIAL_MAX; wyłączone — brak ikon.
     *
     * @return array<int, array{0: string, 1: string, 2: string}>
     */
    public function headerSocials(): array
    {
        if (! $this->headerOptions()['show_social']) {
            return [];
        }

        return array_slice($this->feerIconLinks('header'), 0, self::HEADER_SOCIAL_MAX);
    }

    public function isModuleEnabled(string $module): bool
    {
        // Motyw FEER IS: moduły wyłączone dla tej witryny (FeerIsModulesSeeder / Ustawienia → Moduły) są wyłączone także
        // wtedy, gdy to moduły zarządzane globalnie (praca, wolontariat, BIP, materiały…).
        if ($this->themeVariant() === 'feer_is' && in_array($module, $this->disabled_modules ?? [], true)) {
            return false;
        }

        $manager = app(\App\Modules\ModuleManager::class);
        if ($manager->get($module) !== null) {
            // Moduł instalowany: aktywny globalnie, a wybrane (SITE_SWITCHABLE_PLUGINS) — także niewyłączony dla witryny.
            return $manager->isActive($module)
                && ! (in_array($module, self::SITE_SWITCHABLE_PLUGINS, true) && in_array($module, $this->disabled_modules ?? [], true));
        }

        return ! in_array($module, $this->disabled_modules ?? [], true);
    }

    /**
     * Ustawione profile social media w kolejności SOCIAL_KEYS, jako trójki
     * [adres, klasa ikony, etykieta]. Pusty adres = serwis pomijany.
     */
    public function socialLinks(?int $limit = null): array
    {
        $links = [];

        foreach (self::SOCIAL_KEYS as $key => $meta) {
            $url = trim((string) ($this->{$key.'_url'} ?? ''));

            if ($url === '') {
                continue;
            }

            $links[] = [$url, $meta['icon'], $meta['label']];

            if ($limit !== null && count($links) >= $limit) {
                break;
            }
        }

        return $links;
    }

    /**
     * Ikony social do nagłówka: najpierw profile wskazane w slotach, a puste
     * (albo wskazujące serwis bez adresu) uzupełniamy kolejnymi ustawionymi
     * profilami. Dzięki temu nagłówek pokazuje komplet ikon także wtedy, gdy
     * ktoś wybrał w slocie serwis, którego adresu nie uzupełnił.
     */
    public function headerSocialLinks(array $fields, int $limit = 3): array
    {
        $links = $this->chosenSocialLinks($fields);

        if (count($links) >= $limit) {
            return array_slice($links, 0, $limit);
        }

        $used = array_column($links, 0);

        foreach ($this->socialLinks() as $link) {
            if (count($links) >= $limit) {
                break;
            }

            if (! in_array($link[0], $used, true)) {
                $links[] = $link;
                $used[] = $link[0];
            }
        }

        return $links;
    }

    /**
     * Profile wskazane w wybranych polach ustawień (np. sloty nagłówka),
     * bez powtórzeń i bez pozycji z pustym adresem.
     */
    public function chosenSocialLinks(array $fields): array
    {
        $links = [];

        foreach ($fields as $field) {
            $key = trim((string) ($this->$field ?? ''));

            if ($key === '' || ! isset(self::SOCIAL_KEYS[$key]) || isset($links[$key])) {
                continue;
            }

            $url = trim((string) ($this->{$key.'_url'} ?? ''));

            if ($url === '') {
                continue;
            }

            $links[$key] = [$url, self::SOCIAL_KEYS[$key]['icon'], self::SOCIAL_KEYS[$key]['label']];
        }

        return array_values($links);
    }

    /**
     * Efektywny n-ty kolor marki (2–4): własny (jeśli ustawiony i poprawny) albo
     * fallback do koloru głównego — dzięki temu zmienne CSS zawsze mają wartość.
     */
    public function brandColorN(int $n): string
    {
        $hex = $this->{'brand_color_'.$n} ?? null;

        return Color::isValid($hex) ? $hex : $this->brandPalette()['color'];
    }

    /**
     * Nazwa organizacji w dopełniaczu (np. do zdań typu "Organizacje {dopełniacz}"),
     * jeśli admin ją podał — w przeciwnym razie zwraca nazwę w mianowniku
     * (odmiana polskich nazw własnych nie da się wygenerować niezawodnie automatycznie).
     */
    /** Nazwa organizacji w bierniku („przez Fundację …") — bezpieczna odmiana typowych form prawnych, inaczej mianownik. */
    public function siteNameAccusative(): string
    {
        $name = (string) $this->site_name;
        foreach (['Fundacja ' => 'Fundację ', 'Federacja ' => 'Federację ', 'Spółdzielnia ' => 'Spółdzielnię '] as $nominative => $accusative) {
            if (str_starts_with($name, $nominative)) {
                return $accusative.substr($name, strlen($nominative));
            }
        }

        return $name;
    }

    public function siteNameGenitive(): string
    {
        if (filled($this->site_name_genitive)) {
            return $this->site_name_genitive;
        }

        // Bezpieczna odmiana typowych form prawnych na początku nazwy (reszta nazwy bez zmian).
        $forms = ['Fundacja ' => 'Fundacji ', 'Stowarzyszenie ' => 'Stowarzyszenia ', 'Towarzystwo ' => 'Towarzystwa ', 'Federacja ' => 'Federacji ', 'Związek ' => 'Związku '];
        foreach ($forms as $nominative => $genitive) {
            if (str_starts_with((string) $this->site_name, $nominative)) {
                return $genitive.substr((string) $this->site_name, strlen($nominative));
            }
        }

        return $this->site_name;
    }

    /** Wszystkie ustawione kolory identyfikacji (główny + 2–4), do paska/akcentów. */
    public function brandPaletteColors(): array
    {
        return collect([$this->brand_color, $this->brand_color_2, $this->brand_color_3, $this->brand_color_4])
            ->filter(fn ($c) => Color::isValid($c))
            ->values()
            ->all();
    }

    /** Czy zdefiniowano dodatkowe kolory marki (poza głównym). */
    public function hasExtraBrandColors(): bool
    {
        return collect([$this->brand_color_2, $this->brand_color_3, $this->brand_color_4])
            ->contains(fn ($c) => Color::isValid($c));
    }

    /**
     * Kolor akcentu sekcji „Szkolenia i wydarzenia" na stronie głównej: własny
     * (z kontrolą kontrastu WCAG) albo — gdy nie ustawiono — kolor marki.
     */
    public function eventsHomeAccent(): string
    {
        return Color::isValid($this->events_home_color)
            ? $this->contrastSafeColor($this->events_home_color)
            : $this->brandPalette()['color'];
    }

    /**
     * The homepage section keys in the order they should render. Falls back
     * to the default declaration order, and silently drops/ignores any saved
     * keys that no longer exist so a future code change can't break the page.
     */
    public function orderedHomepageSections(bool $onlyEnabled = false): array
    {
        $defined = array_keys(self::HOMEPAGE_SECTIONS);
        $saved = array_values(array_intersect($this->homepage_section_order ?? [], $defined));
        $ordered = array_values(array_unique(array_merge($saved, $defined)));

        return $onlyEnabled ? array_values(array_diff($ordered, $this->homepage_sections_hidden ?? [])) : $ordered;
    }

    /** Czy sekcja strony głównej jest włączona (nie została wyłączona w Ustawienia → Strona główna). */
    public function isHomepageSectionEnabled(string $key): bool
    {
        return ! in_array($key, $this->homepage_sections_hidden ?? [], true);
    }

    /**
     * Logo witryny. Witryna w sieci bez własnego logo dziedziczy logo witryny głównej (i jej opis alternatywny,
     * gdy sama go nie ma), dopóki administrator nie wgra własnego.
     */
    public function logoUrl(): ?string
    {
        $own = $this->getFirstMediaUrl('logo') ?: null;

        if ($own !== null || ! $this->parent_site_id) {
            return $own;
        }

        $parent = $this->relationLoaded('parentSite') ? $this->parentSite : static::query()->find($this->parent_site_id);

        return $parent?->getFirstMediaUrl('logo') ?: null;
    }

    /** Czy logo pochodzi z witryny głównej (witryna w sieci bez własnego pliku). */
    public function usesInheritedLogo(): bool
    {
        return (bool) $this->parent_site_id && ! $this->getFirstMedia('logo') && $this->logoUrl() !== null;
    }


    public function ogImageUrl(): ?string
    {
        return $this->getFirstMediaUrl('og_image') ?: null;
    }

    public function supportImageUrl(): ?string
    {
        return $this->getFirstMediaUrl('support_image') ?: null;
    }

    /**
     * Zdjęcie do nagłówka strony „Wesprzyj nas”: własne zdjęcie wsparcia, a gdy go brak —
     * zdjęcie zastępcze z serwisu (pierwsze z galerii wsparcia, zdjęcie misji, slajd strony głównej).
     */
    public function supportHeroPhotoUrl(): ?string
    {
        if ($url = $this->supportImageUrl()) {
            return $url;
        }
        if ($first = $this->supportGalleryImages()->first()) {
            return $first->getUrl();
        }
        if ($url = $this->missionSlideImageUrl()) {
            return $url;
        }
        $slide = HeroSlide::query()->orderBy('order')->get()->first(fn ($s) => $s->hasMedia('image'));

        return $slide?->getFirstMediaUrl('image') ?: null;
    }

    public function brandColorDark(): string
    {
        return $this->shade($this->brand_color, -0.25);
    }

    public function brandColorLight(): string
    {
        return $this->shade($this->brand_color, 0.92);
    }

    /**
     * Whether the panel provides its own mail gateway (i.e. we should override
     * the .env mail configuration at runtime).
     */
    public function mailConfigured(): bool
    {
        return $this->mail_transport === 'smtp';
    }

    /**
     * Konfiguracja transportu Microsoft Graph (config('mail.mailers.msgraph')).
     * Pola z panelu mają pierwszeństwo; puste dziedziczą kolejno z .env
     * (MSGRAPH_*) oraz — tenant i aplikacja — z konfiguracji logowania
     * Microsoft 365 (ta sama rejestracja w Azure może mieć Mail.Send).
     * Skrzynka nadawcza: pole panelu → adres nadawcy poczty → .env.
     *
     * @return array{tenant_id: ?string, client_id: ?string, client_secret: ?string, sender: ?string, save_to_sent_items: bool}
     */
    public function msGraphConfig(): array
    {
        $env = (array) config('mail.mailers.msgraph', []);

        $tenant = $this->msgraph_tenant_id
            ?: ($env['tenant_id'] ?? null)
            ?: ($this->microsoft_tenant_id ?: config('services.microsoft.tenant'));

        return [
            'tenant_id' => filled($tenant) && $tenant !== 'common' ? $tenant : null,
            'client_id' => $this->msgraph_client_id ?: ($env['client_id'] ?? null) ?: ($this->microsoft_client_id ?: config('services.microsoft.client_id')),
            'client_secret' => $this->msgraph_client_secret ?: ($env['client_secret'] ?? null) ?: ($this->microsoft_client_secret ?: config('services.microsoft.client_secret')),
            'sender' => $this->msgraph_sender ?: ($env['sender'] ?? null) ?: $this->mail_from_address ?: config('mail.from.address'),
            'save_to_sent_items' => $this->msgraph_save_to_sent ?? true,
        ];
    }

    /** Czy Graph ma komplet danych (tenant inny niż „common”, aplikacja, sekret, skrzynka). */
    public function msGraphConfigured(): bool
    {
        $cfg = $this->msGraphConfig();

        return filled($cfg['tenant_id']) && filled($cfg['client_id']) && filled($cfg['client_secret']) && filled($cfg['sender']);
    }

    /**
     * Opis trybu, którym wychodzą powiadomienia z formularzy — ten sam co cała
     * poczta serwisu („Tryb wysyłki” w Ustawienia → Poczta, zwykle SMTP).
     * Formularze nie wybierają już osobno Microsoft Graph.
     */
    public function formsMailLabel(): string
    {
        $mode = $this->mail_transport ?: 'default';

        if ($mode === 'default') {
            return 'ustawienia serwera (.env): '.strtoupper((string) config('mail.default'));
        }

        return self::MAIL_TRANSPORTS[$mode] ?? 'domyślny tryb wysyłki';
    }

    /**
     * The brand palette ([color, dark, light]) for the given hex, falling back
     * to the site brand colour. Used to recolour a page for a target audience.
     */
    public function brandPalette(?string $hex = null): array
    {
        $base = ($hex && Color::isValid($hex)) ? $hex : $this->brand_color;

        // Fresh SiteSetting rows created via firstOrCreate() can return a null
        // brand_color on the in-memory model even though the column has a DB
        // default — fall back so colour maths never receives null.
        if (! Color::isValid($base)) {
            $base = '#1e6dff';
        }

        return [
            'color' => $base,
            'dark' => $this->shade($base, -0.25),
            'light' => $this->shade($base, 0.92),
        ];
    }

    /**
     * Named sub-brand colours (managed in Ustawienia → Kolory), cleaned to the
     * valid entries only: [{name, color}].
     */
    public function subBrands(): array
    {
        return collect($this->sub_brands ?? [])
            ->filter(fn ($s) => filled($s['name'] ?? null) && Color::isValid($s['color'] ?? ''))
            ->map(fn ($s) => ['name' => $s['name'], 'color' => $s['color']])
            ->values()
            ->all();
    }

    /**
     * Options for the "colour scheme" (audience) picker on projects/news: the
     * brand colour, the built-in NGO sub-brand, and every named sub-brand.
     * Sub-brands are keyed "sub:<name>" so audienceColor() can resolve them.
     */
    public function audienceOptions(): array
    {
        $options = ['brand' => 'Kolor marki (domyślny)'];

        // Dodatkowe kolory identyfikacji (2–4) — dostępne, gdy zdefiniowane.
        foreach ([2, 3, 4] as $n) {
            if (Color::isValid($this->{'brand_color_'.$n})) {
                $options['brand'.$n] = 'Kolor marki '.$n;
            }
        }

        $options['ngo'] = 'NGO';

        foreach ($this->subBrands() as $subBrand) {
            $options['sub:'.$subBrand['name']] = $subBrand['name'];
        }

        return $options;
    }

    /**
     * The effective brand colour for a target audience: the NGO colour for
     * "ngo", a named sub-brand for "sub:<name>", otherwise the brand colour.
     */
    public function audienceColor(?string $audience): string
    {
        if ($audience === 'ngo' && Color::isValid($this->ngo_color)) {
            return $this->ngo_color;
        }

        // Dodatkowe kolory marki: „brand2"/„brand3"/„brand4".
        if (in_array($audience, ['brand2', 'brand3', 'brand4'], true)) {
            $hex = $this->{'brand_color_'.substr($audience, 5)} ?? null;
            if (Color::isValid($hex)) {
                return $hex;
            }
        }

        if ($audience && str_starts_with($audience, 'sub:')) {
            $name = substr($audience, 4);
            foreach ($this->subBrands() as $subBrand) {
                if ($subBrand['name'] === $name) {
                    return $subBrand['color'];
                }
            }
        }

        // Świeże wiersze (firstOrCreate) mogą mieć null w brand_color mimo
        // domyślnej wartości kolumny — zwróć bezpieczny fallback, aby typ zwrotu
        // (string) był zawsze dotrzymany (por. brandPalette()).
        return Color::isValid($this->brand_color) ? $this->brand_color : '#1e6dff';
    }

    /**
     * WCAG 2.2 contrast ratio (1–21) of the brand color against white, used
     * wherever it appears as button/link text on a white background.
     */
    public function brandContrastWithWhite(): float
    {
        return $this->contrastRatio($this->audienceColor(null), '#ffffff');
    }

    public function brandMeetsMinimumContrast(): bool
    {
        return $this->brandContrastWithWhite() >= 4.5;
    }

    /**
     * True when nav links should be dark (black) instead of white.
     * Triggers when manually enabled OR when white text on brand bg falls
     * below WCAG AA for large bold text (3:1).
     */
    public function navDarkText(): bool
    {
        return $this->nav_dark_text
            || $this->contrastRatio($this->audienceColor(null), '#ffffff') < 3.0;
    }

    /**
     * Darken the given color, step by step, until it reaches the WCAG AA
     * minimum contrast (4.5:1) against white. Returns it unchanged if it
     * already passes, so a compliant color is never altered.
     */
    public function contrastSafeColor(string $hex): string
    {
        // „Nie poprawiaj kolorów do WCAG" — kolor zostaje dokładnie taki, jak ustawiony.
        if ($this->brand_skip_contrast) {
            return $hex;
        }

        for ($step = 0; $step <= 20; $step++) {
            $candidate = $step === 0 ? $hex : $this->shade($hex, -0.05 * $step);

            if ($this->contrastRatio($candidate, '#ffffff') >= 4.5) {
                return $candidate;
            }
        }

        return '#000000';
    }

    /**
     * Kolory bywają puste w starszych bazach — null traktujemy jak barwę bez
     * odczytu (luminancja 0), żeby brak koloru nie wywracał całej strony.
     */
    private function contrastRatio(?string $hexA, ?string $hexB): float
    {
        $luminanceA = $this->relativeLuminance($hexA);
        $luminanceB = $this->relativeLuminance($hexB);

        $lighter = max($luminanceA, $luminanceB);
        $darker = min($luminanceA, $luminanceB);

        return round(($lighter + 0.05) / ($darker + 0.05), 2);
    }

    private function relativeLuminance(?string $hex): float
    {
        $hex = ltrim((string) $hex, '#');

        if (strlen($hex) !== 6) {
            return 0;
        }

        [$r, $g, $b] = array_map(function ($part) {
            $channel = hexdec($part) / 255;

            return $channel <= 0.03928 ? $channel / 12.92 : (($channel + 0.055) / 1.055) ** 2.4;
        }, str_split($hex, 2));

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }

    /**
     * Mix a hex color towards black (negative $amount) or white (positive $amount).
     */
    private function shade(string $hex, float $amount): string
    {
        $hex = ltrim($hex, '#');

        if (strlen($hex) !== 6) {
            return '#'.$hex;
        }

        [$r, $g, $b] = array_map(fn ($part) => hexdec($part), str_split($hex, 2));
        $target = $amount < 0 ? 0 : 255;
        $ratio = abs($amount);

        $mix = fn ($channel) => (int) round($channel + ($target - $channel) * $ratio);

        return sprintf('#%02x%02x%02x', $mix($r), $mix($g), $mix($b));
    }
}
