@extends('saas.layout')
@section('title', 'Komunikaty w instalacjach')
@section('content')
    <div class="page-head">
        <h1>Komunikaty w instalacjach</h1>
        <div class="actions"><a class="btn" href="{{ route('saas.announcements.create') }}">Dodaj komunikat</a></div>
    </div>
    <p class="muted">Komunikat pokazuje się na górze panelu administracyjnego w wybranych instalacjach, np. o przerwie technicznej albo nowej funkcji.</p>

    @if ($announcements->isEmpty())
        <p class="muted">Brak komunikatów.</p>
    @else
        <div class="table-wrap">
            <table>
                <caption class="sr-only">Komunikaty</caption>
                <thead><tr><th scope="col">Komunikat</th><th scope="col">Dla kogo</th><th scope="col">Kiedy</th><th scope="col">Stan</th></tr></thead>
                <tbody>
                    @foreach ($announcements as $announcement)
                        @php([$stateLabel, $stateDot] = $announcement->stateLabel())
                        <tr>
                            <td><a href="{{ route('saas.announcements.edit', $announcement) }}">{{ $announcement->title }}</a><br><span class="muted">{{ \App\SaaS\Models\Announcement::LEVELS[$announcement->level] ?? $announcement->level }}</span></td>
                            <td>{{ \App\SaaS\Models\Announcement::AUDIENCES[$announcement->audience] ?? $announcement->audience }}@if ($announcement->audience !== 'all') ({{ count((array) $announcement->audience_ids) }})@endif</td>
                            <td>{{ $announcement->starts_at?->format('d.m.Y H:i') ?? 'od razu' }} – {{ $announcement->ends_at?->format('d.m.Y H:i') ?? 'bez końca' }}</td>
                            <td><span class="dot {{ $stateDot }}">{{ $stateLabel }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $announcements->links('saas.partials.pagination') }}</div>
    @endif
@endsection
