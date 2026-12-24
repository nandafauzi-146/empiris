@props([
    'activeConsultation',
    'replies',
    'replyCount' => 0,
    'offers' => collect(),
    'meetings' => collect(),
    'activeDraft' => null,
    'showReplyPagination' => false,
    'contextMode' => 'show',
])

@php
    $isCancelled = $activeConsultation->status->isCancelled();
    $nextVersion = $activeDraft ? $activeDraft->versi : (((int) $offers->max('versi')) + 1);
    $initialQuoteItems = $activeDraft && $activeDraft->details->isNotEmpty()
        ? $activeDraft->details->map(fn ($detail): array => [
            'nama_item' => $detail->nama_item,
            'jumlah' => (float) $detail->jumlah == (int) $detail->jumlah ? (int) $detail->jumlah : (float) $detail->jumlah,
            'harga_satuan' => (int) ($detail->harga_satuan ?? 0),
        ])->values()->all()
        : [
            [
                'nama_item' => 'Paket '.$activeConsultation->layanan,
                'jumlah' => (int) ($activeConsultation->jumlah_peserta ?: 1),
                'harga_satuan' => 0,
            ],
        ];
    $initialQuoteTotal = collect($initialQuoteItems)->sum(
        fn (array $item): int => (int) round(((float) $item['jumlah']) * ((int) $item['harga_satuan'])),
    );
@endphp

