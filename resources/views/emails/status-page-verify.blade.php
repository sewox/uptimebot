<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('Aboneliği onayla') }}</title>
</head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#0f172a;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px;background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 1px 3px rgba(15,23,42,0.08);">
                    <tr>
                        <td style="background:#0f172a;padding:24px 28px;color:#ffffff;">
                            <div style="font-size:13px;letter-spacing:0.08em;text-transform:uppercase;opacity:0.7;">{{ $subscriber->statusPage->name }}</div>
                            <div style="font-size:22px;font-weight:700;margin-top:6px;">{{ __('Bildirim aboneliğini onayla') }}</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <p style="font-size:14px;color:#475569;line-height:1.7;margin:0;">
                                {{ __('Bu e-posta adresi') }} <strong>{{ $subscriber->statusPage->name }}</strong> {{ __('durum sayfasındaki kesinti ve bakım bildirimlerine abone olmak istedi. Aboneliği aktifleştirmek için aşağıdaki butona tıkla.') }}
                            </p>

                            <a href="{{ $subscriber->verificationUrl() }}" style="display:inline-block;margin-top:24px;background:#059669;color:#ffffff;text-decoration:none;font-size:14px;font-weight:600;padding:12px 20px;border-radius:10px;">
                                {{ __('Aboneliği onayla') }}
                            </a>

                            <p style="font-size:12px;color:#94a3b8;line-height:1.6;margin-top:24px;">
                                {{ __('Bu isteği sen yapmadıysan bu e-postayı yok sayabilirsin. Onaylamadığın sürece hiçbir bildirim gönderilmez.') }}
                            </p>
                        </td>
                    </tr>
                </table>
                <div style="font-size:11px;color:#94a3b8;margin-top:16px;">{{ __('Bu e-posta UptimeBot tarafından gönderildi.') }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
