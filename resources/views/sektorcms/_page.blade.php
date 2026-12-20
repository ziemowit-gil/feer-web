<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }} — SektorCMS</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #f6f6f3; color: #1d1d1a; font-family: Montserrat, system-ui, -apple-system, "Segoe UI", sans-serif; line-height: 1.5; }
        main { max-width: 34rem; margin: 2rem 1rem; padding: 2rem; background: #fff; border-radius: 4px; text-align: center; }
        .mark { display: inline-grid; place-items: center; width: 3rem; height: 3rem; border-radius: 4px; background: #1559d6; color: #fff; font-weight: 700; font-size: 1.4rem; }
        h1 { font-size: 1.5rem; margin: 1rem 0 .5rem; }
        p { margin: .5rem 0; }
        a { color: #1559d6; font-weight: 600; }
        a:focus-visible { outline: 3px solid #1d1d1a; outline-offset: 2px; }
    </style>
</head>
<body>
    <main>
        <span class="mark" aria-hidden="true">S</span>
        <h1>{{ $title }}</h1>
        <p>{{ $text }}</p>
        @if (config('sektorcms.support_email'))
            <p>Pomoc: <a href="mailto:{{ config('sektorcms.support_email') }}">{{ config('sektorcms.support_email') }}</a></p>
        @endif
    </main>
</body>
</html>
