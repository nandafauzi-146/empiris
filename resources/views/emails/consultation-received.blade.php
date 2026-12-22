<!DOCTYPE html>
<html lang="id">
    <body style="margin: 0; padding: 0; background-color: #f5f5f5; color: #262626; font-family: Arial, Helvetica, sans-serif;">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color: #f5f5f5;">
            <tr>
                <td align="center" style="padding: 36px 16px;">
                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width: 560px; overflow: hidden; border: 1px solid #eeeeee; border-radius: 16px; background-color: #ffffff;">
                        @if ($forAdmin)
                            @include('emails.partials.brand-header', ['eyebrow' => 'Konsultasi baru', 'title' => 'Ada cerita baru dari '.$consultation->nama])
                        @else
                            @include('emails.partials.brand-header', ['eyebrow' => 'Konsultasi diterima', 'title' => 'Terima kasih, '.$consultation->nama.'!'])
                        @endif
                        <tr>
                            <td style="padding: 0 32px 32px; color: #525252; font-size: 14px; line-height: 1.7;">
                                @if ($forAdmin)
                                    <p style="margin: 0 0 16px;">Ada permintaan konsultasi baru yang perlu ditinjau oleh tim.</p>
                                @else
                                    <p style="margin: 0 0 16px;">Konsultasi Anda sudah kami terima. Tim Empirise akan meninjau kebutuhan Anda dan menghubungi melalui email.</p>
                                @endif

                                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border: 1px solid #f1dede; border-radius: 10px; background-color: #fffafa;">
                                    <tr>
                                        <td style="padding: 16px 18px;">
                                            <p style="margin: 0 0 8px; color: #737373; font-size: 11px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase;">Nomor konsultasi</p>
                                            <p style="margin: 0; color: #d32f2f; font-size: 18px; font-weight: 700;">{{ $consultation->nomor_konsultasi }}</p>
                                        </td>
                                    </tr>
                                </table>

                                @if ($forAdmin)
                                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-top: 18px;">
                                        <tr><td style="padding: 5px 0; color: #737373;">Nama</td><td align="right" style="padding: 5px 0; color: #262626; font-weight: 600;">{{ $consultation->nama }}</td></tr>
                                        <tr><td style="padding: 5px 0; color: #737373;">Email</td><td align="right" style="padding: 5px 0; color: #262626;">{{ $consultation->email }}</td></tr>
                                        <tr><td style="padding: 5px 0; color: #737373;">Telepon</td><td align="right" style="padding: 5px 0; color: #262626;">{{ $consultation->telepon }}</td></tr>
                                        @if ($consultation->instansi)
                                            <tr><td style="padding: 5px 0; color: #737373;">Instansi</td><td align="right" style="padding: 5px 0; color: #262626;">{{ $consultation->instansi }}</td></tr>
                                        @endif
                                        <tr><td style="padding: 5px 0; color: #737373;">Layanan</td><td align="right" style="padding: 5px 0; color: #262626;">{{ $consultation->layanan }}</td></tr>
                                        @if ($consultation->tujuan)
                                            <tr><td style="padding: 5px 0; color: #737373;">Destinasi</td><td align="right" style="padding: 5px 0; color: #262626;">{{ $consultation->tujuan }}</td></tr>
                                        @endif
                                        @if ($consultation->jumlah_peserta)
                                            <tr><td style="padding: 5px 0; color: #737373;">Jumlah peserta</td><td align="right" style="padding: 5px 0; color: #262626;">{{ $consultation->jumlah_peserta }}</td></tr>
                                        @endif
                                        @if ($consultation->durasi_hari)
                                            <tr><td style="padding: 5px 0; color: #737373;">Durasi</td><td align="right" style="padding: 5px 0; color: #262626;">{{ $consultation->durasi_hari }} hari</td></tr>
                                        @endif
                                        @if ($consultation->tanggal_rencana)
                                            <tr><td style="padding: 5px 0; color: #737373;">Tanggal rencana</td><td align="right" style="padding: 5px 0; color: #262626;">{{ $consultation->tanggal_rencana->format('d/m/Y') }}</td></tr>
                                        @endif
                                    </table>
                                    @if ($consultation->cerita_kebutuhan)
                                        <p style="margin: 18px 0 6px; color: #262626; font-weight: 700;">Cerita kebutuhan</p>
                                        <p style="margin: 0; white-space: pre-line;">{{ $consultation->cerita_kebutuhan }}</p>
                                    @endif
                                @elseif ($consultation->layanan === 'Rental Armada')
                                    <p style="margin: 18px 0 8px;">Permintaan rental belum menjadi reservasi terkonfirmasi. Tim kami akan mengonfirmasi ketersediaan kendaraan sebelum mengirim penawaran.</p>
                                    <p style="margin: 0;">Jenis kendaraan: <strong style="color: #262626;">{{ $consultation->jenis_kendaraan }}</strong><br>
                                        Lokasi penjemputan: <strong style="color: #262626;">{{ $consultation->lokasi_jemput }}</strong>
                                        @if ($consultation->jam_jemput)
                                            <br>Jam penjemputan: <strong style="color: #262626;">{{ substr($consultation->jam_jemput, 0, 5) }}</strong>
                                        @endif
                                        @if ($consultation->tanggal_kembali)
                                            <br>Tanggal kembali: <strong style="color: #262626;">{{ $consultation->tanggal_kembali->format('d/m/Y') }}</strong>
                                        @endif
                                    </p>
                                @endif

                                @if ($forAdmin && $consultation->layanan === 'Rental Armada')
                                    <p style="margin: 16px 0 0; padding: 12px 14px; border-left: 3px solid #d32f2f; background-color: #fff5f5; color: #525252;">Permintaan armada ini belum menjadi reservasi. Konfirmasi ketersediaan dan penawaran akan diberikan oleh admin.</p>
                                    <p style="margin: 12px 0 0;">Jenis kendaraan: {{ $consultation->jenis_kendaraan }}<br>
                                        Lokasi penjemputan: {{ $consultation->lokasi_jemput }}
                                        @if ($consultation->jam_jemput)
                                            <br>Jam penjemputan: {{ substr($consultation->jam_jemput, 0, 5) }}
                                        @endif
                                        @if ($consultation->tanggal_kembali)
                                            <br>Tanggal kembali: {{ $consultation->tanggal_kembali->format('d/m/Y') }}
                                        @endif
                                    </p>
                                @endif

                                <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin-top: 24px;">
                                    <tr>
                                        <td align="center" bgcolor="#d32f2f" style="border-radius: 999px;">
                                            <a href="{{ $homeUrl }}" style="display: inline-block; padding: 13px 22px; border-radius: 999px; color: #ffffff; font-size: 14px; font-weight: 700; text-decoration: none;">Kunjungi Empirise</a>
                                        </td>
                                    </tr>
                                </table>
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
