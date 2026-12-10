{{-- Blok „Cytat z autorem” (App\Support\Blocks\Types\TestimonialBlock): tylko zwykły tekst z pól, wygląd z app.css. --}}
<figure class="content-testimonial">
    <blockquote class="content-testimonial-quote"@if($a['source'] !== '') cite="{{ $a['source'] }}"@endif>
        @foreach(preg_split('/\n{2,}/', $a['quote']) as $para)
            <p>{!! nl2br(e($para), false) !!}</p>
        @endforeach
    </blockquote>
    <figcaption class="content-testimonial-author">
        @if($a['photo'] !== '')
            <img class="content-testimonial-photo" src="{{ $a['photo'] }}" alt="" width="64" height="64" loading="lazy">
        @endif
        <span class="content-testimonial-meta">
            <span class="content-testimonial-name">{{ $a['author'] }}</span>
            @if($a['role'] !== '' || $a['organization'] !== '')
                <span class="content-testimonial-role">{{ implode(', ', array_filter([$a['role'], $a['organization']])) }}</span>
            @endif
            @if($a['source'] !== '')
                <a class="content-testimonial-source" href="{{ $a['source'] }}">Źródło<span class="sr-only"> cytatu: {{ $a['author'] }}</span></a>
            @endif
        </span>
    </figcaption>
</figure>
