{{-- Lista publikacji na stronie działania „Działalność wydawnicza”: ta sama karta co we wpisie. Zmienna: $publications (News typu „Publikacja”). --}}
@php $publications->loadMissing('attachments.media'); @endphp
<section aria-labelledby="proj-pubs-h">
    <h2 id="proj-pubs-h" class="proj-h2">Nasze publikacje</h2>
    <ul role="list" class="grid gap-6">
        @foreach ($publications as $pub)
            <li>@include('news._publication-card', ['news' => $pub, 'inList' => true])</li>
        @endforeach
    </ul>
</section>
