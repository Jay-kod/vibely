<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Your Vibely verification code</title>
</head>
<body style="margin:0;padding:32px 16px;background:#f5f7f5;font-family:Arial,Helvetica,sans-serif;color:#202820;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:520px;margin:0 auto;background:#ffffff;border:1px solid #e3e9e3;border-radius:12px;">
        <tr>
            <td style="padding:32px;">
                <p style="margin:0 0 24px;color:#176b3a;font-size:13px;font-weight:700;letter-spacing:.04em;">VIBELY</p>
                <h1 style="margin:0;font-size:22px;line-height:1.3;font-weight:700;">Your verification code</h1>
                <p style="margin:16px 0 24px;color:#526052;font-size:15px;line-height:1.6;">
                    Hi {{ $name }}, enter this code in Vibely to verify your email address.
                </p>
                <p style="margin:0 0 24px;padding:16px;border-radius:8px;background:#f5f7f5;color:#176b3a;text-align:center;font-size:30px;font-weight:700;letter-spacing:.3em;">
                    {{ $code }}
                </p>
                <p style="margin:0;color:#6b756b;font-size:13px;line-height:1.6;">
                    This code expires in {{ $expiresIn }} minutes. Do not share it with anyone. If you did not create a Vibely account, you can ignore this email.
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
