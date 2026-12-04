<!DOCTYPE html>
<html lang="id">
    <body style="margin: 0; padding: 0; background-color: #f5f5f5; color: #262626; font-family: Arial, Helvetica, sans-serif;">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color: #f5f5f5;">
            <tr>
                <td align="center" style="padding: 36px 16px;">
                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width: 560px; overflow: hidden; border: 1px solid #eeeeee; border-radius: 16px; background-color: #ffffff;">
                        @include('emails.partials.brand-header', ['eyebrow' => 'Verifikasi akun', 'title' => 'Satu langkah lagi!'])
                        <tr>
                            <td style="padding: 0 32px 32px;">
                                <p style="margin: 0; color: #525252; font-size: 15px; line-height: 1.7; text-align: center;">
                                    Masukkan kode berikut untuk memverifikasi email dan mengaktifkan akun Empirise Anda.
                                </p>
                                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-top: 24px; border: 1px solid #f5d6d6; border-radius: 12px; background-color: #fff5f5;">
                                    <tr>
                                        <td align="center" style="padding: 20px 12px;">
                                            <p style="margin: 0 0 8px; color: #737373; font-size: 11px; font-weight: 700; letter-spacing: 1.5px; text-transform: uppercase;">Kode verifikasi Anda</p>
                                            <p style="margin: 0; color: #d32f2f; font-size: 34px; font-weight: 700; letter-spacing: 9px; line-height: 1.3;">{{ $code }}</p>
                                        </td>
                                    </tr>
                                </table>
                                <p style="margin: 20px 0 0; color: #525252; font-size: 13px; line-height: 1.7; text-align: center;">
                                    Kode ini berlaku selama <strong style="color: #262626;">{{ $expiryMinutes }} menit</strong> dan hanya dapat digunakan satu kali.
                                </p>
                                <p style="margin: 16px 0 0; color: #737373; font-size: 12px; line-height: 1.7; text-align: center;">
                                    Jika Anda tidak membuat akun Empirise, abaikan email ini. Jangan bagikan kode ini kepada siapa pun.
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <td align="center" style="padding: 18px 24px; border-top: 1px solid #eeeeee; background-color: #fafafa;">
                                <p style="margin: 0; color: #737373; font-size: 11px; line-height: 1.6;">
                                    Email otomatis dari <strong style="color: #525252;">Empirise Jalan-Jalan</strong><br>
                                    Merencanakan perjalanan, dimulai dari cerita Anda.
                                </p>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </body>
</html>
