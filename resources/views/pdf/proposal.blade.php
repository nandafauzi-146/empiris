<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $offer->judul ?: 'Proposal Penawaran Empirise' }}</title>
    <style>
        @page {
            margin: 28px 32px 32px 32px;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #1a1a1a;
            font-size: 11px;
            line-height: 1.45;
            margin: 0;
            padding: 0;
        }
        .header-table {
            width: 100%;
            border-bottom: 2px solid #D32F2F;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }
        .brand-title {
            font-size: 20px;
            font-weight: bold;
            color: #D32F2F;
            margin: 0;
            letter-spacing: -0.5px;
        }
        .brand-tagline {
            font-size: 10px;
            color: #666;
            margin: 2px 0 0 0;
        }
        .header-meta {
            text-align: right;
            font-size: 9.5px;
            color: #555;
        }
        .doc-title-block {
            background-color: #FDE8E8;
            border-left: 4px solid #D32F2F;
            padding: 10px 14px;
            margin-bottom: 16px;
        }
        .doc-title {
            font-size: 14px;
            font-weight: bold;
            color: #991b1b;
            margin: 0 0 4px 0;
        }
        .section-heading {
            font-size: 11.5px;
            font-weight: bold;
            color: #111;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px solid #e5e5e5;
            padding-bottom: 4px;
            margin-top: 14px;
            margin-bottom: 8px;
        }
        .info-grid {
            width: 100%;
            margin-bottom: 12px;
        }
        .info-grid td {
            vertical-align: top;
            padding: 2px 4px;
        }
        .info-label {
            width: 25%;
            color: #666;
            font-weight: 500;
        }
        .info-value {
            width: 75%;
            font-weight: bold;
            color: #111;
        }
        .cost-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
            margin-bottom: 14px;
        }
        .cost-table th {
            background-color: #f3f4f6;
            color: #374151;
            font-weight: 600;
            text-align: left;
            padding: 7px 8px;
            border: 1px solid #e5e7eb;
            font-size: 10px;
        }
        .cost-table td {
            padding: 6px 8px;
            border: 1px solid #e5e7eb;
            font-size: 10px;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .total-row td {
            background-color: #fef2f2;
            font-weight: bold;
            color: #991b1b;
            font-size: 11px;
            border-top: 2px solid #D32F2F;
        }
        .day-box {
            background-color: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 4px;
            padding: 7px 10px;
            margin-bottom: 6px;
        }
        .day-title {
            font-weight: bold;
            color: #b91c1c;
            margin-bottom: 2px;
        }
        .bullet-list {
            margin: 4px 0 0 0;
            padding-left: 16px;
            color: #374151;
        }
        .bullet-list li {
            margin-bottom: 2px;
        }
        .two-col-table {
            width: 100%;
            margin-top: 6px;
        }
        .two-col-table td {
            width: 50%;
            vertical-align: top;
            padding: 0 8px 0 0;
        }
        .footer-note {
            margin-top: 20px;
            padding-top: 10px;
            border-top: 1px dashed #d1d5db;
            font-size: 8.5px;
            color: #6b7280;
            text-align: center;
        }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            font-size: 8.5px;
            font-weight: bold;
            border-radius: 3px;
            background-color: #e5e7eb;
            color: #374151;
        }
        .badge-green {
            background-color: #d1fae5;
            color: #065f46;
        }
    </style>
