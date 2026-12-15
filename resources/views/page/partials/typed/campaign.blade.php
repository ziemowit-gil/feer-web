{{--
    Typ „Kampania”: góra w kolorze marki (nadtytuł, tytuł, zdanie, przycisk, zdjęcie), opis akcji (treść strony),
    korzyści, opinie i jeden formularz. Style są w page/campaign.blade.php (strona samodzielna, bez menu witryny).
--}}
@php
    $td = $page->typeData();
    $colors = \App\PageTypes\Types\Intro::COLORS;
    $colorKey = isset($colors[$td['camp_color'] ?? '']) ? $td['camp_color'] : 'blue';
    $color = $colors[$colorKey];
    $formSlug = (string) ($td['camp_form'] ?? '');
    $form = filled($formSlug) && $siteSettings->isModuleEnabled('forms')
        ? \App\Models\FormDefinition::where('slug', $formSlug)->where('is_active', true)->first()
        : null;
    $ctaLabel = filled($td['cta_label'] ?? null) ? $td['cta_label'] : ($form ? 'Wypełnij formularz' : null);
    $ctaUrl = $form ? '#formularz' : (filled($td['cta_url'] ?? null) ? $td['cta_url'] : null);
    $hasCta = $ctaLabel && $ctaUrl;
    $benefits = array_values(array_filter($td['benefits'] ?? [], fn ($r) => filled($r['title'] ?? null) || filled($r['text'] ?? null)));
    $opinions = array_values(array_filter($td['testimonials'] ?? [], fn ($r) => filled($r['text'] ?? null)));
    $formHeading = filled($td['camp_form_heading'] ?? null) ? $td['camp_form_heading'] : null;
@endphp
<div class="cp cp--{{ $colorKey }}" data-page-type="campaign" style="--bg: {{ $color['bg'] }}; --ink: {{ $color['ink'] }};">
    <section class="cp-hero" aria-labelledby="cp-title">
        <div class="cp-wrap cp-hero-grid{{ filled($td['camp_image'] ?? null) ? ' cp-hero-grid--image' : '' }}">
            <div>
                @if (filled($td['camp_kicker'] ?? null))<p class="cp-kicker">{{ $td['camp_kicker'] }}</p>@endif
                <h1 id="cp-title" class="cp-title">{{ $page->title }}</h1>
                @if (filled($td['lead'] ?? null))<p class="cp-lead">{{ $td['lead'] }}</p>@endif
                @if ($hasCta)
                    <a href="{{ $ctaUrl }}" class="cp-btn">{{ $ctaLabel }} <i class="fa-solid {{ $form ? 'fa-arrow-down' : 'fa-arrow-right' }}" aria-hidden="true"></i></a>
                @endif
            </div>
            @if (filled($td['camp_image'] ?? null))
                <img src="{{ $td['camp_image'] }}" alt="{{ $td['camp_image_alt'] ?? '' }}" class="cp-hero-img">
            @endif
        </div>
    </section>

    @if (filled($page->content))
        <section class="cp-section" aria-label="O akcji">
            <div class="cp-wrap cp-narrow prose max-w-none">{!! $page->content !!}</div>
        </section>
    @endif

    @if ($benefits)
        <section class="cp-section cp-section--tint" aria-labelledby="cp-benefits-h">
            <div class="cp-wrap">
                <h2 id="cp-benefits-h" class="cp-h2">{{ filled($td['camp_benefits_heading'] ?? null) ? $td['camp_benefits_heading'] : 'Co zyskujesz' }}</h2>
                <ul class="cp-benefits" role="list">
                    @foreach ($benefits as $row)
                        <li>
                            <i class="{{ filled($row['icon'] ?? null) ? $row['icon'] : 'fa-solid fa-check' }} cp-benefit-icon" aria-hidden="true"></i>
                            @if (filled($row['title'] ?? null))<h3 class="cp-h3">{{ $row['title'] }}</h3>@endif
                            @if (filled($row['text'] ?? null))<p class="cp-p">{{ $row['text'] }}</p>@endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    @if ($opinions)
        <section class="cp-section" aria-labelledby="cp-opinions-h">
            <div class="cp-wrap">
                <h2 id="cp-opinions-h" class="cp-h2">{{ filled($td['camp_opinions_heading'] ?? null) ? $td['camp_opinions_heading'] : 'Opinie' }}</h2>
                <ul class="cp-opinions" role="list">
                    @foreach ($opinions as $row)
                        <li>
                            <figure class="cp-opinion">
                                <blockquote><p>{{ $row['text'] }}</p></blockquote>
                                @if (filled($row['author'] ?? null))<figcaption>{{ $row['author'] }}</figcaption>@endif
                            </figure>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    @if ($form)
        <section id="formularz" class="cp-section cp-section--tint" tabindex="-1" @if ($formHeading) aria-labelledby="cp-form-h" @else aria-label="Formularz" @endif>
            <div class="cp-wrap cp-narrow">
                @if ($formHeading)<h2 id="cp-form-h" class="cp-h2">{{ $formHeading }}</h2>@endif
                <div class="cp-form">
                    @include('formularz._embed', ['form' => $form, 'headingTag' => $formHeading ? 'h3' : 'h2'])
                </div>
                @if (filled($td['camp_note'] ?? null))<p class="cp-note">{{ $td['camp_note'] }}</p>@endif
            </div>
        </section>
    @elseif ($hasCta && ($benefits || $opinions || filled($page->content)))
        <section class="cp-section cp-final" aria-label="Dołącz">
            <div class="cp-wrap cp-narrow">
                <a href="{{ $ctaUrl }}" class="cp-btn">{{ $ctaLabel }} <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                @if (filled($td['camp_note'] ?? null))<p class="cp-note">{{ $td['camp_note'] }}</p>@endif
            </div>
        </section>
    @endif
</div>
