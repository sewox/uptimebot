<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ __(':name bildirimi', ['name' => $statusPage->name]) }}</title>
</head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#0f172a;">
    @php
        $monitor = $incident->monitor;
        $accent = match ($event) {
            'opened' => '#e11d48',
            'resolved' => '#059669',
            default => '#0284c7',
        };
        $heading = match ($event) {
            'opened' => __('Kesinti başladı'),
            'resolved' => __('Hizmet yeniden çalışıyor'),
            default => __('Kesinti güncellemesi'),
        };
        $body = $update?->body ?? $incident->message;
    @endphp

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 1px 3px rgba(15,23,42,0.08);">
                    <tr>
                        <td style="background:{{ $accent }};padding:24px 28px;color:#ffffff;">
                            <div style="font-size:13px;letter-spacing:0.08em;text-transform:uppercase;opacity:0.82;">{{ $statusPage->name }}</div>
                            <div style="font-size:22px;font-weight:700;margin-top:6px;">{{ $heading }}</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <div style="font-size:18px;font-weight:700;margin-bottom:4px;">{{ $monitor->name }}</div>
                            <div style="font-size:13px;color:#64748b;word-break:break-all;">{{ $monitor->displayTarget() }}</div>

                            @if ($update)
                                <div style="display:inline-block;margin-top:18px;background:#f1f5f9;color:#334155;font-size:11px;font-weight:600;padding:5px 10px;border-radius:999px;">
                                    {{ $update->status->label() }}
                                </div>
                            @endif

                            <p style="font-size:14px;color:#334155;line-height:1.7;margin-top:14px;">
                                {{ $body }}
                            </p>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:24px;border-top:1px solid #e2e8f0;">
                                <tr>
                                    <td style="padding:10px 0;font-size:13px;color:#64748b;width:140px;">{{ __('Başlangıç') }}</td>
                                    <td style="padding:10px 0;font-size:13px;font-weight:600;">{{ $incident->started_at?->format('d.m.Y H:i') }}</td>
                                </tr>
                                @if ($incident->status === \App\Enums\IncidentStatus::Resolved)
                                    <tr>
                                        <td style="padding:10px 0;font-size:13px;color:#64748b;border-top:1px solid #f1f5f9;">{{ __('Toplam süre') }}</td>
                                        <td style="padding:10px 0;font-size:13px;border-top:1px solid #f1f5f9;">{{ gmdate('H:i:s', (int) $incident->duration_seconds) }}</td>
                                    </tr>
                                @endif
                            </table>

                            <a href="{{ route('status.show', $statusPage->slug) }}" style="display:inline-block;margin-top:24px;background:#0f172a;color:#ffffff;text-decoration:none;font-size:13px;font-weight:600;padding:11px 18px;border-radius:10px;">
                                {{ __('Durum sayfasını aç') }}
                            </a>
                        </td>
                    </tr>
                </table>
                <div style="font-size:11px;color:#94a3b8;margin-top:16px;">
                    {{ __('Bu bildirimlere') }} <a href="{{ $subscriber->unsubscribeUrl() }}" style="color:#64748b;">{{ __('aboneliğini iptal ederek') }}</a> {{ __('son verebilirsin.') }}
                </div>
            </td>
        </tr>
    </table>
</body>
</html>
