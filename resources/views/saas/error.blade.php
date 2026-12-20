@extends('saas.layout')
@section('title', 'Błąd '.$status)
@section('content')
    @php($messages = [
        403 => ['Brak dostępu', 'Nie masz uprawnień do tej strony.'],
        404 => ['Nie ma takiej strony', 'Sprawdź adres albo wróć do pulpitu.'],
        419 => ['Sesja wygasła', 'Odśwież stronę i spróbuj jeszcze raz.'],
        429 => ['Za dużo prób', 'Odczekaj chwilę i spróbuj ponownie.'],
    ])
    @php([$heading, $text] = $messages[$status] ?? ['Coś poszło nie tak', 'Spróbuj ponownie za chwilę. Jeśli błąd się powtarza, sprawdź dziennik aplikacji.'])
    <h1>{{ $heading }}</h1>
    <p>{{ $text }}</p>
    <p><a href="{{ route('saas.dashboard') }}">Wróć do pulpitu</a></p>
@endsection
