@extends('layouts.admin')

@section('title', 'Detail konsultasi — Admin Empirise')
@section('meta_description', 'Tinjau dan balas konsultasi klien Empirise.')

@section('content')
    <div class="admin-consultation-page">
        <header class="admin-consultation-detail-header">
            <div class="admin-consultation-detail-topline">
                <a class="admin-consultation-back-link" href="{{ route('admin.consultations.index') }}">
                    <span aria-hidden="true">←</span> Semua konsultasi
                </a>
                <x-consultation-status-badge :status="$consultation->status" />
            </div>
            <div class="admin-consultation-detail-identity">
                <p class="admin-consultation-detail-kicker">DETAIL KONSULTASI</p>
                <h1>{{ $consultation->nama }}</h1>
                <div class="admin-consultation-detail-meta" aria-label="Nomor dan layanan konsultasi">
                    <span class="admin-consultation-reference">
                        <span>NO.</span> {{ $consultation->nomor_konsultasi }}
                    </span>
                    <span class="admin-consultation-service">{{ $consultation->layanan }}</span>
                </div>
            </div>
        </header>

        <div class="admin-consultation-workspace">
            <section class="account-detail-card account-chat-card admin-consultation-chat" aria-labelledby="admin-replies-title">
                <header class="admin-consultation-section-heading">
                    <div>
                        <h2 id="admin-replies-title">Percakapan</h2>
                        <p>Balas langsung kepada klien. Maksimal 500 karakter per pesan.</p>
                    </div>
                    <span class="admin-consultation-message-count" data-admin-reply-count>{{ $replies->total() }} pesan</span>
                </header>
                <div class="account-chat-log" data-admin-reply-log role="log" aria-live="polite" aria-relevant="additions text"
                     x-data x-init="$nextTick(() => { $el.scrollTop = $el.scrollHeight })">
                    @forelse ($replies as $reply)
                        @php
                            $isAdminMessage = $reply->sender?->role === \App\Enums\UserRole::Admin;
                        @endphp
                        <article class="account-chat-message {{ $isAdminMessage ? 'is-client' : 'is-admin' }}">
                            <div class="account-chat-bubble">
                                <p>{{ $reply->pesan }}</p>
                                <footer>
                                    <span>{{ $isAdminMessage ? 'Tim Empirise' : ($reply->sender?->name ?? 'Pengguna') }}</span>
                                    <span aria-hidden="true">·</span>
                                    <time datetime="{{ $reply->created_at->toISOString() }}">{{ $reply->created_at->format('H:i') }}</time>
                                </footer>
                            </div>
                        </article>
                    @empty
                        <p class="account-chat-empty">Belum ada pesan. Balas untuk memulai percakapan dengan klien.</p>
                    @endforelse
                </div>
                {{ $replies->links() }}

                <form class="account-chat-form" data-admin-reply-form action="{{ route('admin.consultations.replies.store', $consultation) }}" method="POST">
                    @csrf
                    <div class="admin-consultation-reply-input">
                        <label class="sr-only" for="consultation-reply">Balas klien</label>
                        <textarea id="consultation-reply" name="pesan" rows="1" maxlength="500" required placeholder="Tulis balasan ke klien..." aria-invalid="{{ $errors->has('pesan') ? 'true' : 'false' }}" aria-describedby="consultation-reply-hint{{ $errors->has('pesan') ? ' consultation-reply-error' : '' }} consultation-reply-feedback">{{ old('pesan') }}</textarea>
                        <p class="admin-consultation-input-hint" id="consultation-reply-hint">Maksimal 500 karakter.</p>
                        @error('pesan')
                            <p class="form-error" id="consultation-reply-error">{{ $message }}</p>
                        @enderror
                        <p class="form-error" id="consultation-reply-feedback" data-admin-reply-feedback role="status" aria-live="polite" hidden></p>
                    </div>
                    <button class="account-primary-action" type="submit">Kirim balasan</button>
                </form>
            </section>

            <aside class="account-detail-card admin-consultation-summary" aria-labelledby="admin-summary-title">
                <header class="admin-consultation-section-heading">
                    <div>
                        <span class="admin-consultation-section-kicker">PROFIL KONSULTASI</span>
                        <h2 id="admin-summary-title">Ringkasan kebutuhan</h2>
                        <p>Informasi utama untuk menyiapkan penawaran yang sesuai.</p>
                    </div>
                </header>
                <dl class="account-detail-list admin-consultation-summary-list">
                    <div><dt>Email</dt><dd>{{ $consultation->email }}</dd></div>
                    <div><dt>Telepon</dt><dd>{{ $consultation->telepon }}</dd></div>
                    <div><dt>Instansi</dt><dd>{{ $consultation->instansi ?: 'Tidak dicantumkan' }}</dd></div>
                    <div><dt>Destinasi</dt><dd>{{ $consultation->tujuan ?: 'Belum ditentukan' }}</dd></div>
                    <div><dt>Jumlah peserta</dt><dd>{{ $consultation->jumlah_peserta ?: 'Belum ditentukan' }}</dd></div>
                    <div><dt>Durasi</dt><dd>{{ $consultation->durasi_hari ? $consultation->durasi_hari.' hari' : 'Belum ditentukan' }}</dd></div>
                    <div><dt>Tanggal rencana</dt><dd>{{ $consultation->tanggal_rencana?->format('d/m/Y') ?: 'Belum ditentukan' }}</dd></div>
                    @if ($consultation->layanan === 'Rental Armada')
                        <div><dt>Jenis kendaraan yang diminta</dt><dd>{{ $consultation->jenis_kendaraan ?: 'Belum ditentukan' }}</dd></div>
                        <div><dt>Lokasi penjemputan</dt><dd>{{ $consultation->lokasi_jemput ?: 'Belum ditentukan' }}</dd></div>
                        <div><dt>Jam penjemputan</dt><dd>{{ $consultation->jam_jemput ? substr($consultation->jam_jemput, 0, 5) : 'Belum ditentukan' }}</dd></div>
                        <div><dt>Tanggal kembali</dt><dd>{{ $consultation->tanggal_kembali?->format('d/m/Y') ?: 'Belum ditentukan' }}</dd></div>
                        <div class="admin-consultation-summary-note"><dt>Status ketersediaan</dt><dd>Perlu dikonfirmasi admin; permintaan ini bukan reservasi terkonfirmasi.</dd></div>
                    @endif
                    <div><dt>Minat</dt><dd>{{ $consultation->minat ?: 'Tidak dicantumkan' }}</dd></div>
                </dl>
                <details class="admin-consultation-notes">
                    <summary>
                        <span>Cerita dan catatan kebutuhan</span>
                        <span class="admin-consultation-notes-toggle" aria-hidden="true">+</span>
                    </summary>
                    <div>
                        <p>{{ $consultation->cerita_kebutuhan ?: 'Tidak ada cerita kebutuhan.' }}</p>
                    </div>
                </details>
            </aside>

            <section class="account-detail-card admin-consultation-offers" aria-labelledby="admin-offers-title">
                    <header class="admin-consultation-offers-heading">
                        <div>
                            <span class="admin-consultation-section-kicker">PROPOSAL KLIEN</span>
                            <h2 id="admin-offers-title">Penawaran</h2>
                            <p>Kelola versi yang sudah dibuat atau siapkan draf proposal baru.</p>
                        </div>
                        <span class="admin-consultation-offer-count">{{ $offers->count() }} versi</span>
                    </header>

                    @forelse ($offers as $offer)
                        @if ($offer->status === \App\Enums\PenawaranStatus::Draft && $offer->is($activeDraft))
                            @include('admin.proposals.editor', ['offer' => $offer, 'embedded' => true])
                        @else
                        <article class="admin-consultation-offer-version">
                            <header class="admin-consultation-offer-header">
                                <div>
                                    <strong>{{ $offer->status === \App\Enums\PenawaranStatus::Draft ? 'Penawaran (draf)' : 'Versi '.$offer->versi }}</strong>
                                    <span class="admin-consultation-offer-status">{{ $offer->status->label() }}</span>
                                </div>
                                <div class="admin-consultation-offer-actions">
                                    @if ($offer->status === \App\Enums\PenawaranStatus::Draft)
                                        <a href="{{ route('admin.offers.show', $offer) }}" class="button-secondary text-xs">
                                            Sunting draf
                                        </a>
                                    @endif
                                    <a href="{{ route('admin.consultations.offers.preview', [$consultation, $offer]) }}" class="button-secondary text-xs" target="_blank">
                                        Pratinjau Proposal
                                    </a>
                                    <a href="{{ route('admin.consultations.offers.pdf', [$consultation, $offer]) }}" class="button-secondary text-xs" target="_blank">
                                        Unduh PDF
                                    </a>
                                    @if (in_array($offer->status, [\App\Enums\PenawaranStatus::Revisi, \App\Enums\PenawaranStatus::Dikirim], true))
                                        <form action="{{ route('admin.consultations.offers.new-version', [$consultation, $offer]) }}" method="POST">
                                            @csrf
                                            <button class="button-secondary text-xs" type="submit">Buat Versi Baru</button>
                                        </form>
                                    @endif
                                    @if ($offer->status === \App\Enums\PenawaranStatus::Draft)
                                        <form action="{{ route('admin.consultations.offers.send', [$consultation, $offer]) }}" method="POST">
                                            @csrf
                                                <button class="button-primary text-xs" type="submit">Kirim ke Klien</button>
                                        </form>
                                    @endif
                                </div>
                            </header>

                            @if ($offer->catatan_klien)
                                <div class="admin-consultation-client-note">
                                    <strong>Catatan klien · Revisi / Negosiasi</strong>
                                    <p>{{ $offer->catatan_klien }}</p>
                                </div>
                            @endif

                            @if ($offer->pemahaman)
                                <div class="admin-consultation-offer-understanding">
                                    <strong>Pemahaman Kebutuhan:</strong> {{ $offer->pemahaman }}
                                </div>
                            @endif

                            @if ($offer->days->isNotEmpty())
                                <div class="admin-consultation-offer-itinerary">
                                    <strong>Rencana Hari <span>· {{ $offer->days->count() }} hari</span></strong>
                                    <ul>
                                        @foreach ($offer->days as $day)
                                            <li><strong>{{ $day->judul }}:</strong> {{ $day->isi }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif
                            @if ($offer->status === \App\Enums\PenawaranStatus::Draft)
                                <div class="rounded-xl bg-red-50 px-3 py-2 text-xs text-red-900">
                                    Komponen dan harga satuan dapat disesuaikan sebelum proposal dikirim.
                                </div>
                                <div class="overflow-x-auto">
                                    <table>
                                        <thead>
                                            <tr>
                                                <th scope="col">Item</th>
                                                <th scope="col">Jumlah</th>
                                                <th scope="col">Harga satuan (Rp)</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($offer->details as $detail)
                                                <tr>
                                                    <td>{{ $detail->nama_item }}</td>
                                                    <td>{{ number_format((float) $detail->jumlah, 0, ',', '.') }} {{ $detail->satuan }}</td>
                                                    <td>{{ $detail->harga_satuan !== null ? number_format($detail->harga_satuan, 0, ',', '.') : 'Belum diisi' }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <dl class="account-detail-list admin-consultation-offer-items">
                                    @foreach ($offer->details as $detail)
                                        <div>
                                            <dt>{{ $detail->nama_item }}</dt>
                                            <dd>
                                                {{ number_format((float) $detail->jumlah, 0, ',', '.') }} {{ $detail->satuan }}
                                                @if ($detail->harga_satuan !== null)
                                                    · Rp {{ number_format($detail->harga_satuan, 0, ',', '.') }}
                                                @else
                                                    · Harga belum diisi
                                                @endif
                                            </dd>
                                        </div>
                                    @endforeach
                                </dl>
                            @endif

                            @php
                                $photoGroups = [
                                    ['kind' => 'sampul', 'label' => 'Foto sampul', 'photos' => $offer->photos->where('jenis', 'sampul')],
                                    ['kind' => 'destinasi', 'label' => 'Foto destinasi', 'photos' => $offer->photos->where('jenis', 'destinasi')],
                                    ['kind' => 'galeri', 'label' => 'Galeri kegiatan', 'photos' => $offer->photos->where('jenis', 'galeri')],
                                ];
                            @endphp
                            <details class="admin-consultation-photo-manager"
                                     @if ($errors->has('foto') || $errors->has('jenis') || $errors->has('logo')) open @endif>
                                <summary>
                                    <span>Gambar proposal</span>
                                    <span>{{ $offer->photos->count() }} gambar</span>
                                </summary>
                                <div class="admin-consultation-photo-content">
                                    @if ($offer->status === \App\Enums\PenawaranStatus::Draft)
                                        <section class="admin-consultation-photo-category" aria-labelledby="offer-logo-heading-{{ $offer->getKey() }}">
                                            <h3 id="offer-logo-heading-{{ $offer->getKey() }}">Logo biro atau klien</h3>
                                            @if ($offer->logo_path)
                                                <img class="admin-consultation-logo-preview" src="{{ asset('storage/'.$offer->logo_path) }}" alt="Logo proposal">
                                            @else
                                                <p>Belum ada logo.</p>
                                            @endif
                                            <form class="admin-consultation-photo-upload" action="{{ route('admin.consultations.offers.logo', [$consultation, $offer]) }}" method="POST" enctype="multipart/form-data">
                                                @csrf
                                                <div class="form-field">
                                                    <label for="offer-logo-{{ $offer->getKey() }}">Pilih logo</label>
                                                    <input id="offer-logo-{{ $offer->getKey() }}" name="logo" type="file" accept="image/jpeg,image/png,image/webp" required>
                                                    @error('logo')
                                                        <p class="form-error">{{ $message }}</p>
                                                    @enderror
                                                </div>
                                                <button class="button-secondary text-xs" type="submit">{{ $offer->logo_path ? 'Ganti logo' : 'Tambah logo' }}</button>
                                            </form>
                                            @if ($offer->logo_path)
                                                <form action="{{ route('admin.offers.logo.destroy', $offer) }}" method="POST">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button class="button-secondary text-xs" type="submit">Hapus logo</button>
                                                </form>
                                            @endif
                                        </section>
                                    @elseif ($offer->logo_path)
                                        <section class="admin-consultation-photo-category">
                                            <h3>Logo biro atau klien</h3>
                                            <img class="admin-consultation-logo-preview" src="{{ asset('storage/'.$offer->logo_path) }}" alt="Logo proposal">
                                        </section>
                                    @endif

                                    @foreach ($photoGroups as $photoGroup)
                                        <section class="admin-consultation-photo-category" aria-labelledby="offer-photo-heading-{{ $offer->getKey() }}-{{ $photoGroup['kind'] }}">
                                            <h3 id="offer-photo-heading-{{ $offer->getKey() }}-{{ $photoGroup['kind'] }}">{{ $photoGroup['label'] }}</h3>
                                            @forelse ($photoGroup['photos'] as $photo)
                                                <figure class="admin-consultation-photo-item">
                                                    <img src="{{ asset('storage/'.$photo->path) }}" alt="{{ $photo->keterangan ?: ($photo->nama_destinasi ?: $photoGroup['label']) }}">
                                                    <figcaption>
                                                        @if ($photo->nama_destinasi)
                                                            <span>{{ $photo->nama_destinasi }}</span>
                                                        @endif
                                                        @if ($photo->keterangan)
                                                            <small>{{ $photo->keterangan }}</small>
                                                        @endif
                                                        @if ($offer->status === \App\Enums\PenawaranStatus::Draft)
                                                            <details class="admin-consultation-photo-edit">
                                                                <summary>Edit {{ strtolower($photoGroup['label']) }}</summary>
                                                                <form action="{{ route('admin.consultations.offers.photos.update', [$consultation, $offer, $photo]) }}" method="POST" enctype="multipart/form-data">
                                                                    @csrf
                                                                    @method('PUT')
                                                                    <div class="admin-consultation-form-grid">
                                                                        <div class="form-field">
                                                                            <label for="edit-offer-photo-{{ $photo->getKey() }}">Ganti berkas gambar (opsional)</label>
                                                                            <input id="edit-offer-photo-{{ $photo->getKey() }}" name="foto" type="file" accept="image/jpeg,image/png,image/webp">
                                                                        </div>
                                                                        @if ($photoGroup['kind'] === 'destinasi')
                                                                            <div class="form-field">
                                                                                <label for="edit-offer-photo-destination-{{ $photo->getKey() }}">Nama destinasi</label>
                                                                                <input id="edit-offer-photo-destination-{{ $photo->getKey() }}" name="nama_destinasi" value="{{ $photo->nama_destinasi }}" maxlength="150">
                                                                            </div>
                                                                        @endif
                                                                        <div class="form-field">
                                                                            <label for="edit-offer-photo-caption-{{ $photo->getKey() }}">Keterangan (opsional)</label>
                                                                            <input id="edit-offer-photo-caption-{{ $photo->getKey() }}" name="keterangan" value="{{ $photo->keterangan }}" maxlength="200">
                                                                        </div>
                                                                    </div>
                                                                    <p class="admin-consultation-photo-hint">Berkas gambar boleh dikosongkan jika hanya mengubah keterangan.</p>
                                                                    <button class="button-secondary text-xs" type="submit">Simpan perubahan</button>
                                                                </form>
                                                            </details>
                                                            <form action="{{ route('admin.consultations.offers.photos.destroy', [$consultation, $offer, $photo]) }}" method="POST">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button class="button-secondary text-xs" type="submit">Hapus {{ strtolower($photoGroup['label']) }}</button>
                                                            </form>
                                                        @endif
                                                    </figcaption>
                                                </figure>
                                            @empty
                                                <p>Belum ada {{ strtolower($photoGroup['label']) }}.</p>
                                            @endforelse

                                            @if ($offer->status === \App\Enums\PenawaranStatus::Draft)
                                                <form class="admin-consultation-photo-upload" action="{{ route('admin.consultations.offers.photos.store', [$consultation, $offer]) }}" method="POST" enctype="multipart/form-data">
                                                    @csrf
                                                    <input type="hidden" name="jenis" value="{{ $photoGroup['kind'] }}">
                                                    <div class="admin-consultation-form-grid">
                                                        <div class="form-field">
                                                            <label for="offer-photo-{{ $offer->getKey() }}-{{ $photoGroup['kind'] }}">Pilih {{ strtolower($photoGroup['label']) }}</label>
                                                            <input id="offer-photo-{{ $offer->getKey() }}-{{ $photoGroup['kind'] }}" name="foto" type="file" accept="image/jpeg,image/png,image/webp" required>
                                                            @error('foto')
                                                                <p class="form-error">{{ $message }}</p>
                                                            @enderror
                                                        </div>
                                                        @if ($photoGroup['kind'] === 'destinasi')
                                                            <div class="form-field">
                                                                <label for="offer-photo-destination-{{ $offer->getKey() }}">Nama destinasi</label>
                                                                <input id="offer-photo-destination-{{ $offer->getKey() }}" name="nama_destinasi" maxlength="150" required>
                                                            </div>
                                                        @endif
                                                        <div class="form-field">
                                                            <label for="offer-photo-caption-{{ $offer->getKey() }}-{{ $photoGroup['kind'] }}">Keterangan (opsional)</label>
                                                            <input id="offer-photo-caption-{{ $offer->getKey() }}-{{ $photoGroup['kind'] }}" name="keterangan" maxlength="200">
                                                        </div>
                                                    </div>
                                                    <button class="button-secondary text-xs" type="submit">{{ $photoGroup['kind'] === 'sampul' && $photoGroup['photos']->isNotEmpty() ? 'Ganti foto sampul' : 'Tambah '.$photoGroup['label'] }}</button>
                                                </form>
                                            @endif
                                        </section>
                                    @endforeach

                                    @if ($offer->status !== \App\Enums\PenawaranStatus::Draft)
                                        <p class="admin-consultation-photo-hint">Gambar versi yang sudah dikirim tidak dapat diubah. Buat versi baru jika perlu memperbaruinya.</p>
                                    @endif
                                </div>
                            </details>
                        </article>
                        @endif
                    @empty
                        <p class="admin-consultation-offers-empty">Belum ada penawaran. Buat draf pertama setelah kebutuhan klien ditinjau.</p>
                    @endforelse

                    @if ($consultation->id_klien)
                        <details class="admin-consultation-draft-disclosure"
                                 x-data
                                 x-on:toggle="$event.target.open && $nextTick(() => $el.querySelectorAll('textarea').forEach((field) => { field.style.height = 'auto'; field.style.height = (field.scrollHeight + 2) + 'px'; }))"
                                 @if ($errors->any() && ! $errors->has('pesan')) open @endif>
                            <summary class="admin-consultation-draft-toggle">
                                <span>
                                    <span class="admin-consultation-section-kicker">MULAI DARI KEBUTUHAN KLIEN</span>
                                    <strong>Buat Draf Proposal / Penawaran Lengkap</strong>
                                    <span class="admin-consultation-draft-toggle-description">Susun gambaran kegiatan dan rincian penawaran sebelum dikirim ke klien.</span>
                                </span>
                                <span class="admin-consultation-draft-toggle-icon" aria-hidden="true">+</span>
                            </summary>
                            <form class="reply-form admin-consultation-draft-form" action="{{ route('admin.consultations.offers.store', $consultation) }}" method="POST"
                                  x-data
                                  x-init="$nextTick(() => $el.closest('details').open && $el.querySelectorAll('textarea').forEach((field) => { field.style.height = 'auto'; field.style.height = (field.scrollHeight + 2) + 'px'; }))"
                                  x-on:input="if ($event.target.matches('textarea')) { $event.target.style.height = 'auto'; $event.target.style.height = ($event.target.scrollHeight + 2) + 'px'; }">
                            @csrf

                            <div class="form-field">
                                <label for="offer-title">Judul Proposal</label>
                                <input id="offer-title" name="judul" value="{{ old('judul', 'Proposal ' . $consultation->layanan . ($consultation->instansi ? ' - ' . $consultation->instansi : '')) }}" maxlength="190" required>
                            </div>

                            <div class="form-field">
                                <label for="offer-understanding">Pemahaman Kebutuhan Klien (2-3 Kalimat)</label>
                                <textarea id="offer-understanding" name="pemahaman" rows="3" maxlength="5000">{{ old('pemahaman', 'Kami memahami pihak ' . ($consultation->instansi ?: $consultation->nama) . ' merencanakan agenda ' . $consultation->layanan . ' untuk ' . ($consultation->jumlah_peserta ?: 'rombongan') . ' peserta dengan fokus pada kebersamaan, kenyamanan, dan keselamatan.') }}</textarea>
                            </div>

                            <section class="admin-consultation-form-section" aria-labelledby="offer-scope-title">
                                <header>
                                    <h4 id="offer-scope-title">Cakupan dan ketentuan</h4>
                                    <p>Jelaskan hal yang termasuk, pengecualian, dan informasi penting.</p>
                                </header>
                                <div class="admin-consultation-form-grid">
                                    <div class="form-field">
                                        <label for="offer-included">Sudah Termasuk (Inclusions)</label>
                                        <textarea id="offer-included" name="cakupan_termasuk" rows="3" maxlength="5000">{{ old('cakupan_termasuk', config('empirise.proposal.cakupan_termasuk')) }}</textarea>
                                    </div>
                                    <div class="form-field">
                                        <label for="offer-excluded">Belum Termasuk (Exclusions)</label>
                                        <textarea id="offer-excluded" name="cakupan_tidak" rows="3" maxlength="5000">{{ old('cakupan_tidak', config('empirise.proposal.cakupan_tidak')) }}</textarea>
                                    </div>
                                    <div class="form-field">
                                        <label for="offer-safety">Keselamatan & Operasional (CHG-09)</label>
                                        <textarea id="offer-safety" name="keselamatan" rows="3" maxlength="5000">{{ old('keselamatan', config('empirise.proposal.keselamatan')) }}</textarea>
                                    </div>
                                    <div class="form-field">
                                        <label for="offer-terms">Syarat & Ketentuan</label>
                                        <textarea id="offer-terms" name="syarat" rows="3" maxlength="5000">{{ old('syarat', config('empirise.proposal.syarat')) }}</textarea>
                                    </div>
                                </div>
                            </section>

                            <section class="admin-consultation-form-section admin-consultation-itinerary-section" aria-labelledby="offer-itinerary-title">
                                <header>
                                    <h4 id="offer-itinerary-title">Rencana hari kegiatan</h4>
                                    <p>Atur gambaran aktivitas untuk setiap hari perjalanan.</p>
                                </header>
                                <div class="admin-consultation-itinerary-fields">
                                    @php $durasi = max(1, min(7, (int) ($consultation->durasi_hari ?: 1))); @endphp
                                    @for ($d = 1; $d <= $durasi; $d++)
                                        <div class="admin-consultation-itinerary-day">
                                            <span>Hari {{ $d }}</span>
                                            <div class="admin-consultation-form-grid">
                                                <div class="form-field">
                                                    <label for="day-title-{{ $d }}">Judul Hari {{ $d }}</label>
                                                    <textarea id="day-title-{{ $d }}" name="days[{{ $d - 1 }}][judul]" rows="2" maxlength="60">{{ old('days.' . ($d - 1) . '.judul', 'Hari ' . $d . ': ' . ($d === 1 ? 'Kedatangan & Pembukaan' : ($d === $durasi ? 'Penutupan & Kepulangan' : 'Kegiatan Utama'))) }}</textarea>
                                                </div>
                                                <div class="form-field">
                                                    <label for="day-body-{{ $d }}">Uraian Kegiatan Hari {{ $d }}</label>
                                                    <textarea id="day-body-{{ $d }}" name="days[{{ $d - 1 }}][isi]" rows="3" maxlength="5000">{{ old('days.' . ($d - 1) . '.isi', 'Aktivitas terkoordinasi dan kunjungan program sesuai itinerary.') }}</textarea>
                                                </div>
                                            </div>
                                        </div>
                                    @endfor
                                </div>
                            </section>

                            <section class="admin-consultation-form-section" aria-labelledby="offer-cost-title">
                                <header>
                                    <h4 id="offer-cost-title">Rincian komponen biaya</h4>
                                    <p>Isi komponen dan nominal sesuai hasil pembahasan dengan klien.</p>
                                </header>
                                <div class="admin-consultation-cost-fields">
                                    <div class="form-field">
                                        <label for="offer-item-name">Nama komponen</label>
                                        <input id="offer-item-name" name="items[0][nama_item]" value="{{ old('items.0.nama_item', 'Paket ' . $consultation->layanan) }}" maxlength="190" required>
                                    </div>
                                    <div class="form-field">
                                        <label for="offer-item-quantity">Jumlah</label>
                                        <input id="offer-item-quantity" name="items[0][jumlah]" type="number" min="0.01" step="0.01" value="{{ old('items.0.jumlah', $consultation->jumlah_peserta ?: 1) }}" required>
                                    </div>
                                    <div class="form-field">
                                        <label for="offer-item-unit">Satuan</label>
                                        <input id="offer-item-unit" name="items[0][satuan]" value="{{ old('items.0.satuan', $consultation->jumlah_peserta ? 'orang' : 'paket') }}" maxlength="30" required>
                                    </div>
                                    <div class="form-field">
                                        <label for="offer-item-price">Harga satuan (Rp)</label>
                                        <input id="offer-item-price" name="items[0][harga_satuan]" type="number" min="0" value="{{ old('items.0.harga_satuan') }}" placeholder="Kosongkan bila belum disepakati">
                                    </div>
                                </div>
                            </section>

                            <section class="admin-consultation-form-section admin-consultation-draft-final">
                                <div class="form-row">
                                    <div class="form-field form-field-half">
                                        <label for="offer-validity">Masa Berlaku Proposal (Hari)</label>
                                        <input id="offer-validity" name="berlaku_hari" type="number" min="1" max="365" value="{{ old('berlaku_hari', 14) }}" required>
                                    </div>
                                    <div class="form-field form-field-half">
                                        <label for="offer-note">Catatan Tambahan Admin</label>
                                        <input id="offer-note" name="catatan_admin" value="{{ old('catatan_admin') }}" maxlength="5000" placeholder="Opsional">
                                    </div>
                                </div>
                                <button class="button-primary" type="submit">Buat Draf Proposal</button>
                            </section>
                            </form>
                        </details>
                    @else
                        <p class="text-copy">Tautkan konsultasi ke akun klien sebelum membuat penawaran.</p>
                    @endif
            </section>
        </div>
    </div>
@endsection
