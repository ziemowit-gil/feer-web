<?php

declare(strict_types=1);

$configFile = dirname(__DIR__).'/config.php';
$config = is_file($configFile) ? require $configFile : [];
$enabled = ! empty($config['mautic_url']) && ! empty($config['form_id']) && ! empty($config['form_name']);
$demo = 'https://sektorcms-demo.feer.org.pl';
$e = fn (?string $v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");

/** Najwyżej 8 prób zapisu na godzinę z jednego adresu IP (w pliku tylko skrót adresu). */
function allowed(string $dir): bool
{
    if (! is_dir($dir) && ! @mkdir($dir, 0700, true)) {
        return true;
    }
    foreach (glob($dir.'/ip-*') ?: [] as $old) {
        if (filemtime($old) < time() - 7200) {
            @unlink($old);
        }
    }
    $file = $dir.'/ip-'.hash('sha256', date('Y-m-d').($_SERVER['REMOTE_ADDR'] ?? ''));
    $hits = array_filter(explode("\n", (string) @file_get_contents($file)), fn ($t) => (int) $t > time() - 3600);
    $hits[] = (string) time();
    @file_put_contents($file, implode("\n", $hits), LOCK_EX);

    return count($hits) <= 8;
}

function subscribe(array $config, array $data): bool
{
    $ch = curl_init(rtrim($config['mautic_url'], '/').'/form/submit?formId='.(int) $config['form_id'].'&ajax=1');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['X-Requested-With: XMLHttpRequest', 'Accept: application/json'],
        CURLOPT_POSTFIELDS => http_build_query(['mauticform' => [
            'formId' => (int) $config['form_id'], 'formName' => $config['form_name'], 'return' => '',
            'imie' => $data['name'], 'organizacja' => $data['org'], 'email' => $data['email'], 'zgoda' => ['tak'],
        ]]),
    ]);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $json = json_decode((string) $body, true);

    return $code === 200 && ! empty($json['success']);
}

$errors = [];
$old = ['name' => '', 'org' => '', 'email' => '', 'consent' => false];
$sent = isset($_GET['zapisano']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $enabled) {
    $text = fn (string $k): string => mb_substr(trim((string) preg_replace('/[\x00-\x1F]+/u', ' ', is_string($_POST[$k] ?? null) ? $_POST[$k] : '')), 0, 150);
    $old = ['name' => $text('imie'), 'org' => $text('organizacja'), 'email' => $text('email'), 'consent' => isset($_POST['zgoda'])];

    if ($text('strona_www') !== '') {
        // Pole niewidoczne dla ludzi: wypełnił je automat, więc udajemy sukces.
        header('Location: /?zapisano=1#zapis', true, 303);
        exit;
    }
    if (! filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Wpisz poprawny adres e-mail, np. anna@fundacja.org.pl.';
    }
    if (! $old['consent']) {
        $errors['zgoda'] = 'Zaznacz zgodę, żebyśmy mogli do ciebie napisać.';
    }
    if (! $errors && ! allowed($config['storage'] ?? dirname(__DIR__).'/storage')) {
        $errors['form'] = 'Za dużo prób z tego miejsca. Spróbuj za godzinę albo napisz na kontakt@feer.org.pl.';
    }
    if (! $errors) {
        if (subscribe($config, $old)) {
            header('Location: /?zapisano=1#zapis', true, 303);
            exit;
        }
        error_log('Landing SektorCMS: Mautic nie przyjął zgłoszenia.');
        $errors['form'] = 'Nie udało się zapisać adresu. Spróbuj za kilka minut albo napisz na kontakt@feer.org.pl.';
    }
    http_response_code(422);
}

