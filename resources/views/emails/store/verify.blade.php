<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi email FazzLab</title>
</head>
<body style="margin: 0; padding: 24px; background-color: #17100c; font-family: 'Plus Jakarta Sans', Arial, sans-serif; color: #f5f5f4;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width: 560px; margin: 0 auto; background-color: #241a14; border: 1px solid rgba(249, 115, 22, 0.25); border-radius: 16px;">
        <tr>
            <td style="padding: 32px;">
                <p style="margin: 0; font-size: 20px; font-weight: 800; color: #fdba74;">FazzLab</p>
                <h1 style="margin: 20px 0 12px; font-size: 22px;">Verifikasi email Anda</h1>
                <p style="margin: 0 0 16px; font-size: 14px; line-height: 1.6; color: #d6d3d1;">
                    Halo {{ $user->username }}, terima kasih telah mendaftar di {{ $appName ?? 'FazzLab' }}.
                    Klik tombol di bawah untuk mengaktifkan akun Anda.
                </p>
                <p style="margin: 0 0 24px;">
                    <a href="{{ $url }}" style="display: inline-block; padding: 12px 22px; border-radius: 10px; background-color: #ea580c; color: #ffffff; font-weight: 700; text-decoration: none;">Verifikasi Email</a>
                </p>
                <p style="margin: 0 0 8px; font-size: 13px; color: #a8a29e;">
                    Tautan ini hanya berlaku selama 24 jam. Jika Anda tidak mendaftar, abaikan email ini.
                </p>
                <p style="margin: 0; font-size: 12px; word-break: break-all; color: #78716c;">
                    {{ $url }}
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
