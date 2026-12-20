<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice FazzLab</title>
</head>
<body style="margin: 0; padding: 0; background-color: #1c1917; font-family: Arial, 'Helvetica Neue', Helvetica, sans-serif;">
    <table width="100%" cellpadding="0" cellspacing="0" role="presentation">
        <tr>
            <td align="center" style="padding: 32px 16px;">
                <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="max-width: 570px; background-color: #292524; border-top: 4px solid #ea580c; border-radius: 6px;">
                    <tr>
                        <td style="padding: 32px;">
                            <h1 style="margin: 0 0 16px; font-size: 20px; color: #fdba74;">Invoice FazzLab</h1>
                            <p style="margin: 0 0 12px; font-size: 15px; line-height: 1.6; color: #e7e5e4;">
                                Halo {{ $user?->username ?: $user?->email ?: 'Pelanggan' }},
                            </p>
                            <p style="margin: 0 0 12px; font-size: 15px; line-height: 1.6; color: #d6d3d1;">
                                Terima kasih! Pembayaran pesanan kamu sudah kami terima. Berikut rincian invoice-nya.
                            </p>
                            <table cellpadding="0" cellspacing="0" style="margin: 20px 0; width: 100%; color: #f5f5f4; font-size: 14px;">
                                <tr>
                                    <td style="padding: 6px 0; color: #a8a29e;">Nomor pesanan</td>
                                    <td style="padding: 6px 0; text-align: right; font-family: monospace;">{{ $order->reference }}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 6px 0; color: #a8a29e;">Paket</td>
                                    <td style="padding: 6px 0; text-align: right;">{{ optional($order->plan)->name ?: 'Paket #' . $order->plan_id }}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 6px 0; color: #a8a29e;">Dibayar</td>
                                    <td style="padding: 6px 0; text-align: right;">{{ optional($order->paid_at)->format('d M Y H:i') ?: '-' }}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 6px 0; color: #a8a29e;">Total</td>
                                    <td style="padding: 6px 0; text-align: right; font-weight: bold; color: #fdba74;">Rp{{ number_format((float) $order->total, 0, ',', '.') }}</td>
                                </tr>
                            </table>
                            <table cellpadding="0" cellspacing="0" role="presentation" style="margin: 24px 0;">
                                <tr>
                                    <td align="center" style="border-radius: 4px; background-color: #ea580c;">
                                        <a href="{{ url('/orders/' . $order->id) }}" target="_blank" style="display: inline-block; padding: 12px 24px; color: #ffffff; font-size: 15px; font-weight: bold; text-decoration: none;">Lihat Pesanan</a>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin: 0; font-size: 12px; line-height: 1.6; color: #a8a29e;">
                                Simpan email ini sebagai bukti pembayaran. Kalau ada pertanyaan, balas email ini ya.
                            </p>
                        </td>
                    </tr>
                </table>
                <p style="margin: 16px 0 0; font-size: 12px; color: #78716c;">&copy; {{ date('Y') }} FazzLab</p>
            </td>
        </tr>
    </table>
</body>
</html>
