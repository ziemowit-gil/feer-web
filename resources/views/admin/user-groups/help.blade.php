@extends('admin.layout')

@section('title', 'Pomoc: uprawnienia grup')

{{--
    Pomoc do uprawnień grup: pola, których grupa nie zmienia, gałęzie stron i foldery plików (punkty montowania),
    łączenie kilku grup. Lista pól pochodzi z EditorPermissions::LOCKABLE_FIELDS, więc nie rozjedzie się z formularzem.
--}}
@php
    $h2 = 'mt-8 text-lg font-bold text-ink';
    $p = 'mt-2 text-sm leading-relaxed text-ink';
    $li = 'text-sm leading-relaxed text-ink';
    $editorRole = \App\Models\User::ROLES[\App\Models\User::ROLE_EDITOR];
@endphp

@section('content')
    <div class="mx-auto max-w-3xl rounded-md bg-white p-6 sm:p-8">
        {{-- Tytuł strony (h1) wypisuje layout panelu. --}}
        <p class="text-xs font-bold uppercase tracking-widest text-muted">Użytkownicy → Grupy</p>
        <p class="{{ $p }}">Grupa mówi, co redaktor widzi w panelu i co może zmienić. Ustawiasz w niej trzy rzeczy: które pola formularza są zablokowane, które gałęzie stron redaktor edytuje i które foldery plików widzi. Zasady działają dla kont z rolą „{{ $editorRole }}”. Administrator zawsze widzi wszystko.</p>

        <nav class="mt-5 rounded-md bg-gray-50 p-4" aria-label="Spis treści pomocy">
            <ul class="space-y-1 text-sm" role="list">
                <li><a href="#pola" class="font-bold text-brand-dark underline underline-offset-2 hover:text-ink">Pola, których grupa nie zmienia</a></li>
                <li><a href="#strony" class="font-bold text-brand-dark underline underline-offset-2 hover:text-ink">Gałęzie stron</a></li>
                <li><a href="#pliki" class="font-bold text-brand-dark underline underline-offset-2 hover:text-ink">Foldery plików</a></li>
                <li><a href="#kilka-grup" class="font-bold text-brand-dark underline underline-offset-2 hover:text-ink">Osoba w kilku grupach</a></li>
                <li><a href="#przyklad" class="font-bold text-brand-dark underline underline-offset-2 hover:text-ink">Przykład: konto stażysty</a></li>
                <li><a href="#sprawdzenie" class="font-bold text-brand-dark underline underline-offset-2 hover:text-ink">Jak sprawdzić, co widzi redaktor</a></li>
            </ul>
        </nav>

        <h2 id="pola" class="{{ $h2 }}">Pola, których grupa nie zmienia</h2>
        <p class="{{ $p }}">W edycji grupy, w sekcji „Edytor treści: bloki i pola”, zaznacz pola, których redaktor ma nie ruszać. Po zapisaniu:</p>
        <ul class="mt-2 list-disc space-y-1 pl-5" role="list">
            <li class="{{ $li }}">zablokowane pola znikają z formularza strony, a zakładka, w której nie zostało nic do zmiany (np. SEO), znika z paska,</li>
            <li class="{{ $li }}">nad formularzem redaktor widzi krótką informację, których ustawień nie zmieni,</li>
            <li class="{{ $li }}">serwer i tak zostawia stare wartości tych pól przy każdym zapisie strony, aktualności i działania, także z edytora blokowego i edycji na żywo.</li>
        </ul>
        <p class="{{ $p }}">Pola do zablokowania:</p>
        <ul class="mt-2 list-disc space-y-1 pl-5" role="list">
            @foreach (\App\Support\EditorPermissions::LOCKABLE_FIELDS as [$label])
                <li class="{{ $li }}">{{ $label }}</li>
            @endforeach
        </ul>
        <p class="{{ $p }}"><strong>Nowa strona.</strong> Tytuł, adres, typ i miejsce w serwisie są potrzebne, żeby stronę założyć, więc przy dodawaniu zostają w formularzu. Blokada zaczyna działać od pierwszej edycji. Redaktor bez prawa do zmiany statusu publikacji zakłada stronę jako szkic. Opublikuje ją osoba, która ma to prawo.</p>
        <p class="{{ $p }}"><strong>Typy bloków.</strong> W tej samej sekcji wybierzesz, jakich bloków grupa może używać w edytorze blokowym. Blok spoza listy, który już jest na stronie, zostaje. Redaktor może go przesunąć albo usunąć, ale nie zmieni jego treści.</p>

        <h2 id="strony" class="{{ $h2 }}">Gałęzie stron</h2>
        <p class="{{ $p }}">W sekcji „Zakres treści” zaznacz strony, którymi grupa się zajmuje. Redaktor widzi wtedy w drzewie stron tylko te strony i wszystkie ich podstrony. Reszty serwisu nie ma na jego liście i nie otworzy jej także po wpisaniu adresu edycji.</p>
        <ul class="mt-2 list-disc space-y-1 pl-5" role="list">
            <li class="{{ $li }}">Nową stronę redaktor zakłada tylko wewnątrz swojej gałęzi.</li>
            <li class="{{ $li }}">Bez zaznaczonych stron grupa widzi całe drzewo.</li>
            <li class="{{ $li }}">Pojedynczej osobie możesz dopisać własne gałęzie w edycji jej konta (Użytkownicy → osoba → „Gałęzie stron tej osoby”). Sumują się z gałęziami grupy.</li>
        </ul>

        <h2 id="pliki" class="{{ $h2 }}">Foldery plików</h2>
        <p class="{{ $p }}">W sekcji „Pliki: foldery widoczne dla grupy” zaznacz foldery Multimediów. Redaktor widzi wtedy tylko te foldery z podfolderami: w Multimediach i w każdym oknie wyboru pliku albo obrazu.</p>
        <ul class="mt-2 list-disc space-y-1 pl-5" role="list">
            <li class="{{ $li }}">Nie widzi katalogu głównego ani plików, które nie leżą w żadnym folderze.</li>
            <li class="{{ $li }}">Plik wgrany bez wskazania folderu trafia do pierwszego folderu grupy.</li>
            <li class="{{ $li }}">Bez zaznaczonych folderów grupa widzi wszystkie foldery, do których ma dostęp.</li>
            <li class="{{ $li }}">Folder można dodatkowo zamknąć dla wybranych grup w samych Multimediach (ustawienia folderu). Oba ograniczenia działają razem.</li>
        </ul>

        <h2 id="kilka-grup" class="{{ $h2 }}">Osoba w kilku grupach</h2>
        <p class="{{ $p }}">Gdy osoba ma grupę główną i dodatkowe, wygrywa szersze uprawnienie:</p>
        <ul class="mt-2 list-disc space-y-1 pl-5" role="list">
            <li class="{{ $li }}">pole jest zablokowane tylko wtedy, gdy blokują je wszystkie grupy tej osoby,</li>
            <li class="{{ $li }}">gałęzie stron i foldery plików się sumują,</li>
            <li class="{{ $li }}">jedna grupa bez wskazanych stron albo folderów znosi to ograniczenie w całości.</li>
        </ul>
        <p class="{{ $p }}">Jeśli redaktor widzi za dużo, sprawdź najpierw, czy nie ma drugiej grupy bez ograniczeń.</p>

        <h2 id="przyklad" class="{{ $h2 }}">Przykład: konto stażysty</h2>
        <p class="{{ $p }}">Stażysta ma poprawiać treść stron działu szkoleń. Nie zmienia adresów, terminów ani SEO i nie publikuje sam.</p>
        <ol class="mt-2 list-decimal space-y-1 pl-5">
            <li class="{{ $li }}">Użytkownicy → Grupy → „Dodaj grupę”. Nazwa: Stażyści. Moduł: Strony.</li>
            <li class="{{ $li }}">W „Zakres treści” zaznacz stronę „Szkolenia”.</li>
            <li class="{{ $li }}">W „Pola, których grupa nie zmienia” zaznacz adres, terminy, SEO i status publikacji.</li>
            <li class="{{ $li }}">W „Pliki: foldery widoczne dla grupy” zaznacz folder „Szkolenia”.</li>
            <li class="{{ $li }}">Zapisz grupę i przypisz ją osobie z rolą „{{ $editorRole }}”.</li>
        </ol>

        <h2 id="sprawdzenie" class="{{ $h2 }}">Jak sprawdzić, co widzi redaktor</h2>
        <p class="{{ $p }}">Na liście użytkowników przełącz się na konto redaktora. Zobaczysz panel jego oczami: drzewo stron, formularz strony i Multimedia. Powrót na własne konto jest w pasku u góry. Przełączenie zapisuje się w dzienniku zdarzeń.</p>

        <p class="mt-8">
            <a href="{{ route('admin.grupy.index') }}" class="inline-flex min-h-11 items-center gap-2 rounded bg-brand-dark px-5 text-sm font-bold text-white hover:bg-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-2">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Wróć do grup
            </a>
        </p>
    </div>
@endsection
