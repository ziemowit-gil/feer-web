<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Zapis wyłączony w demo</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-content: center; padding: 1.5rem; font: 1.125rem/1.6 Montserrat, Arial, sans-serif; color: #1d1d1a; background: #fff; }
        main { max-width: 34rem; }
        h1 { font-size: 1.75rem; line-height: 1.25; }
        a { display: inline-block; padding: .75rem 1.25rem; background: #1752bf; color: #fff; font-weight: 700; text-decoration: none; }
        a:hover { background: #1d1d1a; }
        a:focus-visible { outline: 3px solid #1d1d1a; outline-offset: 3px; }
    </style>
</head>
<body>
    <main>
        <h1>W demo nic się nie zapisuje</h1>
        <p>{{ $message }}</p>
        <a href="{{ $back }}">Wróć</a>
    </main>
</body>
</html>
