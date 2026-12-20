<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') — SektorCMS: panel</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="{{ asset('css/saas-panel.css') }}?v={{ @filemtime(public_path('css/saas-panel.css')) }}">
</head>
@php
    $panelUser = \Illuminate\Support\Facades\Auth::guard('landlord')->user();
@endphp
<body class="{{ $panelUser ? 'has-sidebar' : '' }}">
    <a class="skip-link" href="#main">Przejdź do treści</a>

    @if ($panelUser)
        @php
            $navGroups = [
                'Przegląd' => [
                    ['saas.dashboard', 'Pulpit', 'saas.dashboard'],
                ],
                'Instalacje' => [
                    ['saas.tenants.index', 'Instalacje', 'saas.tenants.*'],
                    ['saas.customers.index', 'Klienci', 'saas.customers.*'],
                    ['saas.domains.index', 'Domeny', 'saas.domains.*'],
                ],
                'Sprzedaż' => [
                    ['saas.payments.index', 'Płatności', 'saas.payments.*'],
                    ['saas.invoices.index', 'Faktury i KSeF', 'saas.invoices.*'],
                    ['saas.plans.index', 'Plany i cennik', 'saas.plans.*'],
                ],
                'Komunikacja' => [
                    ['saas.announcements.index', 'Komunikaty w instalacjach', 'saas.announcements.*'],
                ],
                'System' => [
                    ['saas.operations.index', 'Operacje', 'saas.operations.*'],
                    ['saas.activities.index', 'Dziennik zdarzeń', 'saas.activities.*'],
                    ['saas.admins.index', 'Administratorzy panelu', 'saas.admins.*'],
                ],
            ];
        @endphp
        <aside class="sidebar">
            <a class="logo" href="{{ route('saas.dashboard') }}"><span class="logo-mark" aria-hidden="true">S</span><span>SektorCMS<small>instalacje i rozliczenia</small></span></a>
            <details class="nav-toggle" open>
                <summary>Menu</summary>
                <nav aria-label="Menu główne">
                    @foreach ($navGroups as $groupLabel => $links)
                        <p class="nav-group" id="nav-g-{{ $loop->index }}">{{ $groupLabel }}</p>
                        <ul aria-labelledby="nav-g-{{ $loop->index }}">
                            @foreach ($links as [$route, $label, $pattern])
                                <li><a href="{{ route($route) }}" @if (request()->routeIs($pattern)) aria-current="page" @endif>{{ $label }}</a></li>
                            @endforeach
                        </ul>
                    @endforeach
                </nav>
                <div class="sidebar-user">
                    <span class="user-name">{{ $panelUser->name }}</span>
                    <form method="post" action="{{ route('saas.logout') }}">
                        @csrf
                        <button type="submit" class="link">Wyloguj</button>
                    </form>
                </div>
            </details>
        </aside>
    @endif

    <main id="main" tabindex="-1">
        @if (session('status'))
            <div class="alert ok" role="status">{{ session('status') }}</div>
        @endif
        @if (session('error'))
            <div class="alert error" role="alert">{{ session('error') }}</div>
        @endif
        @if (isset($errors) && $errors->any())
            <div class="alert error" role="alert">
                Popraw {{ $errors->count() === 1 ? 'błąd' : 'błędy' }} w formularzu:
                <ul>
                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
    <script>
    (function () {
        var d = document.querySelector('.nav-toggle'); if (!d) return;
        var mq = window.matchMedia('(max-width: 899px)');
        function sync() { d.open = !mq.matches; } sync(); mq.addEventListener('change', sync);
    })();
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.dataset.confirm)) event.preventDefault();
        });
    });
    </script>
    @stack('scripts')
</body>
</html>
