@extends('layouts.account')

@section('title', 'Detail konsultasi — Empirise Jalan-Jalan')
@section('meta_description', 'Detail konsultasi Anda bersama Empirise.')

@section('account-content')
    <header class="account-panel-header account-detail-header">
        <a class="account-back-link" href="{{ route('account.consultations.index') }}">← Kembali ke ringkasan</a>
    </header>

    @if (session('status'))
        <p class="account-status" role="status">{{ session('status') }}</p>
    @endif

    @php
        $latestReply = $replies->last();
        $waitingForClient = $latestReply?->sender?->role === \App\Enums\UserRole::Admin;
        $activeStep = match (true) {
            $project?->status === 'selesai' => 5,
            $project !== null => 4,
            $consultation->status === \App\Enums\KonsultasiStatus::Deal => 3,
            $consultation->status === \App\Enums\KonsultasiStatus::Penawaran => 2,
            default => 1,
        };
    @endphp

    <div class="account-detail-content">
        <div class="account-chat-notice">
            Pantau konsultasi dan negosiasi di sini lewat percakapan dengan tim. Jika penawaran tersedia, Anda juga bisa menggunakan tombol tanggapan pada penawaran.
        </div>

        <section class="account-chat-overview" aria-label="Ringkasan konsultasi">
            <div class="account-chat-overview-copy">
                <p class="account-consultation-reference">
                    {{ $consultation->nomor_konsultasi }}
                    <span aria-hidden="true">/</span>
                    <time datetime="{{ $consultation->created_at->toDateString() }}">
                        {{ $consultation->created_at->locale('id')->translatedFormat('j M Y') }}
                    </time>
                </p>
                <h1>{{ $consultation->layanan }}</h1>
                <p class="account-chat-summary">
                    @if ($consultation->durasi_hari)
                        {{ $consultation->durasi_hari }} hari
                    @endif
                    @if ($consultation->jumlah_peserta)
                        <span aria-hidden="true">·</span> {{ number_format($consultation->jumlah_peserta, 0, ',', '.') }} orang
                    @endif
                    @if ($consultation->tujuan)
                        <span aria-hidden="true">·</span> {{ $consultation->tujuan }}
                    @endif
                </p>
            </div>
            <div class="account-chat-overview-actions">
                <x-consultation-status-badge :status="$consultation->status" />
                @if ($consultation->status->isCancelled())
                    <a
                        class="account-reconsult-btn"
                        href="{{ route('account.consultations.create', ['ulangi' => $consultation->getKey()]) }}"
                    >
                        Konsultasi ulang
                    </a>
                @elseif ($consultation->status->canBeCancelled())
                    <form action="{{ route('account.consultations.cancel', $consultation) }}" method="POST">
                        @csrf
                        <button class="account-cancel-action" type="submit">Batalkan konsultasi</button>
                    </form>
                @endif
            </div>
        </section>

        <section class="account-chat-progress" aria-label="Tahapan konsultasi">
            <ol>
                @foreach (['Konsultasi', 'Penawaran', 'Setuju', 'Pembayaran', 'Selesai'] as $step => $label)
                    @php
                        $stepNumber = $step + 1;
                    @endphp
                    <li class="{{ $stepNumber < $activeStep ? 'is-complete' : '' }} {{ $stepNumber === $activeStep ? 'is-current' : '' }}"
                        aria-current="{{ $stepNumber === $activeStep ? 'step' : 'false' }}">
                        <span>{{ $stepNumber }}. {{ $label }}</span>
                    </li>
                @endforeach
            </ol>
            <p>
                Langkah berikutnya:
                <strong>{{ $waitingForClient ? 'menunggu Anda' : 'menunggu Empirise' }}</strong>
            </p>
        </section>

        <section class="account-detail-card account-chat-card account-figma-chat-card" aria-labelledby="consultation-replies-title">
            <header class="admin-figma-card-header">
                <h2 id="consultation-replies-title">Percakapan dengan Empirise</h2>
                <span class="admin-figma-count-pill">{{ $replies->total() }} pesan</span>
            </header>

            <div
                class="account-chat-log account-figma-chat-log"
                role="log"
                aria-live="polite"
                aria-relevant="additions text"
                x-data
                x-init="$nextTick(() => { $el.scrollTop = $el.scrollHeight })"
            >
                @forelse ($replies as $reply)
                    @php
                        $isClientMessage = $reply->id_pengirim === auth()->id();
                    @endphp
                    <article class="account-chat-message {{ $isClientMessage ? 'is-client' : 'is-admin' }}">
                        <div class="account-chat-bubble">
                            <p>{{ $reply->pesan }}</p>
                            <footer>
                                <span>{{ $isClientMessage ? 'Anda' : ($reply->sender?->role === \App\Enums\UserRole::Admin ? 'Tim Empirise' : ($reply->sender?->name ?? 'Tim Empirise')) }}</span>
                                <span aria-hidden="true">/</span>
                                <time datetime="{{ $reply->created_at->toISOString() }}">{{ $reply->created_at->locale('id')->translatedFormat('j M Y') }} · {{ $reply->created_at->format('H:i') }}</time>
                            </footer>
                        </div>
                    </article>
                    @if ($replies->currentPage() === 1 && $loop->first && $isClientMessage)
                        <p class="account-chat-system-message">Konsultasi sudah dikirim. Tim Empirise akan membalas di percakapan ini.</p>
                    @endif
                @empty
                    <p class="account-chat-empty">Belum ada pesan. Tulis pesan untuk memulai percakapan dengan tim Empirise.</p>
                @endforelse
            </div>

            @if ($replies->hasPages())
                <div class="account-figma-chat-pagination">
                    {{ $replies->links() }}
                </div>
            @endif

            @if ($consultation->status->isCancelled())
                <div class="admin-figma-readonly-bar" role="status">
                    Percakapan diarsipkan karena konsultasi telah dibatalkan. Gunakan tombol <strong>Konsultasi ulang</strong> untuk membuat pengajuan baru.
                </div>
            @else
                <form class="account-chat-form" data-client-reply-form action="{{ route('account.consultations.replies.store', $consultation) }}" method="POST">
                    @csrf
                    <div class="admin-figma-composer-row">
                        <label class="sr-only" for="consultation-reply">Tulis pesan ke Empirise</label>
                        <textarea
                            id="consultation-reply"
                            name="pesan"
                            rows="1"
                            maxlength="500"
                            required
                            placeholder="Tulis pesan..."
                            aria-invalid="{{ $errors->has('pesan') ? 'true' : 'false' }}"
                            @if ($errors->has('pesan')) aria-describedby="consultation-reply-error" @endif
                        >{{ old('pesan') }}</textarea>
                        <button class="admin-figma-send-btn" type="submit" aria-label="Kirim pesan" title="Kirim pesan">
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
                        <span class="admin-figma-char-counter" data-client-reply-counter>{{ mb_strlen((string) old('pesan', '')) }}/500</span>
                    </div>
                </form>
            @endif
        </section>

        <div class="account-chat-status">
            @if ($consultation->status === \App\Enums\KonsultasiStatus::Batal)
                Konsultasi ini telah dibatalkan.
            @elseif ($consultation->status === \App\Enums\KonsultasiStatus::Deal)
                Deal tercatat. Pantau tahap pembayaran dan proyek melalui menu Proyek &amp; Pembayaran.
            @elseif ($consultation->status === \App\Enums\KonsultasiStatus::Penawaran)
                Penawaran sudah tersedia. Tinjau penawaran di bawah atau lanjutkan diskusi melalui percakapan.
            @else
                Menunggu balasan dari tim Empirise. Pesan baru Anda akan muncul di percakapan ini.
            @endif
        </div>

        <details class="account-detail-card account-chat-details">
            <summary>Ringkasan kebutuhan</summary>
            <dl class="account-detail-list">
                <div><dt>Nama</dt><dd>{{ $consultation->nama }}</dd></div>
                <div><dt>Email</dt><dd>{{ $consultation->email }}</dd></div>
                <div><dt>Telepon</dt><dd>{{ $consultation->telepon }}</dd></div>
                @if ($consultation->instansi)
                    <div><dt>Instansi</dt><dd>{{ $consultation->instansi }}</dd></div>
                @endif
                <div><dt>Destinasi</dt><dd>{{ $consultation->tujuan ?: 'Belum ditentukan' }}</dd></div>
                <div><dt>Jumlah peserta</dt><dd>{{ $consultation->jumlah_peserta ?: 'Belum ditentukan' }}</dd></div>
                <div><dt>Durasi</dt><dd>{{ $consultation->durasi_hari ? $consultation->durasi_hari.' hari' : 'Belum ditentukan' }}</dd></div>
                <div><dt>Tanggal rencana</dt><dd>{{ $consultation->tanggal_rencana?->format('d/m/Y') ?: 'Belum ditentukan' }}</dd></div>
                @if ($consultation->layanan === 'Rental Armada')
                    <div><dt>Jenis kendaraan</dt><dd>{{ $consultation->jenis_kendaraan ?: 'Belum ditentukan' }}</dd></div>
                    <div><dt>Lokasi penjemputan</dt><dd>{{ $consultation->lokasi_jemput ?: 'Belum ditentukan' }}</dd></div>
                    <div><dt>Jam penjemputan</dt><dd>{{ $consultation->jam_jemput ? substr($consultation->jam_jemput, 0, 5) : 'Belum ditentukan' }}</dd></div>
                    <div><dt>Tanggal kembali</dt><dd>{{ $consultation->tanggal_kembali?->format('d/m/Y') ?: 'Belum ditentukan' }}</dd></div>
                    <div><dt>Konfirmasi armada</dt><dd>Menunggu konfirmasi ketersediaan dari tim Empirise</dd></div>
                @endif
                @if ($consultation->minat)
                    <div><dt>Minat</dt><dd>{{ $consultation->minat }}</dd></div>
                @endif
                @if ($consultation->cerita_kebutuhan)
                    <div><dt>Catatan kebutuhan</dt><dd>{{ $consultation->cerita_kebutuhan }}</dd></div>
                @endif
            </dl>
        </details>

        @foreach ($offers as $offer)
            <article class="account-detail-card account-chat-offer" @if ($loop->first) id="penawaran" @endif aria-labelledby="offer-{{ $offer->id_penawaran }}">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 id="offer-{{ $offer->id_penawaran }}">Penawaran versi {{ $offer->versi }}</h2>
                        @if ($offer->judul)
                            <p class="text-copy">{{ $offer->judul }}</p>
                        @endif
                        <p class="text-copy">Status: <span class="font-semibold">{{ $offer->status->label() }}</span></p>
                    </div>
                    <div>
                        <a href="{{ route('account.offers.pdf', $offer) }}" class="button-secondary text-xs inline-flex items-center gap-1.5" target="_blank">
                            <svg class="w-4 h-4 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                            <span>Unduh Dokumen PDF</span>
                        </a>
                    </div>
                </div>

                <div class="mt-4 overflow-x-auto">
                    <table class="w-full border-collapse text-left text-sm">
                        <caption class="sr-only">Rincian dan subtotal penawaran versi {{ $offer->versi }}</caption>
                        <thead class="text-[11px] font-medium uppercase tracking-wide text-gray-500">
                            <tr>
                                <th class="px-2 py-2" scope="col">Item</th>
                                <th class="px-2 py-2" scope="col">Jumlah</th>
                                <th class="px-2 py-2 text-right" scope="col">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($offer->details as $detail)
                                @php
                                    $subtotal = $detail->harga_satuan !== null ? round((float) $detail->jumlah * (int) $detail->harga_satuan) : null;
                                @endphp
                                <tr class="border-t border-gray-200">
                                    <td class="break-words px-2 py-2 text-gray-900">
                                        {{ $detail->nama_item }}
                                        @if ($detail->deskripsi)
                                            <span class="mt-1 block text-xs font-normal text-gray-600">{{ $detail->deskripsi }}</span>
                                        @endif
                                    </td>
                                    <td class="break-words px-2 py-2 text-gray-700">
                                        {{ number_format((float) $detail->jumlah, 0, ',', '.') }} {{ $detail->satuan }}
                                    </td>
                                    <td class="break-words px-2 py-2 text-right text-gray-900">
                                        {{ $subtotal !== null ? 'Rp '.number_format((int) $subtotal, 0, ',', '.') : '—' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="border-t border-gray-200 bg-gray-50">
                            <tr>
                                <td class="px-2 py-2 font-semibold text-gray-900" colspan="2">Total</td>
                                <td class="px-2 py-2 text-right font-semibold text-gray-900">Rp {{ number_format($offer->total, 0, ',', '.') }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                @if ($offer->status === \App\Enums\PenawaranStatus::Dikirim)
                    <details class="mt-3 text-sm text-gray-600">
                        <summary class="cursor-pointer">Perlu persetujuan atasan? <span class="font-semibold text-red-700">Teruskan ke email atasan</span></summary>
                        <form class="mt-3 flex flex-wrap gap-2" action="{{ route('account.offers.share', $offer) }}" method="POST">
                            @csrf
                            <label class="sr-only" for="offer-share-email-{{ $offer->id_penawaran }}">Email atasan</label>
                            <input class="min-w-0 flex-1 rounded-xl border border-gray-300 px-3 py-2 text-sm" id="offer-share-email-{{ $offer->id_penawaran }}" type="email" name="email" maxlength="255" required placeholder="Email atasan">
                            <button class="button-secondary" type="submit">Kirim tautan</button>
                        </form>
                    </details>
                    <div class="mt-3 flex flex-wrap items-start gap-3">
                        <form action="{{ route('api.offers.respond', $offer) }}" method="POST" data-offer-response>
                            @csrf
                            <input type="hidden" name="aksi" value="setuju">
                            <button class="account-primary-action" type="submit">Setuju dan Lanjutkan</button>
                        </form>
                        <details @if ($errors->has('catatan') && old('aksi') === 'revisi') open @endif>
                            <summary class="account-cancel-action cursor-pointer list-none">Minta Revisi</summary>
                            <form class="mt-3" action="{{ route('api.offers.respond', $offer) }}" method="POST" data-offer-response>
                                @csrf
                                <input type="hidden" name="aksi" value="revisi">
                                <label class="sr-only" for="revision-note-{{ $offer->id_penawaran }}">Catatan revisi</label>
                                <textarea id="revision-note-{{ $offer->id_penawaran }}" name="catatan" maxlength="2000" placeholder="Catatan revisi (wajib)" required>{{ old('aksi') === 'revisi' ? old('catatan') : '' }}</textarea>
                                @error('catatan')
                                    <p class="form-error">{{ $message }}</p>
                                @enderror
                                <button class="account-cancel-action mt-2" type="submit">Kirim revisi</button>
                            </form>
                        </details>
                        <details class="basis-full text-sm">
                            <summary class="w-fit cursor-pointer text-gray-600">Pilihan lain</summary>
                            <form class="mt-2" action="{{ route('api.offers.respond', $offer) }}" method="POST" data-offer-response>
                                @csrf
                                <input type="hidden" name="aksi" value="tolak">
                                <button class="account-cancel-action" type="submit">Tolak penawaran</button>
                            </form>
                        </details>
                    </div>
                @endif
                @if ($offer->pemahaman || $offer->days->isNotEmpty() || $offer->catatan_admin || $offer->catatan_klien)
                    <details class="mt-3">
                        <summary class="w-fit cursor-pointer text-sm font-semibold text-gray-700">Lihat gambaran kegiatan dan catatan</summary>
                        <div class="mt-3 grid gap-3">
                            @if ($offer->pemahaman)
                                <div class="rounded-xl border border-red-100 bg-red-50/50 p-3 text-sm text-gray-800">
                                    <strong>Pemahaman Rencana Kegiatan</strong>
                                    <p class="mt-1 whitespace-pre-line">{{ $offer->pemahaman }}</p>
                                </div>
                            @endif
                            @if ($offer->days->isNotEmpty())
                                <div>
                                    <h3 class="mb-1 text-xs font-bold uppercase tracking-wider text-gray-700">Rencana Hari Kegiatan</h3>
                                    <div class="grid gap-2">
                                        @foreach ($offer->days as $day)
                                            <div class="rounded-lg border border-gray-200 bg-gray-50 p-3 text-sm">
                                                <strong class="text-gray-900">{{ $day->judul }}:</strong>
                                                <span class="whitespace-pre-line text-gray-700">{{ $day->isi }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                            @if ($offer->catatan_admin)
                                <p class="text-copy">{{ $offer->catatan_admin }}</p>
                            @endif
                            @if ($offer->catatan_klien)
                                <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
                                    <strong>Catatan Permintaan Revisi / Negosiasi Anda:</strong>
                                    <p class="mt-1">{{ $offer->catatan_klien }}</p>
                                </div>
                            @endif
                        </div>
                    </details>
                @endif
            </article>
        @endforeach

    </div>
@endsection
