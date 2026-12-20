@foreach (\App\SaaS\Models\Announcement::forCurrentTenant() as $announcement)
    <div role="{{ $announcement->level === 'warning' ? 'alert' : 'status' }}" style="margin:0 0 1rem;padding:.75rem 1rem;border-radius:4px;border-left:4px solid {{ $announcement->level === 'warning' ? '#7a4a00' : '#1559d6' }};background:{{ $announcement->level === 'warning' ? '#fff3df' : '#e8f0ff' }};color:#1d1d1a">
        <p style="margin:0;font-weight:700">{{ $announcement->title }}</p>
        <p style="margin:.25rem 0 0">{!! nl2br(e($announcement->body)) !!}</p>
    </div>
@endforeach
