<tr>
    <th scope="row" class="px-4 py-3 font-semibold text-ink" style="padding-left: {{ 1 + $depth * 1.5 }}rem">
        @if ($depth)<span aria-hidden="true" class="text-gray-500">└ </span>@endif{{ $node->name }}
        <span class="block text-xs font-normal text-gray-700">/{{ config('bip.path', 'bip') }}/dzial/{{ $node->slug }}</span>
    </th>
    <td class="px-4 py-3">{{ $count }}</td>
    <td class="px-4 py-3">
        @if ($node->is_required)
            {{ $count === 0 && $node->children->isEmpty() ? 'tak — pusty, uzupełnij' : 'tak' }}
        @else
            nie
        @endif
    </td>
    <td class="px-4 py-3 text-right whitespace-nowrap">
        <a href="{{ route('admin.bip-dzialy.edit', $node) }}" class="font-bold text-brand-dark underline">Edytuj<span class="sr-only"> dział {{ $node->name }}</span></a>
        <a href="{{ $node->url() }}" target="_blank" rel="noopener" class="ml-3 font-bold text-brand-dark underline">Zobacz<span class="sr-only"> dział {{ $node->name }} (nowa karta)</span></a>
    </td>
</tr>
