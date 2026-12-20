@extends('saas.layout')
@section('title', 'Dziennik zdarzeń')
@section('content')
    <div class="page-head"><h1>Dziennik zdarzeń</h1></div>

    <form method="get" class="filter-bar" role="search" aria-label="Filtruj zdarzenia">
        <div class="field field-wide">
            <label for="q">Szukaj</label>
            <input id="q" type="search" name="q" value="{{ request('q') }}">
        </div>
        <div class="field">
            <label for="instalacja">Instalacja</label>
            <select id="instalacja" name="instalacja">
                <option value="">Wszystkie</option>
                @foreach ($tenants as $tenant)
                    <option value="{{ $tenant->id }}" @selected((int) request('instalacja') === $tenant->id)>{{ $tenant->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="filter-actions">
            <button type="submit" class="btn secondary">Filtruj</button>
            @if (request()->hasAny(['q', 'instalacja']))<a href="{{ route('saas.activities.index') }}">Wyczyść</a>@endif
        </div>
    </form>

    @include('saas.partials.activities', ['activities' => $activities])
    <div class="pagination">{{ $activities->links('saas.partials.pagination') }}</div>
@endsection