</head>
<body>

    <!-- Header Dokumen -->
    <table class="header-table" cellpadding="0" cellspacing="0">
        <tr>
            <td style="width: 55%; vertical-align: middle;">
                @if ($offer->logo_path && file_exists(public_path('storage/' . $offer->logo_path)))
                    <img src="{{ public_path('storage/' . $offer->logo_path) }}" style="max-height: 40px; margin-bottom: 4px;" alt="Logo Klien">
                @endif
                <h1 class="brand-title">EMPIRISE JALAN-JALAN</h1>
                <p class="brand-tagline">Biro Wisata &amp; Penyelenggara Kegiatan Kustom</p>
                <p style="margin: 3px 0 0 0; font-size: 9px; color: #555;">
                    Yogyakarta &bull; WhatsApp: {{ config('empirise.whatsapp_number', '6281234567890') }} &bull; Website: empirise.com
                </p>
            </td>
            <td style="width: 45%; vertical-align: middle;" class="header-meta">
                <p style="margin: 0; font-weight: bold; font-size: 11px; color: #111;">SURAT PENAWARAN RESMI</p>
                <p style="margin: 2px 0 0 0;">Nomor: <strong>{{ $offer->consultation->nomor_konsultasi }}/REV-{{ $offer->versi }}</strong></p>
                <p style="margin: 2px 0 0 0;">Tanggal Terbit: {{ $offer->dikirim_at ? $offer->dikirim_at->format('d F Y') : now()->format('d F Y') }}</p>
                <p style="margin: 2px 0 0 0; color: #b91c1c;">Masa Berlaku: {{ $offer->berlaku_hari }} Hari Kalender</p>
            </td>
        </tr>
    </table>

    <!-- Judul Dokumen -->
    <div class="doc-title-block">
        <h2 class="doc-title">{{ $offer->judul ?: 'Proposal Kegiatan ' . $offer->consultation->layanan }}</h2>
        <div style="font-size: 10px; color: #4b5563;">
            Disiapkan khusus untuk: <strong>{{ $offer->consultation->instansi ?: $offer->consultation->nama }}</strong>
            ({{ $offer->consultation->nama }})
        </div>
    </div>

    <!-- Ringkasan Kebutuhan -->
    <table class="info-grid" cellpadding="0" cellspacing="0">
        <tr>
            <td class="info-label">Layanan Utama</td>
            <td class="info-value">{{ $offer->consultation->layanan }}</td>
        </tr>
        <tr>
            <td class="info-label">Destinasi / Rute</td>
            <td class="info-value">{{ $offer->consultation->tujuan ?: 'Sesuai kesepakatan kegiatan' }}</td>
        </tr>
        <tr>
            <td class="info-label">Estimasi Peserta</td>
            <td class="info-value">{{ $offer->consultation->jumlah_peserta ? $offer->consultation->jumlah_peserta . ' Orang' : 'Sesuai konfirmasi rombongan' }}</td>
        </tr>
        <tr>
            <td class="info-label">Durasi &amp; Tanggal</td>
            <td class="info-value">
                {{ $offer->consultation->durasi_hari ? $offer->consultation->durasi_hari . ' Hari' : '' }}
                @if ($offer->consultation->tanggal_rencana)
                    (Rencana: {{ $offer->consultation->tanggal_rencana->format('d F Y') }})
                @endif
            </td>
        </tr>
    </table>

    <!-- Pemahaman Kebutuhan Klien -->
    @if ($offer->pemahaman)
        <div class="section-heading">Pemahaman Rencana Kegiatan</div>
        <div style="background-color: #fafafa; border: 1px solid #eee; padding: 7px 10px; border-radius: 4px; font-style: italic; color: #374151;">
            {{ $offer->pemahaman }}
        </div>
    @endif

    <!-- Rencana Hari Kegiatan (Itinerary) -->
    @if ($offer->days->isNotEmpty())
        <div class="section-heading">Rencana Hari Kegiatan (Itinerary)</div>
        @foreach ($offer->days as $day)
            <div class="day-box">
                <div class="day-title">{{ $day->judul }}</div>
                <div style="color: #4b5563;">{{ $day->isi }}</div>
            </div>
        @endforeach
    @endif

    <!-- Rincian Biaya / Anggaran -->
    <div class="section-heading">Rincian Anggaran &amp; Biaya Investasi Kegiatan</div>
    <table class="cost-table" cellpadding="0" cellspacing="0">
        <thead>
            <tr>
                <th style="width: 5%;" class="text-center">No</th>
                <th style="width: 45%;">Uraian Komponen Biaya</th>
                <th style="width: 15%;" class="text-center">Volume</th>
                <th style="width: 15%;" class="text-right">Harga Satuan (Rp)</th>
                <th style="width: 20%;" class="text-right">Subtotal (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($offer->details as $idx => $detail)
                @php
                    $subtotal = round((float) $detail->jumlah * (int) ($detail->harga_satuan ?? 0));
                @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>
                        <strong>{{ $detail->nama_item }}</strong>
                        @if ($detail->deskripsi)
                            <br><span style="font-size: 8.5px; color: #6b7280;">{{ $detail->deskripsi }}</span>
                        @endif
                    </td>
                    <td class="text-center">{{ number_format((float) $detail->jumlah, 0, ',', '.') }} {{ $detail->satuan }}</td>
                    <td class="text-right">
                        {{ $detail->harga_satuan !== null ? number_format((int) $detail->harga_satuan, 0, ',', '.') : '-' }}
                    </td>
                    <td class="text-right">
                        {{ $detail->harga_satuan !== null ? number_format((int) $subtotal, 0, ',', '.') : '-' }}
                    </td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="4" class="text-right" style="padding-right: 12px;">TOTAL ESTIMASI INVESTASI KEGIATAN</td>
                <td class="text-right">Rp {{ number_format($offer->total, 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <!-- Cakupan Fasilitas: Termasuk & Belum Termasuk -->
    <table class="two-col-table" cellpadding="0" cellspacing="0">
        <tr>
            <td>
                <div class="section-heading">Fasilitas Sudah Termasuk (Inclusions)</div>
                <div style="font-size: 9.5px; color: #374151; line-height: 1.4;">
                    {{ $offer->cakupan_termasuk ?: config('empirise.proposal.cakupan_termasuk') }}
                </div>
            </td>
            <td>
                <div class="section-heading">Belum Termasuk (Exclusions)</div>
                <div style="font-size: 9.5px; color: #374151; line-height: 1.4;">
                    {{ $offer->cakupan_tidak ?: config('empirise.proposal.cakupan_tidak') }}
                </div>
            </td>
        </tr>
    </table>

    <!-- Foto Destinasi & Galeri (CHG-05) -->
    @php
        $destPhotos = $offer->photos->where('jenis', 'destinasi');
        $galeriPhotos = $offer->photos->where('jenis', 'galeri');
    @endphp
    @if ($destPhotos->isNotEmpty())
        <div class="section-heading">Dokumentasi Destinasi</div>
        <table style="width: 100%; margin-bottom: 10px;" cellpadding="4" cellspacing="0">
            <tr>
                @foreach ($destPhotos->take(4) as $idx => $photo)
                    <td style="width: 50%; text-align: center; vertical-align: top; page-break-inside: avoid;">
                        @if (file_exists(public_path('storage/' . $photo->path)))
                            <img src="{{ public_path('storage/' . $photo->path) }}" style="max-width: 100%; max-height: 160px; border-radius: 4px;" alt="{{ $photo->keterangan ?: $photo->nama_destinasi }}">
                        @endif
                        <div style="font-size: 8.5px; color: #6b7280; margin-top: 2px;">
                            {{ $photo->nama_destinasi ?: $photo->keterangan ?: '(ilustrasi)' }}
                        </div>
                    </td>
                    @if ($idx % 2 === 1 && !$loop->last)
                        </tr><tr>
                    @endif
                @endforeach
            </tr>
        </table>
    @endif

    @if ($galeriPhotos->isNotEmpty())
        <div class="section-heading">Galeri Dokumentasi</div>
        <table style="width: 100%; margin-bottom: 10px;" cellpadding="4" cellspacing="0">
            <tr>
                @foreach ($galeriPhotos->take(6) as $idx => $photo)
                    <td style="width: 33%; text-align: center; vertical-align: top; page-break-inside: avoid;">
                        @if (file_exists(public_path('storage/' . $photo->path)))
                            <img src="{{ public_path('storage/' . $photo->path) }}" style="max-width: 100%; max-height: 120px; border-radius: 4px;" alt="{{ $photo->keterangan ?: '' }}">
                        @endif
                        @if ($photo->keterangan)
                            <div style="font-size: 8px; color: #6b7280; margin-top: 2px;">{{ $photo->keterangan }}</div>
                        @endif
                    </td>
                    @if ($idx % 3 === 2 && !$loop->last)
                        </tr><tr>
                    @endif
                @endforeach
            </tr>
        </table>
    @endif

    <!-- Keselamatan & Operasional (CHG-09) -->
    <div class="section-heading" style="page-break-inside: avoid;">Standar Keselamatan &amp; Operasional</div>
    <div style="font-size: 9.5px; color: #374151; line-height: 1.5; background-color: #f9fafb; border: 1px solid #e5e7eb; padding: 8px 12px; border-radius: 4px; page-break-inside: avoid;">
        @php
            $keselamatanItems = array_filter(array_map('trim', explode(';', $offer->keselamatan ?: config('empirise.proposal.keselamatan'))));
        @endphp
        <ul class="bullet-list" style="margin: 0;">
            @foreach ($keselamatanItems as $item)
                <li>{{ $item }}</li>
            @endforeach
        </ul>
    </div>

    <!-- Jadwal Pembayaran (3 Termin 30/40/30) -->
    @if ($offer->total > 0)
        <div class="section-heading" style="page-break-inside: avoid;">Jadwal Pembayaran</div>
        @php
            $termin = [
                ['Termin 1 — DP (30%)', 0.30, 'Setelah deal disetujui'],
                ['Termin 2 — Pelunasan Sebagian (40%)', 0.40, 'H-7 sebelum kegiatan'],
                ['Termin 3 — Pelunasan Akhir (30%)', 0.30, 'Setelah kegiatan selesai'],
            ];
        @endphp
        <table class="cost-table" cellpadding="0" cellspacing="0" style="page-break-inside: avoid;">
            <thead>
                <tr>
                    <th style="width: 45%;">Termin Pembayaran</th>
                    <th style="width: 25%;" class="text-right">Nominal (Rp)</th>
                    <th style="width: 30%;">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($termin as [$label, $pct, $ket])
                    <tr>
                        <td>{{ $label }}</td>
                        <td class="text-right">{{ number_format((int) round($offer->total * $pct), 0, ',', '.') }}</td>
                        <td>{{ $ket }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <!-- Syarat & Ketentuan -->
    <div class="section-heading" style="page-break-inside: avoid;">Syarat &amp; Ketentuan</div>
    <div style="font-size: 9px; color: #4b5563; line-height: 1.5; page-break-inside: avoid;">
        @php
            $syaratItems = array_filter(array_map('trim', explode(';', $offer->syarat ?: config('empirise.proposal.syarat'))));
        @endphp
        <ul class="bullet-list" style="margin: 0;">
            @foreach ($syaratItems as $item)
                <li>{{ $item }}</li>
            @endforeach
        </ul>
    </div>

    <!-- Catatan Khusus Admin -->
    @if ($offer->catatan_admin)
        <div style="margin-top: 8px; font-size: 9px; color: #555; page-break-inside: avoid;">
            <strong>Catatan Tambahan:</strong> {{ $offer->catatan_admin }}
        </div>
    @endif

    <!-- Pengesahan (kotak tanda tangan) -->
    <table style="width: 100%; margin-top: 20px; page-break-inside: avoid;" cellpadding="0" cellspacing="0">
        <tr>
            <td style="width: 50%; text-align: center; padding: 10px; border: 1px solid #e5e7eb; border-radius: 4px;">
                <div style="font-size: 9px; color: #6b7280; margin-bottom: 40px;">Menyetujui,</div>
                <div style="border-top: 1px solid #d1d5db; padding-top: 4px; font-size: 9.5px; font-weight: bold;">
                    {{ $offer->consultation->instansi ?: $offer->consultation->nama }}
                </div>
            </td>
            <td style="width: 10%;"></td>
            <td style="width: 50%; text-align: center; padding: 10px; border: 1px solid #e5e7eb; border-radius: 4px;">
                <div style="font-size: 9px; color: #6b7280; margin-bottom: 40px;">Hormat kami,</div>
                <div style="border-top: 1px solid #d1d5db; padding-top: 4px; font-size: 9.5px; font-weight: bold;">
                    EMPIRISE JALAN-JALAN
                </div>
            </td>
        </tr>
    </table>

    <!-- Footer / Catatan Kaki Resmi -->
    <div class="footer-note">
        <strong>PENGESAHAN DOKUMEN:</strong>
        {{ config('empirise.proposal.pengesahan', 'Persetujuan resmi dilakukan klien melalui tombol Setuju di akun Empirise. Dokumen ini bukan faktur.') }}
        <br>
        Dokumen ini diterbitkan secara elektronik oleh Sistem Operasional Empirise Jalan-Jalan pada {{ now()->format('d/m/Y H:i') }} WIB.
    </div>

</body>
</html>
