<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f7fb;color:#1e2e49;font-family:Tahoma,Arial,sans-serif;direction:rtl;text-align:right;">
    <table role="presentation" dir="rtl" style="width:100%;border-collapse:collapse;background-color:#f4f7fb;">
        <tr>
            <td align="center" style="padding:40px 16px;">
                <table role="presentation" style="width:100%;max-width:560px;border-collapse:separate;border-spacing:0;">
                    <tr>
                        <td style="padding:0 8px 24px;text-align:right;">
                            <span style="display:inline-block;padding:12px 15px;border-radius:14px;background-color:#2458bd;color:#ffffff;font-size:20px;line-height:1;vertical-align:middle;">☁</span>
                            <span style="display:inline-block;padding-right:10px;vertical-align:middle;font-size:17px;font-weight:bold;line-height:1.7;">فضای ابری<br><span style="font-size:12px;font-weight:normal;color:#71809a;">همیشه همراه شما</span></span>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:36px 28px;background-color:#ffffff;border:1px solid #e1e8f2;border-radius:18px;text-align:right;">
                            <p style="margin:0 0 12px;color:#2458bd;font-size:12px;font-weight:bold;">فضای امن فایل‌های شما</p>
                            <h1 style="margin:0 0 18px;color:#162b4d;font-size:22px;line-height:1.8;">{{ $title }}</h1>
                            <p style="margin:0 0 26px;color:#51627c;font-size:14px;line-height:2.2;">{{ $intro }}</p>
                            <table role="presentation" style="border-collapse:separate;border-spacing:0;"><tr><td style="border-radius:10px;background-color:#2458bd;"><a href="{{ $actionUrl }}" style="display:inline-block;padding:14px 25px;color:#ffffff;font-size:14px;font-weight:bold;text-decoration:none;">{{ $actionText }}</a></td></tr></table>
                            @if (! empty($expiry))
                                <p style="margin:22px 0 0;color:#51627c;font-size:13px;line-height:2;">{{ $expiry }}</p>
                            @endif
                            <p style="margin:26px 0 0;padding-top:20px;border-top:1px solid #e8edf5;color:#71809a;font-size:12px;line-height:2;">{{ $notice }}</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:22px 8px;text-align:center;color:#8b99ad;font-size:12px;line-height:2;">فضای ابری، همیشه همراه شما</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
