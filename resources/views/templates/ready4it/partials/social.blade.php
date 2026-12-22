@if ($social = $siteSettings->socialLinks())
    <ul class="r4-social" aria-label="Media społecznościowe">
        @foreach ($social as [$url, $icon, $label])
            <li><a href="{{ $url }}" target="_blank" rel="noopener" aria-label="{{ $label }} (otwiera się w nowej karcie)"><i class="{{ $icon }}" aria-hidden="true"></i></a></li>
        @endforeach
    </ul>
@endif
