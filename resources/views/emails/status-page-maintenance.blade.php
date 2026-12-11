<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ __(':name bakım bildirimi', ['name' => $statusPage->name]) }}</title>
</head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#0f172a;">
    @php
        $monitor = $window->monitor;
        $heading = $event === 'started' ? __('Planlı bakım başladı') : __('Planlı bakım tamamlandı');
    @endphp

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 1px 3px rgba(15,23,42,0.08);">
                    <tr>
                        <td style="background:#d97706;padding:24px 28px;color:#ffffff;">
                            <div style="font-size:13px;letter-spacing:0.08em;text-transform:uppercase;opacity:0.82;">{{ $statusPage->name }}</div>
                            <div style="font-size:22px;font-weight:700;margin-top:6px;">{{ $heading }}</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <div style="font-size:18px;font-weight:700;margin-bottom:4px;">{{ $monitor->name }}</div>
                            <div style="font-size:13px;color:#64748b;word-break:break-all;">{{ $monitor->displayTarget() }}</div>

                            <p style="font-size:15px;color:#334155;line-height:1.7;margin-top:18px;font-weight:600;">
                                {{ $window->title }}
                            </p>
                            @if ($window->description)
                                <p style="font-size:14px;color:#475569;line-height:1.7;margin-top:8px;">
                                    {{ $window->description }}
                                </p>
                            @endif

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:24px;border-top:1px solid #e2e8f0;">
                                <tr>
                                    <td style="padding:10px 0;font-size:13px;color:#64748b;width:140px;">{{ __('Başlangıç') }}</td>
                                    <td style="padding:10px 0;font-size:13px;font-weight:600;">{{ $window->starts_at?->format('d.m.Y H:i') }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:10px 0;font-size:13px;color:#64748b;border-top:1px solid #f1f5f9;">{{ __('Bitiş') }}</td>
                                    <td style="padding:10px 0;font-size:13px;border-top:1px solid #f1f5f9;">{{ $window->ends_at?->format('d.m.Y H:i') }}</td>
                                </tr>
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
