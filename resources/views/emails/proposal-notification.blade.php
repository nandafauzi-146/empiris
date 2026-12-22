@if (in_array($type, ['proposal_revisi', 'proposal_ditolak', 'proposal_deal_admin', 'proposal_kedaluwarsa'], true))
    <p>Halo Admin Empirise,</p>
@elseif ($type === 'proposal_diteruskan')
    <p>Halo,</p>
@else
    <p>Halo {{ $offer->consultation->nama }},</p>
@endif

@if ($type === 'proposal_diteruskan')
    <p>{{ $offer->consultation->nama }} membagikan proposal kegiatan <strong>{{ $offer->judul }}</strong> untuk ditinjau.</p>
    <p>Tautan ini hanya dapat digunakan untuk membaca proposal dan berlaku terbatas.</p>
    <p><a href="{{ $link }}">Buka proposal baca-saja</a></p>
    <p>Persetujuan tetap dilakukan oleh {{ $offer->consultation->nama }} melalui akunnya.</p>
@elseif (in_array($type, ['proposal_revisi', 'proposal_ditolak', 'proposal_deal_admin', 'proposal_kedaluwarsa'], true))
    <p>{{ $offer->consultation->nama }} memberikan tanggapan untuk proposal <strong>{{ $offer->judul }}</strong> versi {{ $offer->versi }}.</p>
    @if ($type === 'proposal_kedaluwarsa')
        <p>Masa berlaku proposal telah berakhir dan perlu ditindaklanjuti.</p>
    @endif
    @if ($offer->catatan_klien)
        <blockquote>{{ $offer->catatan_klien }}</blockquote>
    @endif
    <p>Silakan buka konsultasi di panel admin untuk menindaklanjuti.</p>
@else
    @if ($type === 'proposal_disetujui')
        <p>Proposal kegiatan <strong>{{ $offer->judul }}</strong> telah disetujui. Tim Empirise akan melanjutkan persiapan kegiatan Anda.</p>
    @elseif (in_array($type, ['proposal_pengingat', 'proposal_tidak_dibuka'], true))
        <p>Proposal kegiatan <strong>{{ $offer->judul }}</strong> versi {{ $offer->versi }} masih menunggu tanggapan Anda.</p>
    @else
        <p>Proposal kegiatan <strong>{{ $offer->judul }}</strong> (versi {{ $offer->versi }}) sudah siap.</p>
    @endif

    <p>
        Total investasi: <strong>Rp {{ number_format($offer->total, 0, ',', '.') }}</strong><br>
        Berlaku sampai: {{ $offer->berlaku_sampai?->locale('id')->translatedFormat('d F Y') ?? 'sesuai informasi proposal' }}
    </p>
    @if ($pdfAttached)
        <p>Proposal lengkap terlampir dalam PDF. Silakan buka lampiran untuk melihat rincian proposal.</p>
    @else
        <p><a href="{{ $link }}">Buka proposal</a></p>
        @if ($type !== 'proposal_disetujui')
            <p><a href="{{ $pdfLink }}">Unduh PDF</a></p>
        @endif
    @endif
    <p>Jika ingin berdiskusi, balas email ini atau hubungi kami melalui <a href="{{ $whatsAppLink }}">WhatsApp</a>.</p>
@endif

<p>Salam,<br>Admin Empirise</p>
