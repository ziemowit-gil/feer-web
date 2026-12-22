<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Coordinator;
use App\Models\Event;
use App\Models\HeroSlide;
use App\Models\NavItem;
use App\Models\Page;
use App\Models\Partner;
use App\Models\Project;
use App\Models\SiteSetting;
use App\Modules\ModuleManager;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Modules\Ready4IT_Meetupy\Models\Meetup;

/**
 * Treść demo szablonu „ready4it”: teksty i dane z publicznej strony fundacjaready4it.pl (22.12.2026).
 * Zdjęcia i logotypy (pobrane ze strony fundacji za zgodą użytkownika) nie są w repozytorium: gdy pliki leżą w storage/app/import-ready4it, zostaną dołączone.
 * Nadchodzący termin jest przykładowy i tak podpisany.
 */
class Ready4itDemoSeeder extends Seeder
{
    /** Plik z storage/app/import-ready4it o podanej nazwie, z dowolnym rozszerzeniem graficznym. */
    private function file(string $name): ?string
    {
        return glob(storage_path('app/import-ready4it/'.$name.'.{png,jpg,webp}'), GLOB_BRACE)[0] ?? null;
    }

    private function attach($model, string $name, string $collection = 'image'): void
    {
        if ($path = $this->file($name)) {
            $model->clearMediaCollection($collection);
            $model->addMedia($path)->preservingOriginal()->toMediaCollection($collection);
        }
    }

    /** Włącza moduł Ready4IT Meetupy i dopina dane do obu spotkań NextGenIT. */
    private function meetups(Event $past, Event $next): void
    {
        $modules = app(ModuleManager::class);
        $manifest = $modules->get('ready4it_meetupy');
        if (! $manifest) {
            return;
        }
        if (! $modules->isActive('ready4it_meetupy')) {
            $modules->install($manifest);
            Artisan::call('migrate', ['--path' => $manifest->path('database', 'migrations'), '--realpath' => true, '--force' => true]);
            $modules->activate('ready4it_meetupy');
            app()->register($manifest->provider);
        }
        $project = Project::query()->where('slug', 'nextgenit')->value('id');

        Meetup::updateOrCreate(['event_id' => $past->id], ['project_id' => $project, 'edition' => 9, 'host_name' => 'PEGA', 'level' => 'all']);

        $meetup = Meetup::updateOrCreate(['event_id' => $next->id], [
            'project_id' => $project, 'edition' => 10, 'level' => 'all', 'signup_enabled' => true, 'seats' => 80, 'waitlist' => true,
            'directions' => 'Przykładowy opis: którym wejściem wejść i gdzie zgłosić się po identyfikator.',
            'to_bring' => 'Dobry humor i pytania do prelegentów.',
        ]);
        $meetup->talks()->delete();
        foreach ([
            ['kind' => 'networking', 'title' => 'Rejestracja i pierwsze rozmowy', 'starts_at' => '17:30'],
            ['kind' => 'talk', 'title' => 'Przykładowa prelekcja', 'starts_at' => '18:00', 'speaker' => 'Osoba prelegencka', 'speaker_role' => 'rola, firma', 'description' => 'Krótki opis tematu.'],
            ['kind' => 'break', 'title' => 'Przerwa', 'starts_at' => '18:45'],
            ['kind' => 'workshop', 'title' => 'Przykładowy warsztat', 'starts_at' => '19:00', 'room' => 'sala A'],
        ] as $i => $talk) {
            $meetup->talks()->create($talk + ['order' => $i]);
        }
    }

