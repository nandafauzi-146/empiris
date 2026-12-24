<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $offer->judul ?: 'Proposal Penawaran Empirise' }}</title>
    @if (! ($isPdf ?? false))
        <link rel="icon" type="image/png" href="{{ asset('images/figma/empirise-logo.png') }}">
    @endif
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
        @if (! ($isPdf ?? false))
        body {
            max-width: 794px;
            margin: 24px auto;
            padding: 32px 36px;
            background: #ffffff;
            box-shadow: 0 12px 36px rgba(26, 26, 26, 0.12);
        }
        html {
            background: #f1f5f9;
        }
        @endif
        @if (in_array($mode ?? 'preview', ['client', 'shared'], true))
        *,
        *::before,
        *::after {
            box-sizing: border-box;
        }
        body {
            max-width: 1100px;
            margin: 24px auto 120px;
            padding: 28px;
            border-radius: 16px;
        }
        .proposal-client-status {
            margin: 0 0 14px;
            padding: 12px 16px;
            border: 1px solid rgba(220, 38, 38, 0.28);
            border-radius: 10px;
            background: #fff7f7;
            color: #dc2626;
        }
        .proposal-client-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
            margin-top: 20px;
            padding: 16px;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            background: #fff;
        }
        .proposal-client-actions form {
            margin: 0;
        }
        .proposal-client-actions button,
        .proposal-action-link {
            display: inline-block;
            border: 0;
            border-radius: 999px;
            padding: 10px 16px;
            background: #dc2626;
            color: #fff;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
        }
        .proposal-client-actions .proposal-action-secondary {
            background: #f3f4f6;
            color: #1f2937;
        }
        .proposal-response-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: flex-start;
            width: 100%;
        }
        .proposal-response-actions details {
            flex: 1;
            min-width: 180px;
        }
        .proposal-response-actions summary {
            cursor: pointer;
            font-weight: 700;
            padding: 10px 12px;
        }
        .proposal-response-actions details form {
            padding: 8px;
        }
        .proposal-response-actions details button {
            margin-top: 8px;
        }
        .proposal-share-tools {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
            width: 100%;
        }
        .proposal-share-tools > form {
            display: flex;
            min-width: min(100%, 360px);
            flex: 1;
            gap: 8px;
        }
        .proposal-header-actions {
            margin-top: 6px;
        }
        .proposal-header-actions a {
            color: #dc2626;
            font-weight: 700;
        }
        .sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }
        .proposal-client-actions textarea,
        .proposal-client-actions input {
            display: block;
            width: 100%;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            padding: 8px;
            font: inherit;
        }
        .proposal-share-links {
            width: 100%;
            border-top: 1px solid #e5e7eb;
            padding-top: 10px;
        }
        .proposal-share-links button {
            margin-left: 8px;
            background: transparent;
            color: #dc2626;
            padding: 0;
        }
        .proposal-mobile-actions {
            position: fixed;
            z-index: 20;
            right: 0;
            bottom: 0;
            left: 0;
            margin: 0;
            border-radius: 14px 14px 0 0;
            box-shadow: 0 -8px 26px rgba(0, 0, 0, .12);
            max-height: 45vh;
            overflow-y: auto;
        }
        @media (min-width: 768px) {
            .proposal-mobile-actions {
                position: static;
                box-shadow: none;
            }
        }
        @media (max-width: 767px) {
            body {
                margin: 0;
                padding: 18px 14px 24px;
                border-radius: 0;
            }
            body.proposal-with-response-actions {
                padding-bottom: calc(45vh + 24px);
            }
            .proposal-cover img {
                max-height: 190px;
                object-fit: cover;
            }
            .cost-table {
                display: block;
                overflow-x: auto;
            }
            .proposal-client-actions {
                gap: 8px;
                padding: 12px;
            }
            .proposal-response-actions > form,
            .proposal-response-actions > details {
                flex: 1;
            }
            .proposal-share-tools > form {
                min-width: 100%;
            }
        }
        @endif
        .header-table {
            width: 100%;
            border-bottom: 2px solid #dc2626;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .brand-logo {
            display: block;
            width: 118px;
            max-height: 38px;
            margin-bottom: 4px;
        }
        .client-logo-label {
            display: block;
            margin-bottom: 2px;
            color: #6b7280;
            font-size: 7.5px;
            text-transform: uppercase;
        }
        .client-logo {
            display: block;
            max-width: 90px;
            max-height: 30px;
            margin: 0 0 5px;
        }
        .proposal-cover {
            margin: 0 0 14px;
            padding: 0;
        }
        .proposal-cover img {
            display: block;
            width: 100%;
            max-height: 235px;
            border-radius: 6px;
        }
        .proposal-cover figcaption {
            margin-top: 4px;
            color: #6b7280;
            font-size: 8.5px;
        }
        .brand-title {
            font-size: 20px;
            font-weight: bold;
            color: #dc2626;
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
            background-color: #fef2f2;
            border-left: 4px solid #dc2626;
            padding: 10px 14px;
            margin-bottom: 16px;
        }
        .doc-title {
            font-size: 14px;
            font-weight: bold;
            color: #dc2626;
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
            color: #dc2626;
            font-size: 11px;
            border-top: 2px solid #dc2626;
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
            color: #dc2626;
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
        .proposal-prose {
            white-space: pre-line;
        }
        body.proposal-preview-mode {
            max-width: 794px;
            margin: 0 auto;
            padding: 12px;
            background: #f1f5f9;
        }
        .proposal-sheet {
            box-sizing: border-box;
            width: 100%;
            aspect-ratio: 210 / 297;
            margin: 0 auto 12px;
            padding: 7%;
            border: 1px solid #d1d5db;
            border-radius: 4px;
            background: #fff;
            box-shadow: 0 4px 14px rgba(0, 0, 0, .08);
            color: #1a1a1a;
            font-size: 9px;
            line-height: 1.45;
            page-break-after: always;
        }
        .proposal-ending-sheet {
            page-break-after: auto;
        }
        .proposal-cover-sheet {
            position: relative;
            overflow: hidden;
            padding: 0;
        }
        .proposal-cover-image {
            height: 47%;
            overflow: hidden;
        }
        .proposal-cover-image img {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .proposal-cover-logo {
            position: absolute;
            top: 6%;
            left: 6%;
            max-width: 34%;
            max-height: 16%;
            padding: 5px;
            border-radius: 6px;
            background: #fff;
        }
        .proposal-cover-accent {
            height: 3px;
            background: #dc2626;
        }
        .proposal-cover-content {
            padding: 6% 8%;
        }
        .proposal-cover-eyebrow {
            color: #dc2626;
            font-size: 8px;
            font-weight: 700;
            letter-spacing: .15em;
        }
        .proposal-cover-title {
            margin: 6px 0 10px;
            font-size: 19px;
            font-weight: 700;
            line-height: 1.15;
        }
        .proposal-section-title {
            margin: 10px 0 5px;
            padding-left: 6px;
            border-left: 3px solid #dc2626;
            font-size: 11px;
            font-weight: 700;
        }
        .proposal-photo-grid,
        .proposal-two-columns,
        .proposal-signatures {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px;
        }
        .proposal-photo-grid td,
        .proposal-two-columns td,
        .proposal-signatures td {
            width: 50%;
            padding: 0;
            vertical-align: top;
        }
        .proposal-photo-grid img {
            display: block;
            width: 100%;
            max-height: 150px;
            border-radius: 4px;
        }
        .proposal-photo-caption {
            margin: 2px 0 0;
            color: #6b6b6b;
            font-size: 8px;
        }
        .proposal-day-title {
            margin-top: 4px;
            padding: 2px 6px;
            border-radius: 4px;
            background: #fef2f2;
            color: #dc2626;
            font-weight: 700;
        }
        .proposal-bullets {
            margin: 4px 0 8px;
            padding-left: 18px;
        }
        .proposal-bullets li {
            margin-bottom: 2px;
        }
        .proposal-cost-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8px;
        }
        .proposal-cost-table th {
            padding: 4px;
            background: #dc2626;
            color: #fff;
            text-align: left;
        }
        .proposal-cost-table td {
            padding: 4px;
            border-bottom: 1px solid #eee;
            vertical-align: top;
        }
        .proposal-total {
            display: table;
            width: 100%;
            margin-top: 4px;
            padding: 4px 6px;
            border-radius: 4px;
            background: #0a0a0a;
            color: #fff;
        }
        .proposal-total span:last-child {
            float: right;
        }
        .proposal-signature-box {
            height: 60px;
            padding: 6px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        @if ($isPdf ?? false)
        body {
            padding: 0;
        }
        .proposal-sheet {
            aspect-ratio: auto;
            margin: 0;
            padding: 18px;
            border: 0;
            border-radius: 0;
            box-shadow: none;
        }
        .proposal-cover-sheet {
            padding: 0;
        }
        .proposal-cover-image {
            height: 140mm;
        }
        @else
        .proposal-sheet {
            aspect-ratio: 210 / 297;
        }
        @endif
    </style>
</head>
<body @class([
    'proposal-with-response-actions' => ($mode ?? 'preview') === 'client'
        && $offer->status === \App\Enums\PenawaranStatus::Dikirim
        && ! $hasNewerVersion,
    'proposal-preview-mode' => ($mode ?? 'preview') === 'preview' && ! ($isPdf ?? false),
])>

    @if (($mode ?? 'preview') === 'client')
        @if (session('status'))
            <div class="proposal-client-status" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="proposal-client-status" role="alert">
                <strong>Proposal belum dapat diproses.</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    @endif

    @php
        $renderPdf = $isPdf ?? false;
        $renderMode = $mode ?? 'preview';
        $coverPhoto = $offer->photos->firstWhere('jenis', 'sampul');
        $coverImagePath = $coverPhoto
            ? 'storage/'.$coverPhoto->path
            : 'images/figma/hero-solo.png';
        $coverImageSource = $renderPdf ? public_path($coverImagePath) : asset($coverImagePath);
        $logoImagePath = $offer->logo_path ? public_path('storage/'.$offer->logo_path) : null;
        $logoImageSource = $renderPdf
            ? ($logoImagePath && file_exists($logoImagePath) ? $logoImagePath : null)
            : ($offer->logo_path ? asset('storage/'.$offer->logo_path) : null);
        $destinationPhotos = $offer->photos->where('jenis', 'destinasi')->values();
        $galleryPhotos = $offer->photos->where('jenis', 'galeri')->values();
        $clientDisplayName = $offer->consultation->nama.
            ($offer->consultation->instansi && $offer->consultation->instansi !== '-'
                ? ' - '.$offer->consultation->instansi
                : '');
        $firstPayment = intdiv($offer->total * 30, 100);
        $secondPayment = intdiv($offer->total * 40, 100);
        $lastPayment = $offer->total - $firstPayment - $secondPayment;
    @endphp

    <section class="proposal-sheet proposal-cover-sheet">
        <div class="proposal-cover-image">
            <img src="{{ $coverImageSource }}"
                 alt="{{ $coverPhoto?->keterangan ?: ($coverPhoto?->nama_destinasi ?: 'Ilustrasi kegiatan') }}">
        </div>
        @if ($logoImageSource)
            <img class="proposal-cover-logo" src="{{ $logoImageSource }}" alt="Logo biro atau klien">
        @endif
        <div class="proposal-cover-accent"></div>
        <div class="proposal-cover-content">
            <div class="proposal-cover-eyebrow">PROPOSAL KEGIATAN</div>
            <h1 class="proposal-cover-title">{{ $offer->judul ?: 'Proposal Kegiatan '.$offer->consultation->layanan }}</h1>
            @if (in_array($renderMode, ['client', 'shared'], true))
                <span class="badge">{{ $offer->status->label() }}</span>
            @endif
            @if ($renderMode === 'client')
                <p class="proposal-header-actions">
                    <a href="{{ route('account.offers.pdf', $offer) }}">Unduh PDF</a>
                </p>
            @endif
            <div style="color: #6b6b6b;">Disusun untuk</div>
            <strong style="font-size: 11px;">{{ $clientDisplayName }}</strong>
            <div style="margin-top: 6px; color: #6b6b6b;">
                Nomor {{ $offer->consultation->nomor_konsultasi }}/V{{ $offer->versi }}
                | Berlaku {{ $offer->berlaku_hari }} hari
            </div>
            @if (! $coverPhoto)
                <p class="proposal-photo-caption">Sampul ilustrasi, bukan foto dokumentasi.</p>
            @endif
        </div>
    </section>

    @php
        $sectionNumber = 1;
    @endphp
    <section class="proposal-sheet">
        <h2 class="proposal-section-title">{{ $sectionNumber++ }}. Pemahaman Kebutuhan</h2>
        <p style="margin: 0;">{{ $offer->pemahaman }}</p>

        <h2 class="proposal-section-title">{{ $sectionNumber++ }}. Destinasi dan Dokumentasi</h2>
        <table class="proposal-photo-grid" cellpadding="0" cellspacing="0">
            @if ($destinationPhotos->isNotEmpty())
                @foreach ($destinationPhotos->chunk(2) as $photoRow)
                    <tr>
                        @foreach ($photoRow as $photo)
                            <td>
                                <img src="{{ $renderPdf ? public_path('storage/'.$photo->path) : asset('storage/'.$photo->path) }}"
                                     alt="{{ $photo->nama_destinasi ?: 'Foto destinasi' }}">
                                <p class="proposal-photo-caption">
                                    {{ $photo->nama_destinasi ?: 'Destinasi' }}{{ $photo->keterangan ? ' · '.$photo->keterangan : '' }}
                                </p>
                            </td>
                        @endforeach
                        @if ($photoRow->count() === 1)
                            <td></td>
                        @endif
                    </tr>
                @endforeach
            @else
                <tr>
                    <td>
                        <img src="{{ $renderPdf ? public_path('images/figma/hero-solo.png') : asset('images/figma/hero-solo.png') }}"
                             alt="Ilustrasi {{ $offer->consultation->tujuan ?: 'kegiatan' }}">
                        <p class="proposal-photo-caption">
                            {{ $offer->consultation->tujuan ?: 'Tujuan kegiatan' }} (ilustrasi)
                        </p>
                    </td>
                    <td></td>
                </tr>
            @endif
        </table>

        @if ($galleryPhotos->isNotEmpty())
            <h2 class="proposal-section-title">{{ $sectionNumber++ }}. Galeri Dokumentasi</h2>
            <table class="proposal-photo-grid" cellpadding="0" cellspacing="0">
                @foreach ($galleryPhotos->chunk(2) as $photoRow)
                    <tr>
                        @foreach ($photoRow as $photo)
                            <td>
                                <img src="{{ $renderPdf ? public_path('storage/'.$photo->path) : asset('storage/'.$photo->path) }}"
                                     alt="{{ $photo->keterangan ?: 'Foto dokumentasi kegiatan' }}">
                                @if ($photo->keterangan)
                                    <p class="proposal-photo-caption">{{ $photo->keterangan }}</p>
                                @endif
                            </td>
                        @endforeach
                        @if ($photoRow->count() === 1)
                            <td></td>
                        @endif
                    </tr>
                @endforeach
            </table>
        @endif
    </section>

    <section class="proposal-sheet">
        <h2 class="proposal-section-title">{{ $sectionNumber++ }}. Rencana Kegiatan</h2>
        @foreach ($offer->days as $day)
            <div class="proposal-day-title">{{ $day->judul }}</div>
            <ul class="proposal-bullets">
                @foreach (preg_split('/\R/', $day->isi) as $activity)
                    @if (trim($activity) !== '')
                        <li>{{ trim($activity) }}</li>
                    @endif
                @endforeach
            </ul>
        @endforeach

        <h2 class="proposal-section-title">{{ $sectionNumber++ }}. Cakupan Layanan</h2>
        <table class="proposal-two-columns" cellpadding="0" cellspacing="0">
            <tr>
                <td>
                    <strong>Sudah termasuk</strong>
                    <ul class="proposal-bullets">
                        @foreach (preg_split('/\R/', $offer->cakupan_termasuk ?: config('empirise.proposal.cakupan_termasuk')) as $item)
                            @if (trim($item) !== '')
                                <li>{{ trim($item) }}</li>
                            @endif
                        @endforeach
                    </ul>
                </td>
                <td>
                    <strong>Belum termasuk</strong>
                    <ul class="proposal-bullets">
                        @foreach (preg_split('/\R/', $offer->cakupan_tidak ?: config('empirise.proposal.cakupan_tidak')) as $item)
                            @if (trim($item) !== '')
                                <li>{{ trim($item) }}</li>
                            @endif
                        @endforeach
                    </ul>
                </td>
            </tr>
        </table>

        <h2 class="proposal-section-title">{{ $sectionNumber++ }}. Keselamatan dan Operasional</h2>
        <ul class="proposal-bullets">
            @foreach (preg_split('/\R/', $offer->keselamatan ?: config('empirise.proposal.keselamatan')) as $item)
                @if (trim($item) !== '')
                    <li>{{ trim($item) }}</li>
                @endif
            @endforeach
        </ul>
    </section>

    <section class="proposal-sheet proposal-ending-sheet">
        <h2 class="proposal-section-title">{{ $sectionNumber++ }}. Rincian Biaya</h2>
        <table class="proposal-cost-table" cellpadding="0" cellspacing="0">
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Jumlah</th>
                    <th style="text-align: right;">Harga satuan</th>
                    <th style="text-align: right;">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($offer->details as $detail)
                    @php
                        $subtotal = round((float) $detail->jumlah * (int) ($detail->harga_satuan ?? 0));
                    @endphp
                    <tr>
                        <td>
                            <strong>{{ $detail->nama_item }}</strong>
                            @if ($detail->deskripsi)
                                <br><span style="color: #6b6b6b;">{{ $detail->deskripsi }}</span>
                            @endif
                        </td>
                        <td>{{ number_format((float) $detail->jumlah, 0, ',', '.') }} {{ $detail->satuan }}</td>
                        <td style="text-align: right;">
                            {{ $detail->harga_satuan !== null ? 'Rp '.number_format((int) $detail->harga_satuan, 0, ',', '.') : 'Belum ditentukan' }}
                        </td>
                        <td style="text-align: right;">
                            {{ $detail->harga_satuan !== null ? 'Rp '.number_format((int) $subtotal, 0, ',', '.') : 'Belum ditentukan' }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="proposal-total">
            <span><strong>TOTAL INVESTASI</strong></span>
            <span><strong>Rp {{ number_format($offer->total, 0, ',', '.') }}</strong></span>
        </div>

        @if ($renderMode !== 'shared')
            <h2 class="proposal-section-title">{{ $sectionNumber++ }}. Jadwal Pembayaran</h2>
            @if ($renderMode === 'client' && $offer->status === \App\Enums\PenawaranStatus::Disetujui && $offer->project?->terms?->isNotEmpty())
                <table class="proposal-cost-table" cellpadding="0" cellspacing="0">
                    <thead>
                        <tr><th>Termin</th><th>Jatuh tempo</th><th>Nominal</th><th>Status</th><th>Bukti</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($offer->project->terms as $term)
                            <tr>
                                <td>{{ $term->nama }}</td>
                                <td>{{ $term->jatuh_tempo->locale('id')->translatedFormat('d F Y') }}</td>
                                <td>Rp {{ number_format($term->nominal, 0, ',', '.') }}</td>
                                <td>{{ $term->status === 'lunas' ? 'Lunas' : ($term->status === 'menunggu_verifikasi' ? 'Menunggu verifikasi' : 'Belum bayar') }}</td>
                                <td>
                                    @if ($term->status !== 'lunas')
                                        <form action="{{ route('api.payment-proofs.store', $term) }}" method="POST" enctype="multipart/form-data">
                                            @csrf
                                            <label class="sr-only" for="proposal-proof-{{ $term->id_termin }}">Unggah bukti untuk {{ $term->nama }}</label>
                                            <input id="proposal-proof-{{ $term->id_termin }}" type="file" name="bukti" accept="image/jpeg,image/png,.jpg,.jpeg,.png" required>
                                            <button class="proposal-action-link" type="submit">Unggah bukti</button>
                                        </form>
                                    @else
                                        Selesai
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <p><a href="{{ route('account.projects.index') }}">Lihat proyek dan pembayaran</a></p>
            @else
                <ul class="proposal-bullets">
                    <li>Termin 1 - Uang muka 30%: Rp {{ number_format($firstPayment, 0, ',', '.') }}</li>
                    <li>Termin 2 - 40%: Rp {{ number_format($secondPayment, 0, ',', '.') }}</li>
                    <li>Termin 3 - Pelunasan 30%: Rp {{ number_format($lastPayment, 0, ',', '.') }}</li>
                </ul>
                <p class="proposal-photo-caption">Pembayaran melalui transfer. Bukti bayar diunggah di akun klien dan diverifikasi admin.</p>
            @endif
        @endif

        <h2 class="proposal-section-title">{{ $sectionNumber++ }}. Syarat dan Ketentuan</h2>
        <ul class="proposal-bullets">
            @foreach (preg_split('/\R/', $offer->syarat ?: config('empirise.proposal.syarat')) as $term)
                @if (trim($term) !== '')
                    <li>{{ trim($term) }}</li>
                @endif
            @endforeach
        </ul>

        <h2 class="proposal-section-title">{{ $sectionNumber++ }}. Pengesahan</h2>
        <table class="proposal-signatures" cellpadding="0" cellspacing="0">
            <tr>
                <td><div class="proposal-signature-box">Hormat kami<br><strong>Empirise Jalan-Jalan</strong></div></td>
                <td><div class="proposal-signature-box">Disetujui oleh<br><strong>{{ $clientDisplayName }}</strong></div></td>
            </tr>
        </table>
        <p class="proposal-photo-caption">
            {{ config('empirise.proposal.pengesahan', 'Persetujuan resmi dilakukan klien melalui tombol Setuju di akun Empirise. Dokumen ini bukan faktur.') }}
        </p>
    </section>

    @if ($renderMode === 'shared')
        <div class="proposal-client-status">
            Persetujuan dilakukan oleh {{ $sharedClientName }} melalui akunnya. Tautan ini hanya untuk membaca proposal.
        </div>
    @elseif ($renderMode === 'client')
        @if ($hasNewerVersion && isset($newerOffer))
            <div class="proposal-client-status">
                Ada versi {{ $newerOffer->versi }} yang lebih baru.
                <a href="{{ route('account.offers.show', $newerOffer) }}">Buka versi terbaru</a>
            </div>
        @elseif ($hasNewerVersion)
            <div class="proposal-client-status">
                Versi baru sedang disiapkan oleh Empirise. Anda akan diberi tahu saat proposal tersedia.
            </div>
        @endif
        @if ($offer->berlaku_sampai?->lt(today()))
            <div class="proposal-client-status">Proposal sudah melewati masa berlaku. Hubungi kami untuk pembaruan.</div>
        @endif

        @if ($offer->status === \App\Enums\PenawaranStatus::Dikirim)
            @if ($hasNewerVersion)
                <div class="proposal-client-status">
                    <span>Versi ini sudah digantikan oleh proposal terbaru.</span>
                </div>
            @else
                <section class="proposal-client-actions" aria-label="Tanggapan proposal">
                    <div class="proposal-response-actions proposal-mobile-actions">
                        <form action="{{ route('api.offers.respond', $offer) }}" method="POST"
                              data-confirm="Setujui {{ $offer->judul }} untuk tanggal {{ $offer->consultation->tanggal_rencana?->locale('id')->translatedFormat('d F Y') ?? 'sesuai konfirmasi kegiatan' }} dengan total Rp {{ number_format($offer->total, 0, ',', '.') }}? Termin pertama sebesar Rp {{ number_format(intdiv($offer->total * 30, 100), 0, ',', '.') }} akan dibuat. Dengan menyetujui, kegiatan akan dijadwalkan dan tagihan termin dibuat.">
                        @csrf
                            <input type="hidden" name="aksi" value="setuju">
                            <button type="submit" @disabled($offer->berlaku_sampai?->lt(today()))>Setuju</button>
                        </form>
                        <details @if ($errors->has('catatan') && old('aksi') === 'revisi') open @endif>
                            <summary>Negosiasi / minta revisi</summary>
                            <form action="{{ route('api.offers.respond', $offer) }}" method="POST">
                                @csrf
                                <input type="hidden" name="aksi" value="revisi">
                                <label for="proposal-revision-note">Catatan revisi atau tawaran harga</label>
                                <textarea id="proposal-revision-note" name="catatan" rows="2" maxlength="1000" required placeholder="Catatan revisi atau tawaran harga Anda">{{ old('aksi') === 'revisi' ? old('catatan') : '' }}</textarea>
                                <button class="proposal-action-secondary" type="submit">Kirim catatan</button>
                            </form>
                        </details>
                        <details>
                            <summary>Tolak proposal</summary>
                            <form action="{{ route('api.offers.respond', $offer) }}" method="POST"
                                  data-confirm="Apakah Anda yakin ingin menolak proposal ini?">
                                @csrf
                                <input type="hidden" name="aksi" value="tolak">
                                <label for="proposal-rejection-note">Alasan (opsional)</label>
                                <textarea id="proposal-rejection-note" name="catatan" rows="2" maxlength="1000" placeholder="Alasan menolak proposal">{{ old('aksi') === 'tolak' ? old('catatan') : '' }}</textarea>
                                <button class="proposal-action-secondary" type="submit">Konfirmasi penolakan</button>
                            </form>
                        </details>
                    </div>
                    @if ($offer->berlaku_sampai?->lt(today()))
                        <p>Proposal sudah melewati masa berlaku. Setuju tidak tersedia; hubungi kami untuk pembaruan.</p>
                    @endif
                    <div class="proposal-share-tools">
                        <form action="{{ route('account.offers.share', $offer) }}" method="POST">
                            @csrf
                            <label class="sr-only" for="proposal-share-email">Email atasan atau penerima</label>
                            <input id="proposal-share-email" type="email" name="email" maxlength="255" required placeholder="Email atasan atau penerima">
                            <button class="proposal-action-secondary" type="submit">Bagikan ke atasan</button>
                        </form>
                    @if ($offer->shareLinks->isNotEmpty())
                        <div class="proposal-share-links">
                            <strong>Tautan yang dibagikan</strong>
                            @foreach ($offer->shareLinks as $link)
                                <div>
                                    {{ $link->ke_email }} · {{ $link->isActive() ? 'Aktif' : 'Tidak aktif' }}
                                    @if ($link->isActive())
                                        <form action="{{ route('account.offers.links.destroy', $link) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit">Cabut</button>
                                        </form>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                    </div>
                </section>
            @endif
        @elseif ($offer->status === \App\Enums\PenawaranStatus::Disetujui)
            <div class="proposal-client-status">
                Anda menyetujui pada {{ $offer->disetujui_at?->locale('id')->translatedFormat('d F Y H:i') }}.
                @if ($offer->project)
                    Kegiatan dijadwalkan {{ $offer->project->tgl_mulai?->locale('id')->translatedFormat('d F Y') }}.
                @endif
            </div>
        @elseif ($offer->status === \App\Enums\PenawaranStatus::Revisi)
            <div class="proposal-client-status">Revisi diminta pada {{ $offer->ditanggapi_at?->locale('id')->translatedFormat('d F Y H:i') }}, menunggu versi baru dari Empirise.</div>
        @elseif ($offer->status === \App\Enums\PenawaranStatus::Ditolak)
            <div class="proposal-client-status">Proposal ini sudah ditolak.</div>
        @endif
    @endif

    @if ($renderMode === 'client')
        <script>
            document.addEventListener('submit', (event) => {
                const form = event.target;
                const message = form instanceof HTMLFormElement ? form.dataset.confirm : null;

                if (message && !window.confirm(message)) {
                    event.preventDefault();
                }
            });
        </script>
    @endif

</body>
</html>
