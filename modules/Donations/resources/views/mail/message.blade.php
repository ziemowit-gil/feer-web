<!doctype html>
<html lang="{{ $mailLocale }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>{{ $subjectLine }}</title></head>
<body style="margin:0;padding:24px;background:#F3F4F6;font-family:Arial,Helvetica,sans-serif;color:#1D1D1A;font-size:16px;line-height:1.6">
    <div style="max-width:600px;margin:0 auto;background:#ffffff;border-radius:8px;padding:28px">
        {!! preg_replace('~(https?://[^\s<]+)~', '<a href="$1" style="color:#1752BF;font-weight:bold">$1</a>', nl2br(e($bodyText))) !!}
    </div>
</body>
</html>
