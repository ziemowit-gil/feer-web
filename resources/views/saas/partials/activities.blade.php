@if ($activities->isEmpty())
    <p class="muted">Brak zdarzeń.</p>
@else
    <div class="table-wrap">
        <table>
            <caption class="sr-only">Zdarzenia</caption>
            <thead><tr><th scope="col">Kiedy</th><th scope="col">Co</th>@unless ($hideTenant ?? false)<th scope="col">Instalacja</th>@endunless<th scope="col">Kto</th></tr></thead>
            <tbody>
                @foreach ($activities as $activity)
                    <tr>
                        <td class="num-cell">{{ $activity->created_at?->format('d.m.Y H:i') }}</td>
                        <td>{{ $activity->description }}</td>
                        @unless ($hideTenant ?? false)
                            <td>@if ($activity->tenant)<a href="{{ route('saas.tenants.show', $activity->tenant) }}">{{ $activity->tenant->name }}</a>@else<span class="muted">—</span>@endif</td>
                        @endunless
                        <td>{{ $activity->user?->name ?? 'system' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
