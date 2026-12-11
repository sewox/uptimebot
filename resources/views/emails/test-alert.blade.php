<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('UptimeBot test bildirimi') }}</title>
</head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#0f172a;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;border-radius:16px;padding:28px;box-shadow:0 1px 3px rgba(15,23,42,0.08);">
                    <tr>
                        <td>
                            <div style="font-size:13px;letter-spacing:0.08em;text-transform:uppercase;color:#64748b;">UptimeBot</div>
                            <div style="font-size:22px;font-weight:700;margin-top:6px;">{{ __('✅ Test bildirimi') }}</div>
                            <p style="font-size:14px;color:#475569;line-height:1.6;margin-top:16px;">
                                {{ __(':name kanalı doğru çalışıyor. Kesinti bildirimleri bu kanal üzerinden gönderilecek.', ['name' => $channelName]) }}
                            </p>
                            <p style="font-size:12px;color:#94a3b8;margin-top:24px;">{{ __('Gönderim zamanı: :time', ['time' => now()->format('d.m.Y H:i:s')]) }}</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
