@php($q ??= '')
{{ $q !== '' ? 'Pasujące przekierowania: '.$redirects->count().'.' : 'Przekierowania: '.$redirects->count().'.' }}
