<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $subjectLine }}</title>
</head>
<body style="margin:0; padding:24px; background:#f4f7fb; font-family: Arial, Helvetica, sans-serif; color:#0f172a;">
    <div style="max-width:600px; margin:0 auto; background:#ffffff; border-radius:16px; overflow:hidden; border:1px solid #e2e8f0;">
        <div style="background:#0547d4; padding:20px 28px; color:#ffffff;">
            <p style="margin:0; font-size:12px; letter-spacing:0.06em; text-transform:uppercase; opacity:0.85;">
                PT Donlim Technology Indonesia — HR Recruitment
            </p>
            <h2 style="margin:6px 0 0; font-size:18px; line-height:1.35;">
                {{ $subjectLine }}
            </h2>
        </div>

        @php
            $escapedBody = e((string) $bodyText);
            $formattedBody = preg_replace(
                '/\*\*(.+?)\*\*/s',
                '<strong style="font-weight:700; color:#0f172a;">$1</strong>',
                $escapedBody
            );
            $formattedBody = preg_replace(
                '/(?<!<strong>)\b((?:PSI|UJN)-[A-Z0-9]{4,})\b(?![^<]*<\/strong>)/i',
                '<strong style="font-weight:700; color:#0547d4; letter-spacing:0.03em;">$1</strong>',
                (string) $formattedBody
            );
        @endphp
        <div style="padding:26px 28px; font-size:14px; line-height:1.7; color:#1e293b;">
            <div style="white-space:pre-line;">{!! $formattedBody !!}</div>

            @if(! empty($actionUrl))
                <div style="margin-top:24px;">
                    <a href="{{ $actionUrl }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       style="display:inline-block; background:#0547d4; color:#ffffff; text-decoration:none; font-weight:600; font-size:13px; padding:11px 20px; border-radius:10px;">
                        {{ $actionLabel ?: 'Buka Tautan' }}
                    </a>
                </div>
            @endif
        </div>

        <div style="padding:16px 28px; background:#f8fafc; border-top:1px solid #e2e8f0; font-size:12px; color:#64748b;">
            Email ini dikirim melalui sistem rekrutmen PT Donlim Technology Indonesia.
        </div>
    </div>
</body>
</html>
