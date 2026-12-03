@extends('admin.layout')

@section('title', 'Redaktorzy BIP')

@section('content')
    @include('bip::admin.nav-tabs')
    @if (session('status'))
        <div role="status" class="mb-4 rounded-md bg-brand-light px-4 py-3 text-sm text-ink">{{ session('status') }}</div>
    @endif

    <p class="mb-4 text-sm text-gray-700">
        Role: <strong>redaktor wprowadzający</strong> (Edytor BIP) przygotowuje dokumenty i zgłasza je do zatwierdzenia;
        <strong>redaktor zatwierdzający</strong> (Edytor BIP+) publikuje, zatwierdza i archiwizuje; <strong>administrator</strong> ma pełny dostęp.
        Rolę zmienisz w <a href="{{ route('admin.uzytkownicy.index') }}" class="font-bold text-brand-dark underline">Użytkownikach</a>. Tu przypiszesz redaktorów do działów — bez przypisania pracują we wszystkich.
        Każda zmiana trafia do dziennika zdarzeń.
    </p>

    @foreach ($users as $u)
        <form method="POST" action="{{ route('admin.bip-redaktorzy.update', $u) }}" class="mb-3 rounded-md bg-white p-5">
            @csrf @method('PUT')
            <fieldset>
                <legend class="text-base font-bold text-ink">{{ $u->name }} <span class="text-sm font-normal text-gray-700">— {{ \Modules\Bip\Support\BipRoles::label($u) }}</span></legend>
                @if ($u->isAdmin())
                    <p class="mt-1 text-sm text-gray-700">Administrator pracuje we wszystkich działach.</p>
                @else
                    <div class="mt-2 grid gap-1 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($options as $id => $label)
                            <label class="flex items-center gap-2 text-sm">
                                <input type="checkbox" name="categories[]" value="{{ $id }}" @checked(in_array($id, $assigned[$u->id] ?? [], true)) class="rounded border-gray-500 text-brand-dark focus-visible:ring-2 focus-visible:ring-brand-dark">
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                    <button type="submit" class="mt-3 rounded bg-brand-dark px-4 py-2 text-sm font-bold text-white hover:bg-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-dark focus-visible:ring-offset-2">Zapisz działy<span class="sr-only"> — {{ $u->name }}</span></button>
                @endif
            </fieldset>
        </form>
    @endforeach
@endsection
