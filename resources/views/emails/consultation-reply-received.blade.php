<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light">
        <title>Balasan baru untuk konsultasi Anda</title>
    </head>
    <body>
        <div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent;">
            Tim Empirise telah mengirim balasan untuk konsultasi {{ $reply->consultation->nomor_konsultasi }}.
        </div>
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;background-color:#f5f5f5;font-family:Arial,Helvetica,sans-serif;color:#262626;">
            <tr>
                <td align="center" style="padding:32px 16px;">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:560px;border-collapse:separate;background-color:#ffffff;border:1px solid #eeeeee;border-radius:16px;">
                        @include('emails.partials.brand-header', ['eyebrow' => 'Kabar konsultasi', 'title' => 'Ada balasan untuk Anda'])
                        <tr>
                            <td style="padding:0 32px 12px;">
                                <p style="margin:0;color:#53635c;font-size:16px;line-height:1.6;">
                                    Tim kami membalas konsultasi
                                    <strong style="color:#1a1a1a;">{{ $reply->consultation->nomor_konsultasi }}</strong>.
                                </p>
                            </td>
                        </tr>
                        <tr>
                            <td style="padding:12px 32px 24px;">
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;background-color:#fffafa;border-left:4px solid #dc2626;">
                                    <tr>
                                        <td style="padding:18px 20px;color:#4b5563;font-size:15px;line-height:1.7;white-space:pre-line;">{{ $replyExcerpt }}</td>
                                    </tr>
                                </table>
                                @if ($replyIsTruncated)
                                    <p style="margin:10px 0 0;color:#737373;font-size:13px;line-height:1.5;">Buka percakapan untuk membaca balasan selengkapnya.</p>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td style="padding:0 32px 32px;">
                                <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;">
                                    <tr>
                                        <td align="center" bgcolor="#dc2626" style="border-radius:999px;">
                                            <a href="{{ $consultationUrl }}" style="display:inline-block;padding:14px 24px;border:1px solid #dc2626;border-radius:999px;color:#ffffff;font-size:15px;font-weight:bold;text-decoration:none;">Buka percakapan</a>
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                        <tr>
                            <td style="padding:20px 32px;border-top:1px solid #eeeeee;color:#737373;font-size:13px;line-height:1.6;">
                                <p style="margin:0 0 8px;">Salam hangat,<br><strong style="color:#525252;">Tim Empirise Jalan-Jalan</strong></p>
                                <p style="margin:0;">Email ini dikirim karena Anda memiliki konsultasi bersama Empirise.</p>
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
    </body>
</html>
