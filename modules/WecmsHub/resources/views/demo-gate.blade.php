<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>To jest wersja demo — {{ $siteName }}</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 1.5rem;
               background: #f3f1ec; color: #1d1d1a; font: 400 1rem/1.6 Montserrat, "Segoe UI", system-ui, -apple-system, sans-serif; }
        main { width: 100%; max-width: 27rem; background: #fff; border-radius: 12px; padding: 2.25rem 2rem 2rem; box-shadow: 0 2px 10px rgba(0,0,0,.07); }
        .badge { display: inline-block; background: #fff3df; color: #7a4a00; font-size: .78rem; font-weight: 700; letter-spacing: .1em;
                 text-transform: uppercase; padding: .3rem .75rem; border-radius: 999px; }
        h1 { font-size: 1.7rem; line-height: 1.2; margin: .9rem 0 .5rem; }
        p { margin: 0 0 1.5rem; color: #4a4a45; }
        label { display: block; font-weight: 700; margin-bottom: .35rem; }
        input { width: 100%; font: inherit; padding: .7rem .85rem; border: 2px solid #6b6b66; border-radius: 8px; background: #fff; color: #1d1d1a; }
        input:focus-visible { outline: 3px solid #1559d6; outline-offset: 2px; border-color: #1559d6; }
        input[aria-invalid="true"] { border-color: #b3261e; }
        .field { margin-bottom: 1.1rem; }
        .error { display: block; color: #b3261e; font-weight: 600; margin-top: .35rem; }
        .alert { background: #fdecea; color: #b3261e; font-weight: 600; border-radius: 8px; padding: .75rem 1rem; margin-bottom: 1.25rem; }
        button { width: 100%; min-height: 2.9rem; font: inherit; font-weight: 700; color: #fff; background: #1559d6; border: 0; border-radius: 8px; cursor: pointer; margin-top: .35rem; }
        button:hover { background: #0f45a8; }
        button:focus-visible { outline: 3px solid #1d1d1a; outline-offset: 3px; }
        footer { margin-top: 1.5rem; font-size: .82rem; color: #4a4a45; text-align: center; }
    </style>
</head>
<body>
<main>
    <span class="badge">Wersja demo</span>
    <h1>To jest wersja demo</h1>
    <p>Strona {{ $siteName }} jest w przygotowaniu. Aby ją obejrzeć, wpisz login i hasło, które od nas dostałeś.</p>

    @if ($errors->any())
        <div class="alert" role="alert">{{ $errors->first('login') ?: $errors->first() }}</div>
    @endif

    <form method="post" action="{{ route('wecms-hub.demo') }}" novalidate>
        @csrf
        <input type="hidden" name="next" value="{{ $next }}">
        <div class="field">
            <label for="demo-login">Login</label>
            <input id="demo-login" name="login" type="text" autocomplete="username" autocapitalize="none" spellcheck="false" required
                   value="{{ old('login') }}" @error('login') aria-invalid="true" aria-describedby="demo-login-error" @enderror autofocus>
            @error('login')<span id="demo-login-error" class="error">{{ $message }}</span>@enderror
        </div>
        <div class="field">
            <label for="demo-password">Hasło</label>
            <input id="demo-password" name="password" type="password" autocomplete="current-password" required
                   @error('password') aria-invalid="true" aria-describedby="demo-password-error" @enderror>
            @error('password')<span id="demo-password-error" class="error">{{ $message }}</span>@enderror
        </div>
        <button type="submit">Wejdź do wersji demo</button>
    </form>
    <footer>weCMS — wersja demonstracyjna, niewidoczna dla wyszukiwarek.</footer>
</main>
</body>
</html>
