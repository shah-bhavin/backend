<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Reset Password</title>
</head>
<body style="margin:0;padding:24px;background:#e8f3fc;font-family:Arial,sans-serif;color:#0f172a;">
    <table width="100%" cellpadding="0" cellspacing="0" style="max-width:540px;margin:0 auto;background:#ffffff;border:1px solid #bfdbfe;border-radius:20px;overflow:hidden;">
        <tr>
            <td style="background:#0284c7;padding:20px 24px;color:#ffffff;">
                <div style="font-size:18px;font-weight:800;">{{ $advisor->firm_name ?? 'FD Wealth Vault' }}</div>
                <div style="font-size:12px;opacity:0.9;margin-top:2px;">Password Reset Request</div>
            </td>
        </tr>
        <tr>
            <td style="padding:24px;font-size:14px;line-height:1.6;">
                <p style="margin:0 0 12px;">Hello <strong>{{ $user->name ?? 'Investor' }}</strong>,</p>
                <p style="margin:0 0 20px;color:#334155;">
                    We received a request to reset your account password. Click the button below to set a new password.
                </p>
                <p style="text-align:center;margin:0 0 22px;">
                    <a href="{{ $url }}" style="display:inline-block;background:#0284c7;color:#ffffff;text-decoration:none;font-weight:700;padding:12px 24px;border-radius:12px;">
                        Reset Password
                    </a>
                </p>
                <p style="margin:0 0 10px;font-size:12px;color:#64748b;">
                    This link expires in {{ $expireMinutes }} minutes. If you did not request this, you can safely ignore this email.
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
