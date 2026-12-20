Dzień dobry {{ $adminName }},

strona {{ $tenant->name }} w SektorCMS jest gotowa.

Adres strony: {{ $tenant->url() }}
Panel administracyjny: {{ $tenant->adminUrl() }}

@if ($resetUrl)
Ustaw hasło do swojego konta:
{{ $resetUrl }}

Link działa przez {{ $minutes }} minut. Później ustawisz hasło przez „Nie pamiętasz hasła?” na stronie logowania.
@endif

Pozdrawiamy
Zespół SektorCMS