$features = [
    ['Strony i nabory', 'Ponad 40 typów stron: nabór do projektu z terminem i kryteriami, zapytanie ofertowe, cennik, poradnik, zespół. Wybierasz typ, a system układa treść.', 'strona-naboru', 'Strona naboru do projektu z kryteriami i terminem'],
    ['Edytor blokowy', 'Składasz stronę z bloków i od razu widzisz wynik. Teksty wgrasz z Worda, a gdy coś pójdzie nie tak, wrócisz do starszej wersji.', 'panel-edytor-blokowy', 'Edytor blokowy z treścią strony i panelem publikacji'],
    ['Dostępność', 'System sprawdza nagłówki, opisy zdjęć i linki, a prostsze błędy sam poprawia. Odwiedzający mają pasek dostępności i teksty łatwe do czytania.', 'panel-dostepnosc-tresci', 'Raport dostępności treści w panelu'],
    ['Formularze i newsletter', 'Formularz z numerem KRS uzupełni dane organizacji. Newsletter ma zapis z potwierdzeniem i rejestr zgód.', 'panel-kreator-formularzy', 'Kreator formularzy z polem KRS'],
    ['BIP i sprawozdania', 'Działy, rejestr zmian i wyszukiwarka są gotowe. Sprawozdania układają się w tabelę według lat.', 'bip', 'Strona główna BIP z wyszukiwarką i działami'],
    ['Praca zespołu', 'Każdy ma swoją rolę. Teksty można zatwierdzać przed publikacją, a zadania i terminy widać w kalendarzu.', 'panel-kalendarz', 'Kalendarz redakcyjny z aktualnościami i wydarzeniami'],
];

// Funkcja => czy tylko w Pro. Zgodność z porównaniem na feer.org.pl pilnuje SektorCmsLandingTest.
$needs = [
    'Strony, aktualności i działania' => false,
    'Szkolenia i wydarzenia z zapisami' => false,
    'Materiały edukacyjne i FAQ' => false,
    'Raport dostępności treści' => false,
    'Kreator formularzy' => true,
    'Newsletter' => true,
    'Darowizny online' => true,
    'Sklep' => true,
    'BIP' => true,
    'Wolontariat' => true,
    'Import z Worda' => true,
    'Wiele witryn w jednej instalacji' => true,
];
$answers = [
    ['Stronę prowadzi ktoś między innymi obowiązkami', 'Panel jest po polsku, a stronę składa się z gotowych bloków.'],
    ['Ruszył projekt i trzeba ogłosić nabór', 'Na stronie naboru są termin, kryteria, liczba miejsc i zgłoszenie.'],
    ['Projekt ma dofinansowanie z UE', 'Są bloki ze znakami UE, danymi projektu i harmonogramem oraz strona zapytania ofertowego.'],
    ['Trzeba publikować dokumenty i sprawozdania', 'BIP ma działy i rejestr zmian, a sprawozdania układają się według lat.'],
    ['Szukacie pieniędzy na działania', 'Darowizny online, kampanie i dane do przelewu są w jednym miejscu.'],
    ['Szukacie ludzi', 'Ogłoszenia dla wolontariuszy i oferty pracy same schodzą ze strony po terminie.'],
    ['Teksty pisze kilka osób', 'Każdy ma swoją rolę, a teksty można zatwierdzać przed publikacją.'],
    ['Macie oddziały albo ośrodki', 'Kilka witryn prowadzicie z jednego panelu.'],
];
$nb = fn (string $t): string => preg_replace('/(?<![\p{L}\p{N}])([aiouwzAIOUWZ]) /u', "$1\u{00A0}", $e($t));
$v = fn (string $f): string => $f.'?v='.substr(md5((string) @filemtime(__DIR__.'/'.$f)), 0, 8);
$field = fn (string $k): string => isset($errors[$k]) ? ' aria-invalid="true" aria-describedby="blad-'.$k.'"' : '';
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $errors ? 'Popraw formularz: ' : '' ?>SektorCMS: system do stron organizacji pozarządowych</title>
    <meta name="description" content="System do stron organizacji pozarządowych, pisany w Fundacji FEER. Aktualności, nabory, zbiórki i BIP w jednym panelu. Zobacz demo i zapisz się na wersję finalną.">
    <link rel="canonical" href="https://sektorcms.feer.org.pl/">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="pl_PL">
    <meta property="og:title" content="SektorCMS: system do stron organizacji pozarządowych">
    <meta property="og:description" content="Aktualności, nabory, zbiórki i BIP w jednym panelu. Zapisz się na wersję finalną.">
    <meta property="og:url" content="https://sektorcms.feer.org.pl/">
    <meta property="og:image" content="https://sektorcms.feer.org.pl/img/og.png">
    <meta name="theme-color" content="#1d1d1a">
    <link rel="icon" href="/img/znak.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/img/znak.png">
    <link rel="preload" href="/fonts/montserrat-latin.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/<?= $v('style.css') ?>">
    <script src="/<?= $v('app.js') ?>" defer></script>
