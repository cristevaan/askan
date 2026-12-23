<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Askan' }}</title>
</head>
<body style="margin:0;padding:24px;background-color:#f8fafc;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;color:#1e293b;line-height:1.6;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;margin:0 auto;background-color:#ffffff;border:1px solid #e2e8f0;border-radius:12px;overflow:hidden;">
        <tr>
            <td style="padding:20px 24px;border-bottom:1px solid #e2e8f0;background-color:#4f46e5;">
                <span style="font-size:18px;font-weight:700;color:#ffffff;letter-spacing:-0.02em;">Askan</span>
            </td>
        </tr>
        <tr>
            <td style="padding:24px;">
                @yield('content')
            </td>
        </tr>
        <tr>
            <td style="padding:16px 24px;border-top:1px solid #e2e8f0;background-color:#f8fafc;font-size:12px;color:#64748b;">
                Email ini dikirim secara otomatis oleh Askan. Demi privasi dan keamanan, isi Message maupun Internal Note tidak disertakan dalam notifikasi email.
            </td>
        </tr>
    </table>
</body>
</html>
