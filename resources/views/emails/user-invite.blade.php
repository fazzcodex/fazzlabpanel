<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Undangan Akun</title>
</head>
<body style="margin: 0; padding: 0; background-color: #0f172a; font-family: Arial, 'Helvetica Neue', Helvetica, sans-serif;">
    <table width="100%" cellpadding="0" cellspacing="0" role="presentation">
        <tr>
            <td align="center" style="padding: 32px 16px;">
                <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="max-width: 570px; background-color: #1e293b; border-top: 4px solid #ea580c; border-radius: 6px;">
                    <tr>
                        <td style="padding: 32px;">
                            <h1 style="margin: 0 0 16px; font-size: 20px; color: #f8fafc;">Undangan Akun {{ config('app.name', 'FazzLab') }}</h1>
                            <p style="margin: 0 0 12px; font-size: 15px; line-height: 1.6; color: #cbd5e1;">
                                Halo {{ $user->name ?: $user->username }},
                            </p>
                            <p style="margin: 0 0 12px; font-size: 15px; line-height: 1.6; color: #cbd5e1;">
                                Administrator telah mengundang kamu untuk bergabung dengan panel {{ config('app.name', 'FazzLab') }}.
                            </p>
                            <table cellpadding="0" cellspacing="0" style="margin: 20px 0; width: 100%; color: #e2e8f0; font-size: 14px;">
                                <tr>
                                    <td style="padding: 6px 0; color: #94a3b8;">Email</td>
                                    <td style="padding: 6px 0; text-align: right;">{{ $user->email }}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 6px 0; color: #94a3b8;">Username</td>
                                    <td style="padding: 6px 0; text-align: right;">{{ $user->username }}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 6px 0; color: #94a3b8;">Peran</td>
                                    <td style="padding: 6px 0; text-align: right; color: #22d3ee;">{{ $role === \Pterodactyl\Models\User::USER_LEVEL_ADMIN ? 'Administrator' : 'Pengguna' }}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 6px 0; color: #94a3b8;">Berlaku sampai</td>
                                    <td style="padding: 6px 0; text-align: right;">{{ $expiresAt->translatedFormat('d M Y H:i') }}</td>
                                </tr>
                            </table>
                            <table cellpadding="0" cellspacing="0" role="presentation" style="margin: 24px 0;">
                                <tr>
                                    <td align="center" style="border-radius: 4px; background-color: #ea580c;">
                                        <a href="{{ $acceptUrl }}" target="_blank" style="display: inline-block; padding: 12px 24px; color: #ffffff; font-size: 15px; font-weight: bold; text-decoration: none;">Terima Undangan</a>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin: 0 0 8px; font-size: 13px; line-height: 1.6; color: #94a3b8;">
                                Tautan di atas hanya berlaku sampai waktu yang tertera. Jika tombol tidak berfungsi, salin alamat berikut ke browser kamu:
                            </p>
                            <p style="margin: 0; font-size: 12px; line-height: 1.6; word-break: break-all;">
                                <a href="{{ $acceptUrl }}" style="color: #22d3ee;">{{ $acceptUrl }}</a>
                            </p>
                        </td>
                    </tr>
                </table>
                <p style="margin: 16px 0 0; font-size: 12px; color: #64748b;">&copy; {{ date('Y') }} {{ config('app.name', 'FazzLab') }}</p>
            </td>
        </tr>
    </table>
</body>
</html>
