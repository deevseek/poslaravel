<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pendaftaran Tenant Diterima</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f8fafc; font-family: Arial, sans-serif;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color: #f8fafc; padding: 24px 0;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="background-color: #ffffff; border-radius: 12px; padding: 32px;">
                    <tr>
                        <td>
                            <h1 style="margin: 0 0 16px; font-size: 24px; color: #0f172a;">Pendaftaran Kami Terima</h1>
                            <p style="margin: 0 0 16px; font-size: 14px; color: #334155;">
                                Halo {{ $registration->admin_name ?? $registration->name }},
                            </p>
                            <p style="margin: 0 0 16px; font-size: 14px; color: #334155;">
                                Terima kasih sudah mendaftar. Pendaftaran Anda sudah kami terima dan sedang kami verifikasi.
                                Kami akan menghubungi Anda kembali setelah proses verifikasi selesai.
                            </p>
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color: #f1f5f9; border-radius: 8px; padding: 16px; margin-bottom: 16px;">
                                <tr>
                                    <td style="font-size: 14px; color: #0f172a;">
                                        <p style="margin: 0 0 8px;">Nama usaha: {{ $registration->name }}</p>
                                        <p style="margin: 0 0 8px;">Subdomain: {{ $registration->subdomain }}</p>
                                        <p style="margin: 0;">Paket: {{ $registration->plan?->name }}</p>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin: 0; font-size: 14px; color: #334155;">
                                Jika ada pertanyaan, silakan balas email ini atau hubungi tim kami.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
