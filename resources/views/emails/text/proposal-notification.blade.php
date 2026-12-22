@if (in_array($type, ['proposal_revisi', 'proposal_ditolak', 'proposal_deal_admin', 'proposal_kedaluwarsa'], true))
Halo Admin Empirise,
@elseif ($type === 'proposal_diteruskan')
Halo,
@else
Halo {{ $offer->consultation->nama }},
@endif

@if ($type === 'proposal_diteruskan')
{{ $offer->consultation->nama }} membagikan proposal kegiatan "{{ $offer->judul }}" untuk ditinjau.
Tautan baca-saja: {{ $link }}
Persetujuan tetap dilakukan oleh {{ $offer->consultation->nama }} melalui akunnya.
@elseif (in_array($type, ['proposal_revisi', 'proposal_ditolak', 'proposal_deal_admin', 'proposal_kedaluwarsa'], true))
{{ $offer->consultation->nama }} memberikan tanggapan untuk proposal "{{ $offer->judul }}" versi {{ $offer->versi }}.
{{ $offer->catatan_klien }}
@else
Proposal kegiatan "{{ $offer->judul }}" versi {{ $offer->versi }}.
Total investasi: Rp {{ number_format($offer->total, 0, ',', '.') }}
Berlaku sampai: {{ $offer->berlaku_sampai?->locale('id')->translatedFormat('d F Y') ?? 'sesuai informasi proposal' }}
@if ($pdfAttached)
Proposal lengkap terlampir dalam PDF. Silakan buka lampiran untuk melihat rincian proposal.
@else
Buka proposal: {{ $link }}
Unduh PDF: {{ $pdfLink }}
@endif
@endif

Salam,
Admin Empirise
