{{--
    Projekty na stronie głównej: duży spis nazw po lewej, po prawej grafika otwartego projektu.
    <details name> daje rozwijanie bez JS (jeden otwarty naraz); Alpine tylko podmienia grafikę.
--}}
<div class="r4-index" x-data="{ on: 0 }">
    <div class="r4-index-list">
        @foreach ($projects as $project)
            <details name="r4-projects" class="r4-index-item" @if ($loop->first) open @endif @toggle="if ($el.open) on = {{ $loop->index }}">
                <summary><h3>{{ $project->title }}</h3><i class="fa-solid fa-plus" aria-hidden="true"></i></summary>
                <div class="r4-index-body">
                    @if ($project->image_url)
                        <img class="r4-index-inline" src="{{ $project->image_url }}" alt="{{ $project->image_alt }}" loading="lazy">
                    @endif
                    <div>
                        @if ($project->excerpt)<p>{{ $project->excerpt }}</p>@endif
                        <a href="{{ route('projects.show', $project) }}" class="r4-btn r4-btn-night">Poznaj projekt<span class="sr-only">: {{ $project->title }}</span></a>
                    </div>
                </div>
            </details>
        @endforeach
    </div>
    <div class="r4-index-stage" aria-hidden="true">
        @foreach ($projects as $project)
            <div class="r4-index-art{{ $loop->first ? ' is-on' : '' }}" :class="{ 'is-on': on === {{ $loop->index }} }"
                 style="background: {{ \App\Support\Color::isValid($project->accent_color) ? $project->accent_color : '#13214d' }}">
                @if ($project->image_url)
                    <img src="{{ $project->image_url }}" alt="" loading="lazy">
                @else
                    <span class="r4-ring"></span>
                @endif
            </div>
        @endforeach
    </div>
</div>