</head>
<body>
<a class="skip" href="#tresc">Przejdź do treści</a>

<header class="top">
    <div class="wrap top-row">
        <a class="logo" href="/"><img src="/img/logo-biale.svg" alt="SektorCMS, strona główna" width="1082" height="290"></a>
        <nav class="menu" aria-label="Na tej stronie">
            <ul>
                <li><a href="#dla-ngo">Dla NGO</a></li>
                <li><a href="#dostepnosc">Dostępność</a></li>
                <li><a href="#funkcje">Funkcje</a></li>
                <li><a href="#wersje">Free i Pro</a></li>
                <li><a href="#wdrozenie">Wdrożenie</a></li>
            </ul>
        </nav>
        <a class="btn btn-sm" href="#zapis">Zapisz się</a>
    </div>
</header>

<main id="tresc" tabindex="-1">
    <section class="hero">
        <div class="wrap hero-grid">
            <div>
                <h1>Wasza organizacja ma ważniejsze sprawy niż wtyczki</h1>
                <p class="lead">W&nbsp;poniedziałek relacja z&nbsp;warsztatów, w&nbsp;środę nabór do projektu, w&nbsp;piątek sprawozdanie. W&nbsp;SektorCMS robisz to wszystko w&nbsp;jednym panelu, po polsku i&nbsp;bez dzwonienia po informatyka. To system do stron stworzony dla NGO, z&nbsp;dostępnością w&nbsp;standardzie.</p>
                <p class="btns">
                    <a class="btn" href="#zapis">Zapisz się na wersję finalną</a>
                    <a class="btn btn-quiet" href="<?= $demo ?>">Otwórz demo</a>
                </p>
            </div>
            <img class="hero-art" src="/img/hero.webp" alt="Strona przykładowej fundacji zrobiona w SektorCMS" width="1200" height="1000" fetchpriority="high">
        </div>
    </section>

    <a class="strip" href="<?= $demo ?>/demo-panel">
        <span class="wrap strip-row">
            <strong>Trwa pilotaż produktu</strong>
            <span>Wersja 1.14 działa już na stronach Fundacji FEER.</span>
            <span class="go">Zajrzyj do panelu bez hasła <span class="arrow" aria-hidden="true">→</span></span>
        </span>
    </a>

    <section class="section" id="dla-ngo" aria-labelledby="h-ngo">
        <div class="wrap">
            <h2 id="h-ngo">Stworzony dla NGO</h2>
            <p class="intro">Zwykły CMS daje wpis i&nbsp;podstronę, a&nbsp;resztę trzeba dorobić. Tutaj czeka gotowe to, z&nbsp;czym organizacja mierzy się na co dzień.</p>
            <dl class="answers">
                <?php foreach ($answers as [$need, $answer]) { ?>
                <div><dt><?= $nb($need) ?></dt><dd><?= $nb($answer) ?></dd></div>
                <?php } ?>
            </dl>
            <p class="more"><a href="https://feer.org.pl/sektorcms-o-cms">Więcej o&nbsp;SektorCMS</a></p>
        </div>
    </section>

    <section class="section sky" id="dostepnosc" aria-labelledby="h-dostepnosc">
        <div class="wrap">
            <h2 id="h-dostepnosc">Dostępność w&nbsp;standardzie</h2>
            <p class="intro">Szablony i&nbsp;panel projektujemy pod WCAG&nbsp;2.2 na poziomie AA. Gdy zdjęcie nie ma opisu albo link nazywa się „kliknij tutaj”, system sam ci o&nbsp;tym powie. Tak jest w&nbsp;każdej wersji, bez dopłaty.</p>
            <div class="cols">
                <div>
                    <h3>Dla odwiedzających</h3>
                    <ul>
                        <li>obsługa strony klawiaturą</li>
                        <li>pasek dostępności: wielkość liter, odstępy, kontrast</li>
                        <li>wersje łatwe do czytania (ETR)</li>
                        <li>przycisk „Posłuchaj”, który czyta treść</li>
                        <li>miejsce na film w&nbsp;polskim języku migowym</li>
                    </ul>
                </div>
                <div>
                    <h3>Dla redakcji</h3>
                    <ul>
                        <li>podpowiedzi w&nbsp;edytorze: nagłówki, opisy zdjęć, teksty linków</li>
                        <li>raport z&nbsp;całej strony i&nbsp;automatyczna poprawa prostych błędów</li>
                        <li>kolory korygowane tak, żeby tekst był czytelny</li>
                        <li>deklaracja dostępności wypełniana w&nbsp;ustawieniach</li>
                        <li>zgłoszenia barier w&nbsp;osobnej skrzynce</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <section class="section" id="geneza" aria-labelledby="h-geneza">
        <div class="wrap two">
            <h2 id="h-geneza">Nasza odpowiedź na WordPressa</h2>
            <div class="text">
                <p>Wiele organizacji ma stronę na WordPressie. Z&nbsp;czasem przybywa na niej wtyczek, a&nbsp;jedna aktualizacja potrafi wyłączyć pół strony.</p>
                <p>Najgorzej wychodzi na tym dostępność. Motywów jest mnóstwo, ale mało który trzyma się WCAG. Pracujemy z&nbsp;osobami z&nbsp;niepełnosprawnościami, więc od maja 2026 roku piszemy własny system.</p>
                <p><strong>Sami go używamy, a&nbsp;przy okazji oddajemy innym.</strong> Stoją na nim strony Fundacji FEER, więc każdą nowość najpierw sprawdza nasza redakcja. Trwa pilotaż, dlatego część funkcji może się jeszcze zmienić.</p>
            </div>
        </div>
    </section>

    <section class="section dark" id="kto" aria-labelledby="h-kto">
        <div class="wrap who">
            <div class="who-photo"><img src="/img/ziemowit-gil.webp" alt="Ziemowit Gil, uśmiechnięty mężczyzna w jasnoniebieskiej koszuli" width="419" height="535" loading="lazy"></div>
            <div>
                <h2 id="h-kto">Kto za tym stoi</h2>
                <p class="who-name"><strong>Ziemowit Gil</strong>główny programista SektorCMS i&nbsp;prezes Fundacji FEER</p>
                <div class="text">
                    <p>Jest tyfloinformatykiem i&nbsp;edukatorem, sam też jest osobą z&nbsp;niepełnosprawnościami. Od ponad 7&nbsp;lat uczy bezwzrokowej obsługi komputera i&nbsp;programowania, więc na co dzień pracuje z&nbsp;ludźmi, którzy korzystają z&nbsp;internetu z&nbsp;czytnikiem ekranu.</p>
                    <h3>Dlaczego napisał własny CMS?</h3>
                    <p>Miał dość ciągłych aktualizacji wtyczek, płatnych dodatków i&nbsp;motywów, które trzeba łatać, żeby były dostępne. Chciał systemu, w&nbsp;którym organizacja sama poprowadzi stronę, a&nbsp;dostępność jest w&nbsp;niej od pierwszego dnia.</p>
                </div>
                <p class="more"><a href="https://www.linkedin.com/in/zgil/">Ziemowit Gil na LinkedInie</a></p>
            </div>
        </div>
    </section>

    <section class="section soft" id="funkcje" aria-labelledby="h-funkcje">
        <div class="wrap">
            <h2 id="h-funkcje">Co jest w środku</h2>
            <div class="index">
                <div>
                    <?php foreach ($features as $i => [$name, $text, $img, $alt]) { ?>
                    <details name="funkcje" data-feature="<?= $i ?>"<?= $i === 0 ? ' open' : '' ?>>
                        <summary><h3><?= $e($name) ?></h3><span class="plus" aria-hidden="true"></span></summary>
                        <p><?= $e($text) ?></p>
                        <img class="inline" src="/img/<?= $img ?>.webp" alt="<?= $e($alt) ?>" width="1200" height="750" loading="lazy">
                    </details>
                    <?php } ?>
                </div>
                <div class="stage" aria-hidden="true">
                    <?php foreach ($features as $i => [, , $img]) { ?>
                    <img src="/img/<?= $img ?>.webp" alt="" width="1200" height="750" loading="lazy" data-stage="<?= $i ?>"<?= $i === 0 ? ' class="on"' : '' ?>>
                    <?php } ?>
                </div>
            </div>
            <p class="more"><a href="https://feer.org.pl/sektorcms-funkcjonalnosci">Wszystkie funkcje wersji 1.14</a></p>
        </div>
    </section>

    <section class="section" id="wersje" aria-labelledby="h-wersje">
        <div class="wrap two">
            <div>
                <h2 id="h-wersje">Free czy Pro?</h2>
                <p class="intro">Zaznacz, czego potrzebujecie. Podpowiemy, która wersja wystarczy.</p>
            </div>
            <div data-picker>
                <ul class="chips">
                    <?php foreach ($needs as $name => $pro) { ?>
                    <li><label><input type="checkbox" value="<?= $e($name) ?>" data-pro="<?= $pro ? 1 : 0 ?>"><span><?= $e($name) ?><small><?= $pro ? 'Pro' : 'Free i Pro' ?></small></span></label></li>
                    <?php } ?>
                </ul>
                <div class="answer" role="status" data-answer><p>Do prowadzenia strony wystarcza Free. W&nbsp;Pro dochodzą newsletter, płatności, BIP i&nbsp;kilka witryn w&nbsp;jednym panelu.</p></div>
                <p class="more"><a href="https://feer.org.pl/sektorcms-wersje">Pełne porównanie wersji</a></p>
            </div>
        </div>
    </section>

    <section class="section dark" id="wdrozenie" aria-labelledby="h-wdrozenie">
        <div class="wrap">
            <h2 id="h-wdrozenie">Dwa sposoby na start</h2>
            <p class="intro">Szablon graficzny zazwyczaj dobieramy indywidualnie, a&nbsp;treści ze starej strony pomagamy przenieść.</p>
            <ul class="rows">
                <li><h3>U nas na serwerze</h3><p>Dostajecie adres i&nbsp;konto do panelu. My pilnujemy serwera, kopii zapasowych i&nbsp;aktualizacji.</p></li>
                <li><h3>Na waszym serwerze</h3><p>Instalujemy system na waszym hostingu i&nbsp;dostarczamy aktualizacje. Baza i&nbsp;pliki zostają u&nbsp;was.</p></li>
            </ul>
            <p class="more"><a href="https://feer.org.pl/sektorcms-wdrozenie">Wymagania i przebieg wdrożenia</a></p>
        </div>
    </section>

    <section class="section signup" id="zapis" aria-labelledby="h-zapis">
        <div class="wrap two">
            <div>
                <h2 id="h-zapis">Napiszemy, gdy wyjdzie wersja finalna</h2>
                <p class="intro">Zostaw adres i&nbsp;potwierdź go w&nbsp;mailu, który od nas dostaniesz. Wypiszesz się jednym kliknięciem.</p>
                <p class="intro">Nie chcesz czekać? <a href="https://feer.org.pl/sektorcms-zamowienie">Napisz, jakiej strony potrzebujecie</a>.</p>
            </div>
            <?php if ($sent) { ?>
            <div class="card" role="status" tabindex="-1" data-focus>
                <h3>Sprawdź skrzynkę</h3>
                <p>Wysłaliśmy wiadomość z&nbsp;linkiem. Kliknij go, a&nbsp;zapis będzie gotowy. Jeśli po kilku minutach maila nie ma, zajrzyj do spamu albo napisz na <a href="mailto:kontakt@feer.org.pl">kontakt@feer.org.pl</a>.</p>
            </div>
            <?php } elseif (! $enabled) { ?>
            <div class="card"><h3>Zapisy ruszą za chwilę</h3><p>Do tego czasu napisz na <a href="mailto:kontakt@feer.org.pl">kontakt@feer.org.pl</a>.</p></div>
            <?php } else { ?>
            <form class="card" method="post" action="/#zapis" novalidate data-form>
                <?php if ($errors) { ?>
                <div class="error" role="alert" tabindex="-1" data-focus><?= $e($errors['form'] ?? 'Popraw zaznaczone pola.') ?></div>
                <?php } ?>
                <label for="email">Adres e-mail</label>
                <input id="email" name="email" type="email" autocomplete="email" required maxlength="150" value="<?= $e($old['email']) ?>"<?= $field('email') ?>>
                <?php if (isset($errors['email'])) { ?><p class="error" id="blad-email"><?= $e($errors['email']) ?></p><?php } ?>
                <div class="pair">
                    <div><label for="imie">Imię <span>(opcjonalnie)</span></label><input id="imie" name="imie" autocomplete="given-name" maxlength="150" value="<?= $e($old['name']) ?>"></div>
                    <div><label for="organizacja">Organizacja <span>(opcjonalnie)</span></label><input id="organizacja" name="organizacja" autocomplete="organization" maxlength="150" value="<?= $e($old['org']) ?>"></div>
                </div>
                <div class="trap" aria-hidden="true"><label for="strona_www">Zostaw puste</label><input id="strona_www" name="strona_www" tabindex="-1" autocomplete="off"></div>
                <label class="consent"><input type="checkbox" name="zgoda" value="tak" required<?= $old['consent'] ? ' checked' : '' ?><?= $field('zgoda') ?>><span>Chcę dostawać od Fundacji FEER e-maile o&nbsp;wersji finalnej SektorCMS.</span></label>
                <?php if (isset($errors['zgoda'])) { ?><p class="error" id="blad-zgoda"><?= $e($errors['zgoda']) ?></p><?php } ?>
                <button class="btn btn-ink" type="submit">Zapisz się</button>
                <p class="note">Zgodę możesz wycofać w&nbsp;każdej chwili. Administratorem danych jest Fundacja Edukacji Empatii Rozwoju „FEER”. Szczegóły w&nbsp;<a href="https://feer.org.pl/polityka-prywatnosci">polityce prywatności</a>.</p>
            </form>
            <?php } ?>
        </div>
    </section>
</main>

<footer class="foot">
    <div class="wrap foot-row">
        <div class="foot-logos">
            <a href="https://feer.org.pl"><img class="foot-feer" src="/img/feer-biale.png" alt="Fundacja Edukacji Empatii Rozwoju FEER, strona Fundacji" width="731" height="240"></a>
            <img src="/img/logo-biale-feer.svg" alt="SektorCMS, made by FEER" width="1082" height="290">
        </div>
        <address>Fundacja Edukacji Empatii Rozwoju „FEER”<br>ul. Zamknięta 10/1.5, 30-554 Kraków<br><a href="mailto:kontakt@feer.org.pl">kontakt@feer.org.pl</a></address>
        <ul>
            <li><a href="<?= $demo ?>">Demo</a></li>
            <li><a href="https://feer.org.pl/dzialania/sektorcms">SektorCMS na feer.org.pl</a></li>
            <li><a href="https://feer.org.pl/deklaracja-dostepnosci">Deklaracja dostępności</a></li>
            <li><a href="https://feer.org.pl/polityka-prywatnosci">Polityka prywatności</a></li>
        </ul>
    </div>
</footer>
</body>
</html>
