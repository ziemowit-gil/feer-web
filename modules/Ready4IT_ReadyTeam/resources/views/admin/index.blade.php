@extends('admin.layout')

@section('title', 'ReadyTeam')

@section('content')
    @include('readyteam::admin._css')
    @if (session('status'))<p class="mb-4 rounded-md bg-brand-light px-4 py-2 text-sm text-ink" role="status">{{ session('status') }}</p>@endif
    @if ($errors->any())
        <div class="mb-4 rounded-md bg-red-50 px-4 py-3 text-sm text-red-800" role="alert"><p class="font-bold">Popraw formularz:</p><ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <a href="{{ route('admin.readyteam.create') }}" class="rt-btn is-main"><i class="fa-solid fa-plus" aria-hidden="true"></i> Dodaj osobę</a>
        <a href="{{ route('readyteam.index') }}" class="rt-btn" style="background:#fff">Zobacz stronę</a>
    </div>
    <div class="rt-grid">
        <ul class="rt-list" role="list">
            @forelse ($members as $member)
                <li class="rt-row">
                    @if ($photo = $member->photoUrl())<img src="{{ $photo }}" alt="" loading="lazy">@else<span class="rt-ph" aria-hidden="true">{{ $member->initials() }}</span>@endif
                    <div>
                        <h2>{{ $member->name }}</h2>
                        <p>{{ $member->role }}</p>
                        <p>{{ $member->groups->pluck('name')->implode(', ') ?: 'Bez grupy, nie widać na stronie' }}</p>
                    </div>
                    <span class="rt-dot {{ $member->is_published ? '' : 'is-off' }}">{{ $member->is_published ? 'Widoczna' : 'Ukryta' }}</span>
                    <div class="rt-act">
                        <a class="rt-btn" href="{{ route('admin.readyteam.edit', $member->id) }}">Edytuj<span class="sr-only">: {{ $member->name }}</span></a>
                        <form method="POST" action="{{ route('admin.readyteam.destroy', $member->id) }}" onsubmit="return confirm('Usunąć tę osobę razem ze zdjęciem? Tego nie można cofnąć.')">@csrf @method('DELETE')<button class="rt-btn is-danger">Usuń<span class="sr-only">: {{ $member->name }}</span></button></form>
                    </div>
                </li>
            @empty
                <li class="rt-card">Nie ma jeszcze nikogo. Dodaj grupę, a potem pierwszą osobę.</li>
            @endforelse
        </ul>
        <form method="POST" action="{{ route('admin.readyteam.groups') }}" class="rt-card">
            @csrf @method('PUT')
            <h2>Grupy</h2>
            <p class="rt-hint">Mniejsza liczba jest wyżej na stronie. Usunięcie grupy nie usuwa osób.</p>
            @foreach ($groups as $group)
                <div class="rt-gr">
                    <label>Nazwa<input type="text" name="groups[{{ $group->id }}][name]" maxlength="160" required value="{{ old("groups.{$group->id}.name", $group->name) }}"></label>
                    <label>Miejsce<input type="number" name="groups[{{ $group->id }}][order]" min="0" max="999" value="{{ old("groups.{$group->id}.order", $group->order) }}"></label>
                    <label class="rt-check"><input type="checkbox" name="groups[{{ $group->id }}][delete]" value="1"> Usuń tę grupę (osoby: {{ $group->members_count }})</label>
                </div>
            @endforeach
            <label>Nowa grupa<input type="text" name="new_group" maxlength="160" value="{{ old('new_group') }}"></label>
            <button class="rt-btn is-main">Zapisz grupy</button>
        </form>
    </div>
@endsection
