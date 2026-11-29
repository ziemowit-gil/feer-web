{{-- Szablon maili modułu: logo i pasek w kolorze z „Wygląd maili”, treść z edytora wizualnego (albo stary zwykły tekst), stopka. --}}
@php
    $L = $layout ?? \Modules\Donations\Services\MailTemplates::layout();
    $body = $bodyHtml ?? preg_replace('~(https?://[^\s<]+)~', '<a href="$1" style="color:#1752BF;font-weight:bold">$1</a>', nl2br(e($bodyText)));
@endphp
<!doctype html>
<html lang="{{ $mailLocale }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>{{ $subjectLine }}</title></head>
<body style="margin:0;padding:24px;background:#F3F4F6;font-family:Arial,Helvetica,sans-serif;color:#1D1D1A;font-size:16px;line-height:1.6">
    <div style="max-width:600px;margin:0 auto;background:#ffffff;border-radius:8px;overflow:hidden">
        <div style="height:6px;background:{{ $L['accent'] }}"></div>
        @if ($L['logo'])
            <div style="padding:24px 28px 0"><img src="{{ $L['logo'] }}" alt="{{ $L['logo_alt'] }}" style="max-height:56px;max-width:240px;display:block"></div>
        @endif
        <div style="padding:24px 28px 28px">{!! $body !!}</div>
        @if ($L['footer'])
            <div style="padding:16px 28px;border-top:1px solid #E5E7EB;font-size:13px;line-height:1.5;color:#4B5563">{!! nl2br(e($L['footer'])) !!}</div>
        @endif
    </div>
</body>
</html>
