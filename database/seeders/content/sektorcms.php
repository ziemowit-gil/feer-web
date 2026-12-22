<?php

/** Teksty działania „SektorCMS” dla SektorCmsSeeder: końcówka adresu podstrony => HTML. */
return [
    'dzialanie' => <<<'HTML'
<p><img src="/img/sektorcms/sektorcms-logo.svg" alt="SektorCMS: CMS dla organizacji pozarządowych, made by FEER" width="520"></p>
<p><strong>Strona feer.org.pl, którą właśnie czytasz, działa na SektorCMS.</strong> Ten system do stron organizacji pozarządowych piszemy sami od maja 2026 roku i sami go używamy. To nasza odpowiedź na WordPressa, który przez liczbę wtyczek mocno rozmija się z dostępnością.</p>
<p>Aktualność, nabór do projektu, sprawozdanie i zbiórkę prowadzisz w jednym panelu po polsku. Wersja Free jest bezpłatna. Wersję Pro z newsletterem, darowiznami online i BIP kupisz u nas w subskrypcji, razem z aktualizacjami.</p>
<p>Stronę możemy trzymać na naszym serwerze albo zainstalować na Waszym.</p>
<p><a href="https://sektorcms-demo.feer.org.pl">Zajrzyj do dema</a> albo od razu <a href="/sektorcms-zamowienie">napisz, jakiej strony potrzebujecie</a>.</p>
HTML,

    'o-cms' => <<<'HTML'
<h2>Skąd się wziął</h2>
<p>Wiele organizacji pozarządowych ma stronę na WordPressie. Z czasem przybywa na niej wtyczek: osobna do formularzy, osobna do darowizn, kolejna do cookies. Jedna aktualizacja potrafi wyłączyć pół strony, a w fundacji rzadko jest ktoś, kto umie to naprawić.</p>
<p>Najgorzej wychodzi na tym dostępność. Motywów do WordPressa jest mnóstwo, ale mało który ma oznaczenie „accessibility ready” i trzyma się WCAG. Do tego każdą wtyczkę pisze ktoś inny i każda może dołożyć formularz bez etykiet albo okienko, którego nie zamkniesz klawiaturą. Pracujemy z osobami z niepełnosprawnościami, więc taka strona jest dla nas po prostu zepsuta.</p>
<p>SektorCMS to nasza odpowiedź na WordPressa. Piszemy go od maja 2026 roku, w październiku mieliśmy gotową wersję podstawową, a dziś działa wersja 1.14.</p>
<h2>Pilotaż na własnych stronach</h2>
<p>SektorCMS to pilotażowy projekt Fundacji FEER. Rozwijamy go u siebie i stoją na nim strony Fundacji, więc nowe funkcje najpierw sprawdzamy w codziennej pracy naszej redakcji.</p>
<p>Przy okazji oddajemy go innym organizacjom: bezpłatnie w wersji Free, a w wersji Pro w płatnej subskrypcji z aktualizacjami.</p>
<h2>Co dostaje organizacja</h2>
<ul>
<li>Panel po polsku. Redakcja nie musi znać HTML.</li>
<li>Formularze, newsletter, darowizny i BIP w jednym systemie, bez szukania wtyczek.</li>
<li>Stronę projektowaną pod WCAG 2.2 AA: z obsługą klawiaturą, kontrolą kontrastu i paskiem dostępności.</li>
<li>Szablon graficzny, który zazwyczaj dobieramy indywidualnie, do logo i kolorów organizacji.</li>
<li>Eksport treści w każdej wersji. Możecie zabrać swoje strony i odejść.</li>
</ul>
HTML,

    'funkcjonalnosci' => <<<'HTML'
<p>Opisujemy wersję 1.14 z grudnia 2026 roku. Przy każdym obszarze jest osobna podstrona ze szczegółami i zrzutami ekranu.</p>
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
<p>Część funkcji jest tylko w Pro. Podział znajdziesz na stronie <a href="/sektorcms-wersje">Wersje Free i Pro</a>.</p>
HTML,

    'wersje' => <<<'HTML'
<p><strong>Free</strong> jest bezpłatna i wystarcza, żeby prowadzić stronę organizacji: podstrony, aktualności, działania, wydarzenia i kontakt. Działa bez klucza licencji.</p>
<p><strong>Pro</strong> kupujesz u nas w rocznej subskrypcji, która obejmuje aktualizacje. Przyda się, gdy organizacja zbiera pieniądze online, wysyła newsletter, prowadzi BIP albo ma kilka witryn.</p>
<table>
<caption>Co jest w wersji Free, a co w Pro</caption>
<thead><tr><th scope="col">Funkcje</th><th scope="col">Free</th><th scope="col">Pro</th></tr></thead>
<tbody>
<tr><th scope="row">Strony, aktualności, działania, menu, biblioteka plików, galeria, FAQ</th><td>Tak</td><td>Tak</td></tr>
<tr><th scope="row">Szkolenia i wydarzenia, materiały edukacyjne, strona kontaktu</th><td>Tak</td><td>Tak</td></tr>
<tr><th scope="row">Pasek dostępności, raport dostępności treści, deklaracja dostępności</th><td>Tak</td><td>Tak</td></tr>
<tr><th scope="row">Logowanie dwuetapowe, eksport treści</th><td>Tak</td><td>Tak</td></tr>
<tr><th scope="row">Szablony witryny</th><td>Dwa podstawowe</td><td>Wszystkie</td></tr>
<tr><th scope="row">Kreator formularzy, ankiety, newsletter</th><td>Nie</td><td>Tak</td></tr>
<tr><th scope="row">Darowizny online, kampanie, sklep</th><td>Nie</td><td>Tak</td></tr>
<tr><th scope="row">BIP, sprawozdania, wolontariat, oferty pracy, zgłoszenia współpracy</th><td>Nie</td><td>Tak</td></tr>
<tr><th scope="row">Zadania, grupy użytkowników, szablony treści, import z Worda</th><td>Nie</td><td>Tak</td></tr>
<tr><th scope="row">Wiele witryn w jednej instalacji</th><td>Nie</td><td>Tak</td></tr>
<tr><th scope="row">Skaner WCAG całego serwisu, wyszukiwanie martwych linków</th><td>Nie</td><td>Tak</td></tr>
</tbody>
</table>
<h2>Dokupisz osobno</h2>
<ul>
<li>Moduł Darowizny i zbiórki z osobną licencją, w planie basic (jedna bramka płatności) albo pro (kilka bramek i wpłaty cykliczne).</li>
<li>Szablon premium dopasowany do organizacji.</li>
<li>Utrzymanie strony na naszym serwerze.</li>
<li>Stałą opiekę techniczną z drobnymi zmianami.</li>
</ul>
<h2>Co się stanie, gdy subskrypcja wygaśnie</h2>
<p>Strona działa dalej. Odwiedzający nadal widzą treści z modułów Pro, a redakcja może je przeglądać w panelu. Zablokowane są nowe wpisy w tych modułach, wysyłka newslettera i przyjmowanie płatności.</p>
<p>O cenę zapytaj w <a href="/sektorcms-zamowienie">formularzu zamówienia</a>. Odpowiemy, gdy będziemy wiedzieć, jakich modułów potrzebujecie i gdzie ma stać strona.</p>
HTML,

    'wdrozenie' => <<<'HTML'
<h2>U nas na serwerze</h2>
<p>SektorCMS działa wtedy jak typowa usługa SaaS. Dostajecie adres i konto do panelu, a my pilnujemy serwera, certyfikatu HTTPS, kopii zapasowych i aktualizacji. To wygodne rozwiązanie dla organizacji bez informatyka.</p>
<h2>Na Waszym serwerze</h2>
<p>Instalujemy system na hostingu organizacji i dostarczamy aktualizacje. Baza i pliki są u Was. Wystarczy zwykły hosting współdzielony, jeśli spełnia wymagania poniżej.</p>
<h2>Jak wygląda wdrożenie</h2>
<ol>
<li>Wypełniasz <a href="/sektorcms-zamowienie">formularz</a>, a my odzywamy się w ciągu 3 dni roboczych.</li>
<li>Ustalamy wersję, moduły i miejsce, w którym stanie strona.</li>
<li>Dobieramy szablon graficzny, zazwyczaj indywidualnie.</li>
<li>Jeśli macie już stronę, pomagamy przenieść treści.</li>
</ol>
<h2>Wymagania serwera</h2>
<ul>
<li>PHP 8.4 lub nowszy z rozszerzeniami PDO, OpenSSL, Mbstring, Tokenizer, XML, Fileinfo oraz GD albo Imagick</li>
<li>baza MySQL, MariaDB albo SQLite</li>
<li>zadanie cron uruchamiane co minutę</li>
<li>certyfikat HTTPS</li>
</ul>
<p>Instalator w przeglądarce sprawdza serwer, zakłada bazę i konto administratora.</p>
<h2>Czego potrzebuje redakcja</h2>
<p>Aktualnej przeglądarki: Chrome, Edge, Firefox albo Safari. Na komputerze niczego się nie instaluje.</p>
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
<li>Zajrzyj do „Dostępność treści”. W dwóch aktualnościach zostawiliśmy błędy, które raport pokazuje.</li>
<li>Na stronie obejrzyj „Przykłady stron”: jest tam nabór do projektu, zapytanie ofertowe, cennik i słownik pojęć.</li>
</ul>
<p>Zapis jest w demo wyłączony, więc niczego nie zepsujesz. Wchodzisz jako redaktor, dlatego ustawienia i konta użytkowników są ukryte. Pokażemy je na spotkaniu online: <a href="/sektorcms-zamowienie">napisz do nas</a>.</p>
HTML,

    'zamowienie' => <<<'HTML'
<p>Napisz, jakiej strony potrzebuje Twoja organizacja. Odezwiemy się w ciągu 3 dni roboczych i ustalimy wersję, moduły, szablon i miejsce, w którym stanie strona. Wysłanie formularza do niczego nie zobowiązuje.</p>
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
<li>6 sposobów pokazania podstron: między innymi drzewo z boku, zakładki, akordeon i kafelki.</li>
</ul>
<h2>Kto i kiedy widzi stronę</h2>
<ul>
<li>Strona może być publiczna, chroniona hasłem albo widoczna tylko dla zalogowanych lub wybranych grup.</li>
<li>Ustawiasz datę publikacji i datę zdjęcia ze strony. Po terminie treść trafia do archiwum albo dostaje informację, że jest nieaktualna.</li>
<li>Zmiany w opublikowanej stronie możesz przygotować w wersji roboczej i pokazać komuś przed publikacją.</li>
</ul>
<h2>Mniej przepisywania</h2>
<ul>
<li>Dział z podstronami, galerią i załącznikami kopiujesz jednym przyciskiem. Przydaje się przy kolejnej edycji projektu.</li>
<li>Układ strony zapisujesz jako szablon i zakładasz z niego następne.</li>
<li>System przypomina e-mailem o końcu naboru i o brakującym wyniku zapytania ofertowego.</li>
</ul>
HTML,

    'funkcje-edytory' => <<<'HTML'
<h2>Edytor blokowy</h2>
<p>Stronę składasz z bloków i od razu widzisz, jak wyjdzie. Wygląd bloków pochodzi z szablonu, więc redakcja nie rozjedzie układu.</p>
<ul>
<li>Podstawowe: tekst, nagłówki, listy, zdjęcia, galeria, tabela, kolumny, przyciski, plik, film z YouTube lub Vimeo.</li>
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
<li>Foldery, wyszukiwarka i informacja, ile razy plik jest użyty na stronie.</li>
<li>Lista zdjęć bez opisu alternatywnego, które uzupełniasz na miejscu.</li>
<li>Kontrola dostępności dokumentów i porządki w nieużywanych plikach.</li>
<li>Zdjęcia z Unsplash z podpisem autora.</li>
</ul>
HTML,

    'funkcje-zespol' => <<<'HTML'
<h2>Role</h2>
<p>Koordynator widzi szkolenia i wolontariat, redaktor BIP tylko BIP, a redaktor newslettera swoje kampanie. Są też role edytora, samodzielnego edytora i administratora. Jeśli to za mało, tworzysz grupę i wybierasz jej moduły albo gałęzie drzewa stron.</p>
<h2>Zatwierdzanie tekstów</h2>
<p>Osoba bez prawa publikacji wysyła tekst do zatwierdzenia. Akceptujący publikuje go albo odsyła z powodem, a autor dostaje powiadomienie. O tekstach, które czekają za długo, system przypomina.</p>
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
<li>Ważny wpis przypinasz na górze listy albo wyróżniasz. Możesz też przenieść go na slider.</li>
<li>Pliki do pobrania dodajesz wprost w edytorze, kilka naraz.</li>
<li>Wpis łączysz z działaniem i pokazuje się także na jego stronie.</li>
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
<li>Moduł Darowizny i zbiórki z osobną licencją: PayU, Tpay z BLIK, wpłaty cykliczne i potwierdzenia PDF.</li>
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
<p>SektorCMS projektujemy pod WCAG 2.2 na poziomie AA. Szablon i panel to jednak połowa pracy. Druga połowa to treść, dlatego system pomaga redakcji pisać dostępnie.</p>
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
<p>Deklarację dostępności wypełniasz w ustawieniach. Formularz zgłaszania barier trafia do osobnej skrzynki w panelu.</p>
<p>Automat nie wykryje wszystkiego. Przed ważną publikacją warto poprosić o sprawdzenie osobę, która na co dzień używa czytnika ekranu.</p>
HTML,

    'funkcje-wyglad' => <<<'HTML'
<h2>Szablon graficzny</h2>
<p>Szablon zazwyczaj dobieramy indywidualnie, do logo, kolorów i zdjęć organizacji. Można też zacząć od gotowego: mamy układy dla fundacji, federacji, urzędów, platformy szkoleniowej i podcastu.</p>
<h2>Strona główna i menu</h2>
<ul>
<li>Sekcje strony głównej włączasz i układasz w dowolnej kolejności: slider, aktualności, szybkie akcje, galeria, partnerzy.</li>
<li>Menu główne i stopkę edytujesz w panelu, z podglądem. Większe serwisy mogą użyć mega menu z kolumnami i zdjęciem.</li>
<li>Ikonę strony widoczną w karcie przeglądarki i na telefonie wgrywasz jednym plikiem.</li>
</ul>
<h2>Kilka witryn w jednej instalacji</h2>
<p>Federacja albo organizacja z ośrodkami może prowadzić wszystkie witryny w jednym panelu. Każda ma własną treść, kolory i domenę.</p>
<h2>Wyszukiwarki i media społecznościowe</h2>
<ul>
<li>Tytuł i opis dla wyszukiwarek z podglądem wyniku.</li>
<li>Mapa strony, dane strukturalne i przekierowania ze starych adresów, także z pliku CSV.</li>
<li>Profile na Facebooku, Instagramie, LinkedIn, YouTube, TikToku i Mastodonie.</li>
</ul>
HTML,

    'funkcje-integracje' => <<<'HTML'
<h2>Z czym się łączy</h2>
<ul>
<li>Płatności: Przelewy24.</li>
<li>Poczta: zwykły serwer SMTP albo Microsoft 365.</li>
<li>Newsletter: synchronizacja z Mautic oraz import odbiorców z MailerLite i GetResponse.</li>
<li>Statystyki: Matomo w trybie bez cookies, Google Analytics albo Microsoft Clarity.</li>
<li>Czat na stronie: Chatwoot.</li>
<li>Asystenci AI przez serwer MCP. Mogą czytać treści i tworzyć szkice, a publikuje zawsze człowiek w panelu.</li>
</ul>
<h2>Utrzymanie</h2>
<ul>
<li>Kopie zapasowe bazy i plików według harmonogramu, z wysyłką na drugi serwer przez FTP lub SFTP i przywracaniem z panelu.</li>
<li>Ekran kondycji serwisu: baza, dysk, kolejka zadań i połączenia.</li>
<li>Pamięć podręczna stron, która czyści się sama po zmianie treści.</li>
<li>Strona przerwy technicznej z odliczaniem na czas aktualizacji.</li>
</ul>
<h2>Przenoszenie treści</h2>
<p>Treści eksportujesz i importujesz paczką ZIP. W ten sposób przeniesiesz stronę z naszego serwera na własny.</p>
HTML,
];