    public function run(): void
    {
        $site = SiteSetting::current();
        $site->forceFill([
            'site_name' => 'Fundacja Ready4IT',
            'site_name_genitive' => 'Fundacji Ready4IT',
            'tagline' => 'Łączymy uczniów i studentów z ludźmi, którzy pracują w IT.',
            'meta_description' => 'Fundacja Ready4IT pomaga uczniom i studentom wejść do branży IT: meetupy NextGenIT, AGILE pod Wawelem i konferencja AGILE przez Weekend.',
            'site_template' => 'ready4it',
            'brand_color' => '#b93e00',
            'contact_address' => 'ul. Tytusa Chałubińskiego 26a',
            'contact_city' => '30-698 Kraków',
            'contact_email' => 'info@fundacjaready4it.pl',
            'contact_phone' => null,
            'krs_number' => '0001196840',
            'nip_number' => '6793343151',
            'regon_number' => '542844468',
            'linkedin_url' => 'https://www.linkedin.com/company/nextgenit-krakow/',
            'instagram_url' => 'https://www.instagram.com/nextgenit.krk/',
            'facebook_url' => 'https://www.facebook.com/nextgenitkrk',
            'tiktok_url' => 'https://www.tiktok.com/@nextgenit48',
            'allow_indexing' => false,
        ])->save();
        $this->attach($site, 'logo', 'logo');

        // Strony FEER zakładane przez migracje CMS: zostają w panelu, ale nie są publiczne.
        Page::query()->whereIn('slug', ['strefa-wspolpracownika-feer', 'wspolpraca', 'dolacz', 'odplatna-dzialalnosc-pozytku-publicznego'])
            ->get()->each->update(['is_published' => false]);

        $page = fn (string $title, string $slug, string $content, array $extra = []) => Page::updateOrCreate(
            ['slug' => $slug],
            $extra + ['title' => $title, 'type' => 'standard', 'is_published' => true, 'content' => $content, 'site_id' => $site->id]
        );

        $page('O nas', 'o-nas', '<p>Wspieramy osoby, które wchodzą na ścieżkę kariery w IT, w tym uczniów szkół średnich i studentów.</p><ul><li>Pomagamy młodym osobom stawiać pierwsze kroki w karierze technologicznej.</li><li>Uczymy umiejętności technologicznych oraz zarządzania projektami, zespołami i produktami.</li><li>Tworzymy przestrzeń, w której młodzież spotyka się z profesjonalistami z branży technologicznej.</li></ul>');
        $page('Networking', 'networking', '<p>Gra networkingowa, która ułatwia pierwszą rozmowę na naszych spotkaniach.</p>');
        $join = $page('Dołącz do nas', 'dolacz-do-nas', '<p>Nasze spotkania tworzą ludzie. Wybierz rolę, która do Ciebie pasuje.</p>', [
            'meta_description' => 'Nasze spotkania tworzą ludzie. Wybierz rolę, która do Ciebie pasuje.',
        ]);
        $page('Zostań ambasadorem', 'zostan-ambasadorem', '<p>Pomóż nam rozwijać społeczność młodych pasjonatów technologii.</p><h2>Co robi ambasador?</h2><ul><li>Reprezentuje NextGenIT w szkole lub na uczelni.</li><li>Zaprasza znajomych na meetupy.</li><li>Promuje nasze wydarzenia i inicjatywy.</li><li>Udostępnia gotowe materiały w social mediach.</li></ul><h2>Co zyskujesz?</h2><ul><li>Kontakty z ludźmi z branży technologicznej.</li><li>Doświadczenie do CV i na LinkedIn.</li><li>Nowe umiejętności.</li></ul><p>Nie potrzebujesz doświadczenia ani dużej ilości czasu. Angażujesz się na miarę swoich możliwości.</p>', [
            'parent_id' => $join->id, 'order' => 1, 'meta_description' => 'Reprezentuj NextGenIT w swojej szkole lub na uczelni i zapraszaj znajomych na meetupy.',
        ]);
        $page('Zostań prelegentem', 'zostan-prelegentem', '<p>Podziel się wiedzą z uczniami, studentami i praktykami. Szukamy prelegentów i moderatorów na kolejne spotkania.</p>', [
            'parent_id' => $join->id, 'order' => 2, 'meta_description' => 'Opowiedz o swojej pracy, poprowadź warsztat albo moderuj rozmowę.',
        ]);
        foreach (['Standardy ochrony małoletnich' => 'standardy-ochrony-maloletnich', 'Polityka prywatności' => 'polityka-prywatnosci', 'Regulaminy wydarzeń' => 'regulaminy-wydarzen'] as $title => $slug) {
            $page($title, $slug, '<p>Wersja demo: treść dokumentu do uzupełnienia.</p>');
        }

        HeroSlide::query()->where('site_id', $site->id)->get()->each->delete();
        $slide = HeroSlide::create(['site_id' => $site->id, 'order' => 1, 'title' => 'Rozpocznij z nami swoją drogę w IT',
            'text' => 'Budujemy pomosty między młodymi talentami a technologicznym biznesem. Dajemy praktyczną wiedzę i kontakty, których często brakuje w szkolnych ławkach.',
            'button_label' => 'Zobacz projekty', 'button_url' => '#projekty', 'button2_label' => 'Najbliższe spotkania', 'button2_url' => '#wydarzenia',
            'image_alt' => 'Zespół Fundacji Ready4IT']);
        $this->attach($slide, 'hero');

        $category = Category::firstOrCreate(['slug' => 'projekty'], ['name' => 'Projekty']);
        foreach ([
            ['NextGenIT meetups', 'nextgenit', '#071c42', 'Krakowskie meetupy dla uczniów szkół średnich i studentów kierunków informatycznych. Praktyka, trendy z branży i ludzie, których warto poznać.',
                '<p>NextGenIT to społeczność i cykl krakowskich meetupów dla uczniów szkół średnich oraz studentów. Łączymy młodych pasjonatów technologii, którzy szukają pomysłu na wejście do świata IT i chcą poznać ludzi o podobnych zajawkach.</p><p>Spotkania to prelekcje i warsztaty prowadzone przez ekspertów, luźna atmosfera, autentyczne historie z projektów i czas na swobodny networking. Spotykamy się w biurach zaprzyjaźnionych firm technologicznych.</p>'],
            ['NextGenIT LIVE', 'nextgenit-live', '#d9d6ff', 'Meetupy NextGenIT online. Rozmowy z ekspertami, sesje Q&A i warsztaty w grupach, z dowolnego miejsca.',
                '<p>Cyfrowa odsłona meetupów NextGenIT dla uczniów i studentów IT. Stawiamy na bezpośredni dialog z ekspertami oraz interakcję: od sesji Q&amp;A po warsztaty w grupach.</p>'],
            ['AGILE pod Wawelem', 'agile-pod-wawelem', '#310784', 'Meetupy dla Scrum Masterów, Product Ownerów, managerów i wszystkich, którzy pracują zwinnie.',
                '<p>AGILE pod Wawelem to społeczność i cykl meetupów w Krakowie, który łączy ludzi pracujących ze zwinnymi metodami, od początkujących po doświadczonych praktyków.</p><p>Nasze spotkania to konkretne case studies, praktyczne wskazówki i otwarte dyskusje o tym, co działa, a co nie. Spotykamy się średnio co 3–4 tygodnie.</p>'],
            ['AGILE przez Weekend', 'agile-przez-weekend', '#ff6a1f', 'Dwudniowa konferencja ekipy APW: trzy części, dużo networkingu i jeszcze więcej merytoryki. Pierwsza edycja odbyła się w październiku 2025 roku.',
                '<p>AGILE przez Weekend to konferencja organizowana przez ekipę AGILE pod Wawelem. Dwa dni, trzy części, dużo networkingu. Pierwsza edycja odbyła się w październiku 2025 roku.</p>'],
        ] as $i => [$title, $slug, $color, $excerpt, $content]) {
            $project = Project::updateOrCreate(['slug' => $slug], ['site_id' => $site->id, 'category_id' => $category->id, 'title' => $title, 'excerpt' => $excerpt,
                'content' => $content, 'accent_color' => $color, 'is_published' => true, 'show_on_home' => true, 'is_completed' => false, 'order' => $i + 1]);
            $this->attach($project, $slug);
        }

        $pega = Event::updateOrCreate(['slug' => 'nextgenit-9-pega'], [
            'site_id' => $site->id, 'title' => 'NextGenIT #9 – PEGA', 'type' => 'warsztat', 'mode' => 'stacjonarnie', 'is_published' => true,
            'lead' => 'Chcesz ogarnąć finanse i swoją ścieżkę zawodową? Zobaczyć, jak ugryźć temat pierwszej pracy i własnej firmy? Wpadaj na wieczór pełen warsztatów.',
            'description' => <<<'MD'
                ## Co na Was czeka?

                Tym razem bierzemy na warsztat przedsiębiorczość oraz innowacje. Przygotowaliśmy aż 9 warsztatów.

                Skupimy się na tematach biznesowo-prawnych, które dotyczą każdego na progu kariery. Sprawdzimy, jak przełożyć pomysł na realny projekt technologiczny, przeanalizujemy zalety i wady różnych umów w IT i opowiemy o prowadzeniu własnej firmy.

                ## Warsztaty

                ### Error 404: Plan not found. Jak ogarnąć zmianę i niepewność?

                Dlaczego zmiana nas stresuje i co dzieje się wtedy w mózgu. Poznasz prosty sposób podejmowania decyzji, gdy brakuje informacji.

                ### Czy AI zabierze Ci pracę?

                Sprawdzamy, co AI faktycznie zmienia w biznesie i na rynku pracy, a co jest tylko dobrym demem.

                ### Chmura i jej bezpieczeństwo od podstaw

                Czym jest chmura (IaaS, PaaS, SaaS) i na czym polega bezpieczeństwo informacji. Omówimy typowe źródła incydentów i kolejne warstwy zabezpieczeń.

                ---

                Zadanie publiczne współfinansowane ze środków Miasta Krakowa: [krakow.pl](https://www.krakow.pl), [ngo.krakow.pl](https://ngo.krakow.pl/)
                MD,
            'starts_at' => '2026-12-01 17:30', 'ends_at' => '2026-12-01 21:30', 'location' => 'Biuro PEGA, ul. Puszkarska 7H, Kraków',
            'price_info' => 'Bezpłatnie, wymagana rejestracja', 'registration_cta_label' => 'Zapisz się', 'contact_email' => 'info@fundacjaready4it.pl',
        ]);
        $this->attach($pega, 'nextgenit-9', 'cover');
        $pega->faqs()->delete();
        $pega->faqs()->create(['question' => 'Czy obowiązuje dress code?', 'answer' => 'Nie. Przyjdź tak, jak czujesz się komfortowo. To meetup, nie gala.', 'order' => 1]);

        $next = Event::updateOrCreate(['slug' => 'nextgenit-przykladowy-termin'], [
            'site_id' => $site->id, 'title' => 'NextGenIT #10 (przykładowy termin)', 'type' => 'wydarzenie', 'mode' => 'stacjonarnie', 'is_published' => true,
            'lead' => 'Wpis demonstracyjny: pokazuje, jak wygląda nadchodzące spotkanie. Data i miejsce nie są prawdziwe.',
            'description' => 'Tu znajdzie się program spotkania.',
            'starts_at' => now()->addWeeks(5)->startOfWeek()->addDay()->setTime(17, 30), 'ends_at' => now()->addWeeks(5)->startOfWeek()->addDay()->setTime(20, 30),
            'location' => 'Kraków, miejsce podamy wkrótce', 'price_info' => 'Bezpłatnie', 'registration_cta_label' => 'Zapisz się', 'contact_email' => 'info@fundacjaready4it.pl',
        ]);

        $this->meetups($pega, $next);

        Partner::query()->where('site_id', $site->id)->get()->each->delete();
        foreach ([
            'relativity' => 'Relativity', 'grand-parade' => 'Grand Parade', 'zendesk' => 'Zendesk', 'aon' => 'Aon', 'krakow' => 'Miasto Kraków',
            'zsl' => 'Zespół Szkół Łączności w Krakowie', 'xxxi-lo' => 'XXXI LO w Krakowie', 'start-your-future' => 'Start Your Future', 'zse1' => 'Zespół Szkół Elektrycznych nr 1 w Krakowie',
        ] as $file => $name) {
            $partner = Partner::create(['site_id' => $site->id, 'name' => $name, 'order' => Partner::query()->count() + 1]);
            $this->attach($partner, 'partner-'.$file, 'logo');
        }

        $person = $page('Urszula Zemlińska-Sikora', 'urszula-zemlinska-sikora', '', ['type' => 'about_person', 'person_role' => 'Prezes Ready4IT', 'person_email' => 'urszula@fundacjaready4it.pl']);
        if ($photo = $this->file('prezes')) {
            $target = 'ready4it/'.basename($photo);
            Storage::disk('public')->put($target, file_get_contents($photo));
            $person->update(['content_image' => '/storage/'.$target, 'content_image_alt' => 'Urszula Zemlińska-Sikora']);
        }
        Coordinator::updateOrCreate(['email' => 'urszula@fundacjaready4it.pl'], ['site_id' => $site->id, 'name' => 'Urszula Zemlińska-Sikora', 'person_page_id' => $person->id, 'order' => 1]);

        if (class_exists(\Modules\Newsletter\Models\NewsletterForm::class) && \Illuminate\Support\Facades\Schema::hasTable('newsletter_forms')) {
            \Modules\Newsletter\Models\NewsletterForm::defaultFor($site->id)?->update([
                'name' => 'Newsletter NextGenIT', 'eyebrow' => null, 'heading' => 'Dowiedz się o meetupie pierwszy',
                'lead' => 'Napiszemy, gdy ogłosimy kolejne spotkanie i ruszą zapisy.', 'benefits' => [], 'faq' => [],
                'ask_name' => false, 'show_topics' => false, 'button_label' => 'Zapisz się',
                'consent_text' => 'Chcę otrzymywać newsletter Fundacji Ready4IT z informacjami o kolejnych meetupach i inicjatywach. Zgodę mogę wycofać w każdej chwili.',
            ]);
        }

        NavItem::query()->where('site_id', $site->id)->whereIn('location', ['main', 'footer'])->delete();
        $nav = fn (string $label, string $url, int $order, array $extra = []) => NavItem::create($extra + ['site_id' => $site->id, 'label' => $label, 'url' => $url, 'type' => 'link', 'location' => 'main', 'is_active' => true, 'order' => $order]);
        $projects = $nav('Projekty', '/dzialania', 1, ['type' => 'dropdown']);
        foreach (['NextGenIT meetups' => 'nextgenit', 'NextGenIT LIVE' => 'nextgenit-live', 'AGILE pod Wawelem' => 'agile-pod-wawelem', 'AGILE przez Weekend' => 'agile-przez-weekend'] as $label => $slug) {
            $nav($label, '/dzialania/'.$slug, 1, ['parent_id' => $projects->id]);
        }
        $nav('Wydarzenia', '/wydarzenia', 2);
        $nav('Networking', '/networking', 3);
        $joinNav = $nav('Dołącz do nas', '/dolacz-do-nas', 4, ['type' => 'dropdown']);
        $nav('Zostań ambasadorem', '/zostan-ambasadorem', 1, ['parent_id' => $joinNav->id]);
        $nav('Zostań prelegentem', '/zostan-prelegentem', 2, ['parent_id' => $joinNav->id]);
        $nav('O nas', '/o-nas', 5);
        $nav('Kontakt', '/kontakt', 6);
        foreach (['Standardy ochrony małoletnich' => '/standardy-ochrony-maloletnich', 'Polityka prywatności' => '/polityka-prywatnosci', 'Regulaminy wydarzeń' => '/regulaminy-wydarzen'] as $label => $url) {
            $nav($label, $url, 1, ['location' => 'footer']);
        }

        $this->call(Ready4itTeamSeeder::class);
    }
}
