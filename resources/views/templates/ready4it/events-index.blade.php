@extends('layouts.site')

@section('title', 'Wydarzenia — ' . $siteSettings->site_name)
@section('meta_description', 'Nadchodzące meetupy, warsztaty i konferencje: ' . $siteSettings->site_name . '.')

@section('content')
<section class="r4-section r4-soft r4-scope" aria-labelledby="r4-events-title">
    <div class="r4-wrap">
        <h1 id="r4-events-title" class="r4-title">Wydarzenia</h1>
        <p class="r4-intro">Wybierz spotkanie z listy albo zaznaczony dzień w kalendarzu.</p>
        @include('templates.ready4it.partials.agenda', ['headingLevel' => 2])
    </div>
</section>
@endsection
