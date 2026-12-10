{{-- Blok „FAQ” (App\Support\Blocks\Types\FaqBlock): <details> (klawiatura, bez JS), odpowiedzi jako akapity, JSON-LD FAQPage. --}}
@php($tag = 'h'.$a['level'])
<div class="content-faq content-faqlist">
    @if($a['title'] !== '')
        <{{ $tag }} class="content-faq-title">{{ $a['title'] }}</{{ $tag }}>
    @endif
    @if($a['intro'] !== '')
        <p class="content-faqlist-intro">{!! nl2br(e($a['intro']), false) !!}</p>
    @endif
    @foreach($a['items'] as $i => $item)
        <details class="content-details"@if($i === 0 && $a['open_first']) open @endif>
            <summary>{{ $item['q'] }}</summary>
            <div class="content-details-body">
                @foreach(preg_split('/\n{2,}/', $item['a']) as $para)
                    <p>{!! nl2br(e($para), false) !!}</p>
                @endforeach
            </div>
        </details>
    @endforeach
    @if($a['contact_label'] !== '' && $a['contact_url'] !== '')
        <p class="content-faqlist-contact"><a href="{{ $a['contact_url'] }}">{{ $a['contact_label'] }}</a></p>
    @endif
    @if($a['schema'])
        <script type="application/ld+json">{!! \App\Support\Blocks\Types\FaqBlock::schema($a['items']) !!}</script>
    @endif
</div>
