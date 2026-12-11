<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Demo straciło ważność — {{ $siteName }}</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 1.5rem;
               background: #f3f1ec; color: #1d1d1a; font: 400 1rem/1.6 Montserrat, "Segoe UI", system-ui, -apple-system, sans-serif; }
        main { width: 100%; max-width: 30rem; background: #fff; border-radius: 12px; padding: 2.25rem 2rem 2rem; box-shadow: 0 2px 10px rgba(0,0,0,.07); text-align: center; }
        .badge { display: inline-block; background: #fdecea; color: #8c1d18; font-size: .78rem; font-weight: 700; letter-spacing: .1em;
                 text-transform: uppercase; padding: .3rem .75rem; border-radius: 999px; }
        h1 { font-size: 1.7rem; line-height: 1.2; margin: .9rem 0 .5rem; }
        p { margin: 0 0 1rem; color: #4a4a45; }
        a { color: #1559d6; font-weight: 600; }
        a:focus-visible { outline: 3px solid #1d1d1a; outline-offset: 3px; }
        footer { margin-top: 1.5rem; font-size: .82rem; color: #4a4a45; }
    </style>
</head>
<body>
<main>
    <span class="badge">Wersja demo</span>
    <h1>Demo straciło ważność</h1>
    <p>Dostęp do wersji demonstracyjnej strony {{ $siteName }} wygasł.</p>
    <p>Jeśli potrzebujesz więcej czasu, napisz do nas — przedłużymy dostęp.</p>
    <footer><a href="{{ url('/login') }}">Logowanie do panelu</a> · weCMS — wersja demonstracyjna</footer>
</main>
</body>
</html>
