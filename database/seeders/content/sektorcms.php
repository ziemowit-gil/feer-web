<?php

/** Teksty działania „SektorCMS” dla SektorCmsSeeder: końcówka adresu podstrony => HTML. */
return [
    'dzialanie' => <<<'HTML'
<p><img src="/img/sektorcms/sektorcms-logo.svg" alt="SektorCMS: CMS dla organizacji pozarządowych, made by FEER" width="520"></p>
<p><strong>SektorCMS to system do stron internetowych stworzony dla organizacji pozarządowych, z dostępnością w standardzie.</strong> Piszemy go w Fundacji FEER od maja 2026 roku. Działa na nim strona, którą właśnie czytasz.</p>
<p><strong>To pilotaż produktu.</strong> Nadal rozwijamy system, więc część funkcji może się jeszcze zmienić.</p>
<p>Więcej opowiadamy na osobnej stronie, <a href="https://sektorcms.feer.org.pl">sektorcms.feer.org.pl</a>: w czym SektorCMS pomaga organizacji, jak wygląda od środka i która wersja wam wystarczy. Możesz się tam też zapisać na wersję finalną.</p>
HTML,

    'o-cms' => <<<'HTML'
<p><strong>SektorCMS to system do stron internetowych, który ma dostępność w standardzie i powstał dla organizacji pozarządowych.</strong> Piszemy go w Fundacji FEER od maja 2026 roku i prowadzimy na nim własne strony.</p>
<h2>Dostępność w standardzie</h2>
<p>Szablony i panel projektujemy pod WCAG 2.2 na poziomie AA. Stronę obsłużysz klawiaturą, a kolory system koryguje tak, żeby tekst był czytelny. Dostajesz to w każdej wersji, bez wtyczek i dopłat.</p>
<p>Dostępną stronę łatwo potem popsuć, wystarczy wrzucić zdjęcie bez opisu. Edytor to wychwyci, tak samo jak nagłówki w złej kolejności i link „kliknij tutaj”.</p>
<h2>Stworzony dla NGO</h2>
<p>Zwykły CMS daje wpis i podstronę, a resztę trzeba dorobić. Fundacja tymczasem ogłasza nabory, zbiera oferty, publikuje sprawozdania, prowadzi zbiórki i szuka wolontariuszy. W SektorCMS wszystko to ma gotowy typ strony albo moduł.</p>
<h2>Na co odpowiada</h2>
<table>
<caption>Sytuacje z życia organizacji i to, co znajdziecie na nie w SektorCMS</caption>
<thead><tr><th scope="col">Sytuacja</th><th scope="col">Co jest w systemie</th></tr></thead>
<tbody>
<tr><th scope="row">Stronę prowadzi ktoś między innymi obowiązkami</th><td>Panel jest po polsku, a stronę składa się z gotowych bloków. Nie trzeba znać HTML-a.</td></tr>
<tr><th scope="row">Strona ma być dostępna dla wszystkich</th><td>Edytor sprawdza nagłówki, opisy zdjęć i linki. Jest pasek dostępności, wersje łatwe do czytania i deklaracja dostępności.</td></tr>
<tr><th scope="row">Ruszył projekt i trzeba ogłosić nabór</th><td>Na stronie naboru są termin, kryteria, liczba miejsc i zgłoszenie. Po terminie strona sama pokazuje, że nabór się skończył.</td></tr>
<tr><th scope="row">Projekt ma dofinansowanie z UE</th><td>Są gotowe bloki ze znakami UE, danymi projektu i harmonogramem oraz strona zapytania ofertowego.</td></tr>
<tr><th scope="row">Trzeba publikować dokumenty i sprawozdania</th><td>BIP ma działy i rejestr zmian, a sprawozdania układają się w tabelę według lat.</td></tr>
<tr><th scope="row">Szukamy pieniędzy na działania</th><td>Darowizny online, kampanie z paskiem postępu i dane do przelewu są w jednym miejscu.</td></tr>
<tr><th scope="row">Szukamy ludzi</th><td>Ogłoszenia dla wolontariuszy i oferty pracy mają termin, po którym same trafiają do zakończonych.</td></tr>
<tr><th scope="row">Chcemy mieć stały kontakt z odbiorcami</th><td>Newsletter ma zapis z potwierdzeniem i rejestr zgód, a formularze układasz bez programisty.</td></tr>
<tr><th scope="row">Teksty pisze kilka osób</th><td>Każdy ma swoją rolę, teksty można zatwierdzać, a do starszej wersji da się wrócić.</td></tr>
<tr><th scope="row">Mamy oddziały albo ośrodki</th><td>Kilka witryn prowadzicie z jednego panelu. Każda ma własną treść i kolory.</td></tr>
</tbody>
</table>
<p>Część tych funkcji jest tylko w wersji Pro. Sprawdzisz to na stronie <a href="/sektorcms-wersje">Wersje Free i Pro</a>.</p>
<h2>Skąd się wziął</h2>
<p>To nasza odpowiedź na WordPressa. Strona organizacji obrasta tam wtyczkami, a jedna aktualizacja potrafi wyłączyć jej połowę. Motywów jest mnóstwo, ale mało który ma oznaczenie „accessibility ready” i trzyma się WCAG. Pracujemy z osobami z niepełnosprawnościami. Strona, której nie da się obsłużyć klawiaturą, jest dla nas zepsuta.</p>
<h2>Pilotaż produktu</h2>
<p>SektorCMS to pilotażowy projekt Fundacji FEER. Dziś działa wersja 1.14. Każdą nowość najpierw sprawdza nasza redakcja, a przy okazji oddajemy system innym organizacjom.</p>
<p>Treści wyeksportujesz w każdej wersji i w każdej chwili przeniesiesz gdzie indziej.</p>
<p><a href="https://sektorcms-demo.feer.org.pl">Obejrzyj demo</a> albo <a href="https://sektorcms.feer.org.pl/#zapis">zapisz się na wersję finalną</a>.</p>
HTML,

    'funkcjonalnosci' => <<<'HTML'
<p>To funkcje wersji 1.14 z grudnia 2026 roku. Szczegóły i zrzuty ekranu są na podstronach.</p>
<ul>
<li><a href="/sektorcms-funkcje-strony">Strony i struktura</a>: ponad 40 typów stron, w tym nabór do projektu, zapytanie ofertowe i cennik.</li>
<li><a href="/sektorcms-funkcje-edytory">Edytory i redakcja</a>: edytor blokowy, import z Worda, historia zmian, biblioteka plików.</li>
<li><a href="/sektorcms-funkcje-zespol">Praca zespołowa i bezpieczeństwo</a>: role, zatwierdzanie tekstów, zadania, logowanie dwuetapowe.</li>
<li><a href="/sektorcms-funkcje-aktualnosci">Aktualności</a>: wpisy, komunikaty z datą ważności, publikacje z plikiem do pobrania.</li>
<li><a href="/sektorcms-funkcje-moduly">Moduły</a>: BIP, newsletter, darowizny, sklep, szkolenia z zapisami, wolontariat.</li>
<li><a href="/sektorcms-funkcje-dostepnosc">Dostępność</a>: raport z automatyczną poprawą, teksty łatwe do czytania, deklaracja dostępności.</li>
<li><a href="/sektorcms-funkcje-wyglad">Wygląd i nawigacja</a>: szablon, menu, strona główna z sekcjami, wiele witryn w jednej instalacji.</li>
<li><a href="/sektorcms-funkcje-integracje">Integracje i zaplecze</a>: płatności, Microsoft 365, statystyki, kopie zapasowe.</li>
</ul>
<p>Część funkcji jest tylko w wersji Pro. Porównanie znajdziesz na stronie <a href="/sektorcms-wersje">Wersje Free i Pro</a>.</p>
HTML,

    'wersje' => <<<'HTML'
<p>Wersja <strong>Free</strong> jest bezpłatna i do prowadzenia strony wystarcza: są w niej podstrony, aktualności, działania, wydarzenia i kontakt. Działa bez klucza licencji.</p>
<p>Wersję <strong>Pro</strong> kupujesz u nas w rocznej subskrypcji, razem z aktualizacjami. Przyda się, gdy organizacja zbiera pieniądze online, wysyła newsletter, prowadzi BIP albo ma kilka witryn.</p>
[sektorcms-porownanie]
<p>W wersji Free wybierasz jeden z dwóch podstawowych szablonów, w Pro ze wszystkich.</p>
<h2>Co można dokupić osobno</h2>
<ul>
<li>Moduł Darowizny i zbiórki z osobną licencją, w planie basic (jedna bramka płatności) albo pro (kilka bramek i wpłaty cykliczne).</li>
<li>Szablon premium dopasowany do organizacji.</li>
<li>Utrzymanie strony na naszym serwerze.</li>
<li>Stała opieka techniczna z drobnymi zmianami.</li>
</ul>
<h2>Co się stanie, gdy subskrypcja wygaśnie</h2>
<p>Strona działa dalej. Odwiedzający nadal widzą treści z modułów Pro, a redakcja może je przeglądać w panelu. Do odnowienia nie dodasz tam jednak nowych wpisów, nie wyślesz newslettera i nie przyjmiesz płatności.</p>
<p>Cena zależy od modułów i od tego, gdzie ma stać strona. Napisz nam o tym w <a href="/sektorcms-zamowienie">formularzu zamówienia</a>, a podamy kwotę.</p>
HTML,

    'wdrozenie' => <<<'HTML'
<h2>U nas na serwerze</h2>
<p>SektorCMS działa wtedy jak typowa usługa SaaS. Dostajecie adres i konto do panelu, a my pilnujemy serwera, certyfikatu HTTPS, kopii zapasowych i aktualizacji. To dobre wyjście, jeśli nie macie informatyka.</p>
<h2>Na waszym serwerze</h2>
<p>Instalujemy system na hostingu organizacji i dostarczamy aktualizacje. Baza i pliki są u was. Wystarczy zwykły hosting współdzielony, jeśli spełnia wymagania poniżej.</p>
<h2>Jak wygląda wdrożenie</h2>
<ol>
<li>Wypełniasz <a href="/sektorcms-zamowienie">formularz</a>, a my odzywamy się w ciągu 3 dni roboczych.</li>
<li>Ustalamy wersję, moduły i miejsce, w którym stanie strona.</li>
<li>Dobieramy szablon graficzny, zazwyczaj indywidualnie.</li>
<li>Jeśli macie już stronę, pomagamy przenieść treści.</li>
</ol>
<h2>Wymagania serwera</h2>
<ul>
<li>PHP 8.4 lub nowszy z rozszerzeniami PDO, OpenSSL, Mbstring, Tokenizer, XML, Fileinfo oraz GD albo Imagick,</li>
<li>baza MySQL, MariaDB albo SQLite,</li>
<li>zadanie cron uruchamiane co minutę,</li>
<li>certyfikat HTTPS.</li>
</ul>
<p>Instalator w przeglądarce sprawdza serwer, zakłada bazę i konto administratora.</p>
<h2>Czego potrzebuje redakcja</h2>
<p>Aktualnej przeglądarki: Chrome, Edge, Firefox albo Safari. Na komputerze nie trzeba niczego instalować.</p>
HTML,

    'demo' => <<<'HTML'
<p>W demo prowadzimy stronę zmyślonej Fundacji Przykładowej. Możesz obejrzeć ją oczami odwiedzającego i wejść do panelu redakcji. Konto ani hasło nie są potrzebne.</p>
<ul>
<li><a href="https://sektorcms-demo.feer.org.pl">Strona Fundacji Przykładowej</a></li>
<li><a href="https://sektorcms-demo.feer.org.pl/demo-panel">Panel redakcji</a></li>
</ul>
<h2>Co warto sprawdzić</h2>
<ul>
<li>Otwórz w panelu „Strony” i wejdź w edycję dowolnej strony. Dodaj blok, przesuń go, zmień tekst.</li>
<li>Otwórz raport „Dostępność treści”. W dwóch aktualnościach celowo zostawiliśmy błędy.</li>
<li>Na stronie obejrzyj „Przykłady stron”: jest tam nabór do projektu, zapytanie ofertowe, cennik i słownik pojęć.</li>
</ul>
<p>Zapis jest w demo wyłączony, więc niczego nie zepsujesz. Wchodzisz jako redaktor, dlatego ustawienia i konta użytkowników są ukryte. Pokażemy je na spotkaniu online: <a href="/sektorcms-zamowienie">napisz do nas</a>.</p>
HTML,

    'zamowienie' => <<<'HTML'
<p>Napisz, jakiej strony potrzebuje twoja organizacja. Odezwiemy się w ciągu 3 dni roboczych i ustalimy wersję, moduły, szablon i miejsce, w którym stanie strona. Wysłanie formularza do niczego nie zobowiązuje.</p>
[formularz:zamowienie-sektorcms]
HTML,

    'funkcje-strony' => <<<'HTML'
<p>Strony układają się w drzewo. Przeciągasz je myszą albo przestawiasz z klawiatury. Nową stronę zakładasz na jednym ekranie: podajesz tytuł, rodzaj, miejsce w menu i układ startowy.</p>
<h2>Typy stron</h2>
<p>Jest ich ponad 40. Typ podpowiada, co wpisać, i sam układa treść na stronie.</p>
<ul>
<li>Projekty: rekrutacja ze statusem naboru i terminem, zapytanie ofertowe z kryteriami i wynikiem, studium przypadku.</li>
<li>Organizacja: „O organizacji” z sekcjami do wyboru, zespół, oś czasu, partnerzy, sprawozdania roczne, książka telefoniczna.</li>
<li>Wiedza: poradnik krok po kroku, słownik pojęć, FAQ, dokumenty, regulamin z datą obowiązywania.</li>
<li>Oferta: usługa, cennik, katalog szkoleń, strona szkolenia i trenera, harmonogram zajęć.</li>
<li>Zbiórki i zapisy: strona kampanii bez menu, strona z formularzem.</li>
</ul>
<h2>Układ i nawigacja</h2>
<ul>
<li>7 układów strony, od standardowego po stronę docelową bez nagłówka i stopki.</li>
<li>Podstrony pokażesz na 6 sposobów, między innymi jako drzewo z boku, zakładki, akordeon albo kafelki.</li>
</ul>
<h2>Kto i kiedy widzi stronę</h2>
<ul>
<li>Strona może być publiczna, chroniona hasłem albo widoczna tylko dla zalogowanych lub wybranych grup.</li>
<li>Ustawiasz, kiedy treść ma się pojawić i kiedy zniknąć. Po terminie trafia do archiwum albo zostaje z dopiskiem, że jest nieaktualna.</li>
<li>Zmiany w opublikowanej stronie możesz przygotować w wersji roboczej i pokazać komuś przed publikacją.</li>
</ul>
<h2>Mniej przepisywania</h2>
<ul>
<li>Dział z podstronami, galerią i załącznikami kopiujesz jednym przyciskiem. Przydaje się przy kolejnej edycji projektu.</li>
<li>Układ strony zapiszesz jako szablon i użyjesz go przy następnych.</li>
<li>System przypomina e-mailem o końcu naboru i o brakującym wyniku zapytania ofertowego.</li>
</ul>
HTML,

    'funkcje-edytory' => <<<'HTML'
<h2>Edytor blokowy</h2>
<p>Stronę składasz z bloków i od razu widzisz, jak wyjdzie. Wygląd bloków pochodzi z szablonu, więc układ się nie rozjedzie.</p>
<ul>
<li>Podstawowe: tekst, nagłówki, listy, zdjęcia, galeria, tabela, kolumny, przyciski, plik, film z YouTube’a lub Vimeo.</li>
<li>Do projektów: harmonogram ze stanem liczonym z dat i zestawienie znaków UE z danymi projektu.</li>
<li>Do informowania: FAQ, cennik, tabela porównawcza, ramka informacyjna, cytat z autorem, kroki, liczby.</li>
<li>Z modułów: formularz, lista naborów, zapytania ofertowe, klauzule RODO.</li>
</ul>
<p>Kto woli zwykłe pole tekstowe, ma też edytor klasyczny.</p>
<h2>Teksty z Worda i pomoc w pisaniu</h2>
<ul>
<li>Import pliku DOCX zachowuje nagłówki, listy, tabele i zdjęcia.</li>
<li>Przegląd jakości tekstów wskazuje slogany, słowa reklamowe i niewypełnione fragmenty szablonów.</li>
<li>Asystent AI upraszcza język, skraca tekst i proponuje tytuły. Jest domyślnie wyłączony i wymaga własnego klucza Anthropic. Tekst trafia wtedy do tej firmy, więc nie wklejaj do niego danych osobowych.</li>
</ul>
<h2>Gdy coś pójdzie nie tak</h2>
<ul>
<li>Historia zmian pokazuje różnice między wersjami i pozwala wrócić do starszej.</li>
<li>System ostrzega, gdy ktoś inny edytuje tę samą stronę.</li>
<li>Usunięte treści czekają w koszu.</li>
</ul>
<h2>Biblioteka plików</h2>
<ul>
<li>Foldery, wyszukiwarka i licznik użyć każdego pliku na stronie.</li>
<li>Lista zdjęć bez opisu alternatywnego, które uzupełniasz na miejscu.</li>
<li>Sprawdzanie dostępności dokumentów i porządki w nieużywanych plikach.</li>
<li>Zdjęcia z serwisu Unsplash z podpisem autora.</li>
</ul>
HTML,

    'funkcje-zespol' => <<<'HTML'
<h2>Role</h2>
<p>Koordynator widzi szkolenia i wolontariat, redaktor BIP tylko BIP, a redaktor newslettera swoje kampanie. Są też role edytora, samodzielnego edytora i administratora. Jeśli to za mało, tworzysz grupę i wybierasz jej moduły albo gałęzie drzewa stron.</p>
<h2>Zatwierdzanie tekstów</h2>
<p>Osoba bez prawa publikacji wysyła tekst do zatwierdzenia. Akceptujący publikuje go albo odsyła z powodem, a autor dostaje powiadomienie. Gdy tekst czeka za długo, system o nim przypomni.</p>
<h2>Organizacja pracy</h2>
<ul>
<li>Zadania z terminem, priorytetem i osobą odpowiedzialną.</li>
<li>Kalendarz z aktualnościami i wydarzeniami.</li>
<li>Przegląd treści, których nikt nie sprawdzał od 6, 12 albo 24 miesięcy.</li>
<li>Dziennik zdarzeń: kto i kiedy coś zmienił.</li>
</ul>
<h2>Bezpieczeństwo</h2>
<ul>
<li>Logowanie dwuetapowe aplikacją albo kluczem YubiKey. Dla administratorów można je wymusić.</li>
<li>Klucze dostępu (passkeys), logowanie przez Microsoft 365, Google albo własny system logowania jednokrotnego.</li>
<li>Potwierdzanie wrażliwych operacji hasłem.</li>
</ul>
HTML,

    'funkcje-aktualnosci' => <<<'HTML'
<h2>Rodzaje wpisów</h2>
<ul>
<li>Zwykły wpis, na przykład relacja albo zaproszenie.</li>
<li>Komunikat z datą ważności, po której sam trafia do archiwum.</li>
<li>Publikacja: okładka, autorzy, ISBN, plik do pobrania i materiały dodatkowe.</li>
<li>Test narzędzia z plusami, minusami i oceną zgodności z WCAG 2.2 AA.</li>
</ul>
<h2>Prowadzenie aktualności</h2>
<ul>
<li>Ważny wpis przypinasz na górze listy albo wyróżniasz. Możesz go też dodać do slidera.</li>
<li>Pliki do pobrania dodajesz wprost w edytorze, kilka naraz.</li>
<li>Wpis połączony z działaniem pokazuje się też na jego stronie.</li>
<li>System ostrzega, gdy podobny tytuł już istnieje.</li>
<li>Odbiorcy mogą śledzić wpisy przez RSS, także z jednej kategorii.</li>
</ul>
HTML,

    'funkcje-moduly' => <<<'HTML'
<p>Włączasz tylko te moduły, z których korzystasz. Wyłączony znika z panelu i ze strony.</p>
<h2>Pieniądze</h2>
<ul>
<li>Darowizny przez Przelewy24, dane do przelewu, lista wpłat z eksportem i podziękowania.</li>
<li>Kampanie zbiórek z celem i paskiem postępu.</li>
<li>Sklep z materiałami: koszyk, kody rabatowe i plik wysyłany po opłaceniu.</li>
<li>Moduł Darowizny i zbiórki z osobną licencją: PayU, Tpay z BLIK-iem, wpłaty cykliczne i potwierdzenia PDF.</li>
</ul>
<h2>Ludzie</h2>
<ul>
<li>Szkolenia i wydarzenia z terminami, limitem miejsc, listą rezerwową i zapisami.</li>
<li>Oferty wolontariatu i pracy z terminem, po którym same trafiają do zakończonych.</li>
<li>Zgłoszenia współpracy i wiadomości z formularza kontaktowego w skrzynkach w panelu.</li>
</ul>
<h2>Komunikacja</h2>
<ul>
<li>Newsletter: zapis z potwierdzeniem, rejestr zgód, listy, edytor wiadomości, testy tematu i statystyki. Oprócz e-maili także powiadomienia w przeglądarce i SMS.</li>
<li>Kreator formularzy z 20 typami pól. Po wpisaniu numeru KRS formularz sam uzupełnia dane organizacji.</li>
<li>Ankiety, podcasty, FAQ, banery i mapa pomocy.</li>
</ul>
<h2>Przejrzystość</h2>
<ul>
<li>BIP z działami, rejestrem zmian, wyszukiwarką i własnym menu. Może też działać jako osobna witryna.</li>
<li>Sprawozdania merytoryczne i finansowe w tabeli według lat.</li>
</ul>
HTML,

    'funkcje-dostepnosc' => <<<'HTML'
<p>SektorCMS projektujemy pod WCAG 2.2 na poziomie AA. O dostępności decyduje też treść, dlatego system pomaga ją dobrze przygotować.</p>
<h2>Dla redakcji</h2>
<ul>
<li>Edytor na bieżąco sprawdza kolejność nagłówków, opisy zdjęć, teksty linków i tabele.</li>
<li>Raport pokazuje problemy w całym serwisie. Te, które nie wymagają decyzji człowieka, poprawia jednym przyciskiem, a każda poprawka zostaje w historii zmian.</li>
<li>Skaner WCAG sprawdza gotowe strony, a osobne narzędzie szuka martwych linków.</li>
<li>Kolory wybrane w ustawieniach system koryguje tak, żeby kontrast tekstu wynosił co najmniej 4,5:1.</li>
</ul>
<h2>Dla odwiedzających</h2>
<ul>
<li>Pasek dostępności: wielkość liter, odstępy, wysoki kontrast, tryb czarno-żółty, wyłączenie animacji.</li>
<li>Przycisk „Posłuchaj”, który czyta treść strony.</li>
<li>Wersje łatwe do czytania (ETR) stron i aktualności.</li>
<li>Film z tłumaczeniem na polski język migowy na stronach i przy aktualnościach.</li>
</ul>
<h2>Obowiązki ustawowe</h2>
<p>Deklarację dostępności wypełniasz w ustawieniach. Zgłoszenia barier trafiają do osobnej skrzynki w panelu.</p>
<p>Automat nie wykryje wszystkiego. Przed ważną publikacją warto poprosić o sprawdzenie osobę, która na co dzień używa czytnika ekranu.</p>
HTML,

    'funkcje-wyglad' => <<<'HTML'
<h2>Szablon graficzny</h2>
<p>Szablon zazwyczaj dobieramy indywidualnie, do logo, kolorów i zdjęć organizacji. Można też zacząć od gotowego: mamy układy dla fundacji, federacji, urzędów, platformy szkoleniowej i podcastu.</p>
<h2>Strona główna i menu</h2>
<ul>
<li>Sekcje strony głównej włączasz i układasz w dowolnej kolejności: slider, aktualności, szybkie akcje, galeria, partnerzy.</li>
<li>Menu główne i stopkę edytujesz w panelu, z podglądem. W większych serwisach przyda się mega menu z kolumnami i zdjęciem.</li>
<li>Ikonę strony widoczną w karcie przeglądarki i na telefonie wgrywasz jednym plikiem.</li>
</ul>
<h2>Kilka witryn w jednej instalacji</h2>
<p>Federacja albo organizacja z ośrodkami może prowadzić wszystkie witryny w jednym panelu. Każda ma własną treść, kolory i domenę.</p>
<h2>Wyszukiwarki i media społecznościowe</h2>
<ul>
<li>Tytuł i opis dla wyszukiwarek z podglądem wyniku.</li>
<li>Mapa strony, dane strukturalne i przekierowania ze starych adresów, także z pliku CSV.</li>
<li>Profile na Facebooku, Instagramie, LinkedInie, YouTubie, TikToku i Mastodonie.</li>
</ul>
HTML,

    'funkcje-integracje' => <<<'HTML'
<h2>Z czym się łączy</h2>
<ul>
<li>Płatności: Przelewy24.</li>
<li>Poczta: zwykły serwer SMTP albo Microsoft 365.</li>
<li>Newsletter: synchronizacja z systemem Mautic oraz import odbiorców z MailerLite i GetResponse.</li>
<li>Statystyki: Matomo w trybie bez cookies, Google Analytics albo Microsoft Clarity.</li>
<li>Czat na stronie: Chatwoot.</li>
<li>Asystenci AI przez serwer MCP. Mogą czytać treści i tworzyć szkice, a publikuje zawsze człowiek w panelu.</li>
</ul>
<h2>Utrzymanie</h2>
<ul>
<li>Kopie zapasowe bazy i plików robią się według harmonogramu. System może wysyłać je na drugi serwer przez FTP lub SFTP, a przywrócisz je z panelu.</li>
<li>Ekran kondycji serwisu: baza, dysk, kolejka zadań i połączenia.</li>
<li>Pamięć podręczna stron, która czyści się sama po zmianie treści.</li>
<li>Strona przerwy technicznej z odliczaniem na czas aktualizacji.</li>
</ul>
<h2>Przenoszenie treści</h2>
<p>Treści eksportujesz i importujesz paczką ZIP. Tak przeniesiesz je z naszego serwera na własny.</p>
HTML,
];
