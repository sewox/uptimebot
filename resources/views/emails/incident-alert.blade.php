<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ $event === 'incident_reminder' ? __('Hatırlatma') : ($event === 'incident_opened' ? __('Kesinti') : __('Düzelme')) }}</title>
</head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#0f172a;">
    @php
        $isDown = in_array($event, ['incident_opened', 'incident_reminder'], true);
        $monitor = $incident->monitor;
    @endphp

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 1px 3px rgba(15,23,42,0.08);">
                    <tr>
                        <td style="background:{{ $isDown ? '#e11d48' : '#059669' }};padding:24px 28px;color:#ffffff;">
                            <div style="font-size:13px;letter-spacing:0.08em;text-transform:uppercase;opacity:0.85;">UptimeBot</div>
                            <div style="font-size:22px;font-weight:700;margin-top:6px;">
                                {{ $event === 'incident_reminder' ? __('Kesinti devam ediyor') : ($isDown ? __('Kesinti başladı') : __('Hizmet yeniden çalışıyor')) }}
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <div style="font-size:18px;font-weight:700;margin-bottom:4px;">{{ $monitor->name }}</div>
                            <div style="font-size:13px;color:#64748b;word-break:break-all;">{{ $monitor->displayTarget() }}</div>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin-top:24px;border-top:1px solid #e2e8f0;">
                                <tr>
                                    <td style="padding:10px 0;font-size:13px;color:#64748b;width:140px;">{{ __('Durum') }}</td>
                                    <td style="padding:10px 0;font-size:13px;font-weight:600;color:{{ $isDown ? '#e11d48' : '#059669' }};">
                                        {{ $isDown ? __('Çevrimdışı') : __('Çevrimiçi') }}
                                    </td>
                                </tr>
                                @if ($isDown)
                                    <tr>
                                        <td style="padding:10px 0;font-size:13px;color:#64748b;border-top:1px solid #f1f5f9;">{{ __('Sebep') }}</td>
                                        <td style="padding:10px 0;font-size:13px;border-top:1px solid #f1f5f9;">{{ $incident->message }}</td>
                                    </tr>
                                @else
                                    <tr>
                                        <td style="padding:10px 0;font-size:13px;color:#64748b;border-top:1px solid #f1f5f9;">{{ __('Kesinti süresi') }}</td>
                                        <td style="padding:10px 0;font-size:13px;border-top:1px solid #f1f5f9;">
                                            {{ gmdate('H:i:s', (int) $incident->duration_seconds) }}
                                        </td>
                                    </tr>
                                @endif
                                <tr>
                                    <td style="padding:10px 0;font-size:13px;color:#64748b;border-top:1px solid #f1f5f9;">{{ __('Zaman') }}</td>
                                    <td style="padding:10px 0;font-size:13px;border-top:1px solid #f1f5f9;">{{ now()->format('d.m.Y H:i:s') }}</td>
                                </tr>
                            </table>

                            <a href="{{ url('/monitors/'.$monitor->id) }}" style="display:inline-block;margin-top:24px;background:#0f172a;color:#ffffff;text-decoration:none;font-size:13px;font-weight:600;padding:11px 18px;border-radius:10px;">
                                {{ __('Monitörü görüntüle') }}
                            </a>
                        </td>
                    </tr>
                </table>
                <div style="font-size:11px;color:#94a3b8;margin-top:16px;">{{ __('Bu bildirim UptimeBot tarafından gönderildi.') }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