<div class="admin-figma-workspace" data-admin-chat-workspace>
    <header class="admin-figma-header">
        <div class="admin-figma-header-main">
            <div class="admin-consultation-detail-topline">
                <a class="admin-figma-back-link" href="{{ route('admin.consultations.index') }}">
                    <span aria-hidden="true">←</span> Daftar konsultasi
                </a>
                <span class="admin-figma-code-badge">
                    <span class="sr-only">DETAIL KONSULTASI</span>
                    <span>NO.</span> {{ $activeConsultation->nomor_konsultasi }}
                </span>
                <span class="admin-figma-service-pill">{{ $activeConsultation->layanan }}</span>
            </div>

            <div class="admin-figma-title-row">
                <h1>{{ $activeConsultation->nama }}</h1>
                <div class="admin-figma-title-actions">
                    <x-consultation-status-badge :status="$activeConsultation->status" />
                    @if ($isCancelled)
                        <form class="admin-figma-reopen-form" action="{{ route('admin.consultations.reopen', $activeConsultation) }}" method="POST">
                            @csrf
                            <button class="admin-figma-reopen-btn" type="submit">Buka kembali</button>
                        </form>
                    @else
                        <form class="admin-figma-status-select-form" action="{{ route('admin.consultations.status', $activeConsultation) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <label class="sr-only" for="consultation-status-inline">Ubah status konsultasi</label>
                            <select id="consultation-status-inline" name="status" data-custom-select data-auto-submit-status>
                                @foreach (\App\Enums\KonsultasiStatus::cases() as $statusOption)
                                    <option value="{{ $statusOption->value }}" @selected($activeConsultation->status === $statusOption)>
                                        {{ $statusOption->label() }}
                                    </option>
                                @endforeach
                            </select>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </header>

    @if ($isCancelled)
        <div class="admin-figma-archive-banner" role="status">
            <span class="admin-figma-archive-dot" aria-hidden="true"></span>
            <p>Konsultasi ini berstatus <strong>Dibatalkan</strong> (arsip). Pengiriman pesan, pencatatan pertemuan, dan pembuatan penawaran baru dinonaktifkan.</p>
        </div>
    @endif

    <section class="admin-figma-summary-card" aria-labelledby="admin-summary-title">
        <h2 id="admin-summary-title" class="sr-only">Ringkasan kebutuhan</h2>
        <dl class="admin-consultation-summary-list admin-figma-summary-grid">
            <div class="admin-figma-summary-col admin-figma-col-contact">
                <dt>Kontak</dt>
                <dd>{{ $activeConsultation->email }}</dd>
                <dd>{{ $activeConsultation->telepon }}</dd>
                @if ($activeConsultation->instansi)
                    <dd>{{ $activeConsultation->instansi }}</dd>
                @endif
            </div>
            <div class="admin-figma-summary-col admin-figma-col-needs">
                <dt>Kebutuhan</dt>
                <dd>
                    {{ $activeConsultation->layanan }}{{ $activeConsultation->durasi_hari ? ', '.$activeConsultation->durasi_hari.' hari' : '' }}{{ $activeConsultation->tujuan ? ' · '.$activeConsultation->tujuan : '' }}
                </dd>
                <dd>
                    {{ $activeConsultation->rentang_budget ?: ($activeConsultation->jumlah_peserta ? $activeConsultation->jumlah_peserta.' peserta' : 'Anggaran fleksibel') }}
                    @if ($activeConsultation->tanggal_rencana)
                        · {{ $activeConsultation->tanggal_rencana->format('d/m/Y') }}
                    @endif
                </dd>
                @if ($activeConsultation->layanan === 'Rental Armada')
                    <dd>
                        {{ $activeConsultation->jenis_kendaraan ?: 'Kendaraan belum ditentukan' }}
                        · {{ $activeConsultation->lokasi_jemput ?: 'Penjemputan belum ditentukan' }}
                        @if ($activeConsultation->jam_jemput)
                            · {{ substr($activeConsultation->jam_jemput, 0, 5) }}
                        @endif
                        @if ($activeConsultation->tanggal_kembali)
                            · s/d {{ $activeConsultation->tanggal_kembali->format('d/m/Y') }}
                        @endif
                    </dd>
                    <dd class="admin-figma-rental-note">Perlu dikonfirmasi admin; permintaan ini bukan reservasi terkonfirmasi.</dd>
                @endif
            </div>
            <div class="admin-figma-summary-col admin-figma-col-notes">
                <dt>Catatan klien</dt>
                <dd>{{ $activeConsultation->cerita_kebutuhan ?: 'Tidak ada catatan kebutuhan.' }}</dd>
            </div>
        </dl>
    </section>

    <section class="admin-figma-chat-card account-consultation-chat admin-consultation-chat" data-admin-chat-pane aria-labelledby="admin-replies-title">
        <header class="admin-figma-card-header">
            <h2 id="admin-replies-title">Percakapan</h2>
            <span class="admin-figma-count-pill" data-admin-reply-count>{{ $replyCount }} pesan</span>
        </header>

        <div
            class="account-chat-log admin-figma-chat-log"
            data-admin-reply-log
            role="log"
            aria-live="polite"
            aria-relevant="additions text"
            x-data
            x-init="$nextTick(() => { $el.scrollTop = $el.scrollHeight })"
        >
            @forelse ($replies as $reply)
                @php
                    $isAdminMessage = $reply->sender?->role === \App\Enums\UserRole::Admin;
                @endphp
                <article class="account-chat-message {{ $isAdminMessage ? 'is-client' : 'is-admin' }}">
                    <div class="account-chat-bubble">
                        <p>{{ $reply->pesan }}</p>
                        <footer>
                            <span>{{ $isAdminMessage ? 'Tim Empirise' : ($reply->sender?->name ?? $activeConsultation->nama) }}</span>
                            <span aria-hidden="true">/</span>
                            <time datetime="{{ $reply->created_at->toISOString() }}">{{ $reply->created_at->locale('id')->translatedFormat('j M Y') }} · {{ $reply->created_at->format('H:i') }}</time>
                        </footer>
                    </div>
                </article>
            @empty
                <p class="account-chat-empty">Belum ada pesan. Balas untuk memulai percakapan dengan klien.</p>
            @endforelse
        </div>

        @if ($showReplyPagination && method_exists($replies, 'links'))
            <div class="admin-figma-chat-pagination">
                {{ $replies->links() }}
            </div>
        @endif

        @if ($isCancelled)
            <div class="admin-figma-readonly-bar" role="status">
                Percakapan hanya baca (read-only). Klik <strong>Buka kembali</strong> di atas jika konsultasi perlu diaktifkan kembali.
            </div>
        @else
            <form class="account-chat-form" data-admin-reply-form action="{{ route('admin.consultations.replies.store', $activeConsultation) }}" method="POST">
                @csrf
                <div class="admin-figma-composer-row">
                    <label class="sr-only" for="consultation-reply">Balas klien</label>
                    <textarea
                        id="consultation-reply"
                        name="pesan"
                        rows="1"
                        maxlength="500"
                        required
                        placeholder="Tulis pesan..."
                        aria-invalid="{{ $errors->has('pesan') ? 'true' : 'false' }}"
                        aria-describedby="{{ $errors->has('pesan') ? 'consultation-reply-error ' : '' }}consultation-reply-feedback"
                    >{{ old('pesan') }}</textarea>
                    <button class="admin-figma-send-btn" type="submit" aria-label="Kirim balasan" title="Kirim balasan">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M22 2 11 13" />
                            <path d="m22 2-7 20-4-9-9-4Z" />
                        </svg>
                    </button>
                </div>
                <div class="admin-figma-composer-meta">
                    @error('pesan')
                        <p class="form-error" id="consultation-reply-error">{{ $message }}</p>
                    @enderror
                    <p class="form-error" id="consultation-reply-feedback" data-admin-reply-feedback role="status" aria-live="polite" hidden></p>
                    <span class="admin-figma-char-counter" data-admin-reply-counter>{{ mb_strlen((string) old('pesan', '')) }}/500</span>
                </div>
            </form>
        @endif
    </section>

    <div class="admin-figma-action-grid">
        <section class="admin-figma-card" aria-labelledby="admin-meetings-title">
            <h2 id="admin-meetings-title">Jadwal pertemuan &amp; hasil diskusi</h2>

            @if ($meetings->isNotEmpty())
                <div class="admin-figma-meeting-log">
                    @foreach ($meetings as $meeting)
                        <article class="admin-figma-meeting-entry">
                            <header>
                                <strong>{{ $meeting->tanggal_pertemuan->locale('id')->translatedFormat('j M Y') }}</strong>
                                <span aria-hidden="true">/</span>
                                <span>{{ $meeting->tempat_atau_link }}</span>
                            </header>
                            <p>{{ $meeting->hasil_diskusi }}</p>
                        </article>
                    @endforeach
                </div>
            @elseif ($isCancelled)
                <p class="admin-consultation-offers-empty">Belum ada catatan pertemuan.</p>
            @endif

            @if ($isCancelled)
                <p class="admin-figma-readonly-note">Pencatatan pertemuan dinonaktifkan pada arsip yang dibatalkan.</p>
            @else
                <form class="admin-figma-meeting-form" action="{{ route('admin.consultations.meetings.store', $activeConsultation) }}" method="POST">
                    @csrf
                    <div class="admin-figma-meeting-inputs">
                        <div>
                            <label class="admin-figma-field-label" for="meeting-date">Tanggal pertemuan</label>
                            <x-date-picker name="tanggal_pertemuan" id="meeting-date" :value="old('tanggal_pertemuan')" label="Tanggal pertemuan" placeholder="Pilih tanggal..." :required="true" />
                        </div>
                        <div>
                            <label class="admin-figma-field-label" for="meeting-location">Tempat / link</label>
                            <input id="meeting-location" name="tempat_atau_link" type="text" maxlength="190" value="{{ old('tempat_atau_link') }}" placeholder="Contoh: Google Meet atau Kantor" required>
                        </div>
                    </div>
                    <div>
                        <label class="admin-figma-field-label" for="meeting-notes">Hasil diskusi</label>
                        <textarea id="meeting-notes" name="hasil_diskusi" rows="3" maxlength="2000" placeholder="Catat poin utama dan tindak lanjut..." required>{{ old('hasil_diskusi') }}</textarea>
                    </div>
                    <button class="admin-figma-meeting-submit" type="submit">Catat pertemuan</button>
                </form>
            @endif
        </section>

        <section class="admin-figma-card" aria-labelledby="admin-quote-editor-title">
            <h2 id="admin-quote-editor-title">Editor penawaran</h2>

            <form
                class="admin-figma-quote-form"
                action="{{ route('admin.consultations.quick-offer', $activeConsultation) }}"
                method="POST"
                data-quick-quote-form
            >
                @csrf
                <div class="admin-figma-quote-head" aria-hidden="true">
                    <span>Item</span>
                    <span>Qty</span>
                    <span>Harga satuan</span>
                    <span></span>
                </div>
                <div class="admin-figma-quote-items" data-quote-items>
                    @foreach ($initialQuoteItems as $index => $item)
                        <div class="admin-figma-quote-row" data-quote-row>
                            <label class="sr-only" for="quote-item-name-{{ $index }}">Nama item</label>
                            <input
                                id="quote-item-name-{{ $index }}"
                                class="admin-figma-quote-name"
                                name="items[{{ $index }}][nama_item]"
                                type="text"
                                maxlength="190"
                                value="{{ $item['nama_item'] }}"
                                placeholder="Nama item atau komponen"
                                @disabled($isCancelled)
                                required
                            >
                            <label class="sr-only" for="quote-item-qty-{{ $index }}">Jumlah</label>
                            <input
                                id="quote-item-qty-{{ $index }}"
                                class="admin-figma-quote-qty"
                                name="items[{{ $index }}][jumlah]"
                                type="number"
                                min="1"
                                step="any"
                                value="{{ $item['jumlah'] }}"
                                data-quote-qty
                                @disabled($isCancelled)
                                required
                            >
                            <label class="sr-only" for="quote-item-price-{{ $index }}">Harga satuan</label>
                            <input
                                id="quote-item-price-{{ $index }}"
                                class="admin-figma-quote-price"
                                name="items[{{ $index }}][harga_satuan]"
                                type="number"
                                min="1"
                                step="1"
                                value="{{ $item['harga_satuan'] ?: '' }}"
                                placeholder="Harga satuan"
                                data-quote-price
                                @disabled($isCancelled)
                                required
                            >
                            <button
                                class="admin-figma-quote-remove"
                                type="button"
                                data-remove-quote-item
                                aria-label="Hapus item"
                                title="Hapus item"
                                @disabled($isCancelled)
                            >
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v6M14 11v6" />
                                </svg>
                            </button>
                        </div>
                    @endforeach
                </div>

                @if (! $isCancelled)
                    <div>
                        <button class="admin-figma-add-item" type="button" data-add-quote-item>+ Tambah item</button>
                    </div>
                @endif

                <div>
                    <label class="admin-figma-field-label" for="quick-quote-note">Catatan untuk klien</label>
                    <textarea id="quick-quote-note" name="catatan_admin" rows="3" maxlength="5000" placeholder="Opsional: syarat, jadwal, atau catatan tambahan..." @disabled($isCancelled)>{{ old('catatan_admin', $activeDraft?->catatan_admin) }}</textarea>
                </div>

                <div class="admin-figma-quote-footer">
                    <div class="admin-figma-quote-total-wrap">
                        <span class="admin-figma-quote-total-label">Total</span>
                        <strong class="admin-figma-quote-total" data-quote-live-total>Rp {{ number_format($initialQuoteTotal, 0, ',', '.') }}</strong>
                    </div>
                    <button
                        class="admin-figma-quote-submit"
                        type="submit"
                        @if ($isCancelled || $activeConsultation->id_klien === null)
                            disabled
                            title="{{ $isCancelled ? 'Konsultasi berstatus Dibatalkan (arsip)' : 'Tautkan konsultasi ke akun klien dahulu' }}"
                        @endif
                    >
                        Kirim penawaran v{{ $nextVersion }}
                    </button>
                </div>

                @if ($isCancelled)
                    <p class="admin-figma-readonly-note">Penawaran baru dinonaktifkan untuk konsultasi yang dibatalkan.</p>
                @elseif ($activeConsultation->id_klien === null)
                    <p class="admin-consultation-input-hint">Tautkan konsultasi ke akun klien sebelum mengirim penawaran.</p>
                @endif
            </form>
        </section>
    </div>

    <section class="admin-figma-card admin-figma-history-card" aria-labelledby="admin-offers-title">
        <div class="admin-figma-history-heading">
            <h2 id="admin-offers-title">Riwayat penawaran</h2>
            <span class="admin-consultation-offer-count">{{ $offers->count() }} versi</span>
        </div>

        @forelse ($offers->sortByDesc('versi') as $offer)
            @php
                $offerStatusLabel = match ($offer->status) {
                    \App\Enums\PenawaranStatus::Dikirim => 'Menunggu',
                    default => $offer->status->label(),
                };
                $offerBadgeClass = match ($offer->status) {
                    \App\Enums\PenawaranStatus::Disetujui => 'is-approved',
                    \App\Enums\PenawaranStatus::Revisi => 'is-revision',
                    \App\Enums\PenawaranStatus::Dikirim => 'is-waiting',
                    default => 'is-draft',
                };
            @endphp
            <article class="admin-figma-history-version">
                <header class="admin-figma-history-version-header">
                    <p>
                        <strong>Versi {{ $offer->versi }}</strong>
                        <span aria-hidden="true">/</span>
                        <span>{{ ($offer->dikirim_at ?? $offer->created_at)?->locale('id')->translatedFormat('j M Y') }}</span>
                    </p>
                    <span class="admin-figma-history-status {{ $offerBadgeClass }}">{{ $offerStatusLabel }}</span>
                </header>

                <ul class="admin-figma-history-items">
                    @foreach ($offer->details as $detail)
                        @php
                            $qty = (float) $detail->jumlah;
                            $unitPrice = (int) ($detail->harga_satuan ?? 0);
                            $lineSubtotal = (int) round($qty * $unitPrice);
                        @endphp
                        <li>
                            <span>{{ $detail->nama_item }}</span>
                            <span>{{ number_format($qty, 0, ',', '.') }} x Rp {{ number_format($unitPrice, 0, ',', '.') }}</span>
                            <strong>Rp {{ number_format($lineSubtotal, 0, ',', '.') }}</strong>
                        </li>
                    @endforeach
                </ul>

                <div class="admin-figma-history-total">
                    <span>Total</span>
                    <strong>Rp {{ number_format((int) $offer->total, 0, ',', '.') }}</strong>
                </div>

                @if ($offer->catatan_admin)
                    <div class="admin-figma-history-note">
                        Catatan admin: {{ $offer->catatan_admin }}
                    </div>
                @endif
            </article>
        @empty
            <p class="admin-consultation-offers-empty">Belum ada penawaran.</p>
        @endforelse
    </section>
</div>
