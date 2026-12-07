    <section class="admin-proposal-editor mx-auto w-full max-w-7xl space-y-4 px-1 py-2 sm:space-y-6 sm:px-6 sm:py-8">
        <p id="proposal-save-error" class="hidden rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-900" role="alert"></p>

        <div class="grid min-w-0 grid-cols-1 items-start gap-2 min-[821px]:grid-cols-[1.15fr_1fr]">
            <section class="admin-proposal-form-panel min-w-0 space-y-5 rounded-2xl border border-gray-200 bg-white p-3 shadow-sm sm:space-y-6 sm:p-6" aria-label="Editor proposal">
                <header class="proposal-form-header">
                    @unless ($embedded ?? false)
                        <a class="proposal-form-back" href="{{ route('admin.consultations.show', $offer->consultation) }}">← Kembali ke konsultasi</a>
                    @endunless
                    <div class="proposal-form-title-row">
                        <div class="proposal-form-title">
                            <span class="proposal-form-kicker">PENAWARAN UNTUK KLIEN</span>
                            <h1>Susun proposal</h1>
                            <p>Draf · Versi {{ $offer->versi }}</p>
                        </div>
                        <p id="proposal-save-status" class="proposal-save-status" data-state="saved" role="status" aria-live="polite">
                            Tersimpan {{ $offer->updated_at?->format('H:i') }}
                        </p>
                    </div>
                    <p class="proposal-form-intro">
                        Draf ini dibuat dari cerita klien. Periksa dan sesuaikan isi, foto, serta rincian biaya sebelum dikirim.
                    </p>
                </header>
                <form id="proposal-editor"
                      action="{{ route('admin.offers.update', $offer) }}"
                      data-save-url="{{ route('admin.offers.update', $offer) }}"
                      data-preview-url="{{ route('admin.offers.preview', $offer) }}"
                      class="proposal-editor-fields"
                      method="POST">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="updated_at" value="{{ $offer->updated_at?->toISOString() }}">

                    <div class="proposal-form-section">
                        <header class="proposal-form-section-heading">
                            <h2>Ringkasan proposal</h2>
                            <p>Mulai dengan judul yang jelas dan ringkasan kebutuhan klien.</p>
                        </header>
                        <div class="form-field">
                            <label for="proposal-title">Judul proposal</label>
                            <input id="proposal-title" name="judul" value="{{ old('judul', $offer->judul) }}" maxlength="190" required>
                            @error('judul')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                        </div>
                        <div class="form-field">
                            <label for="proposal-understanding">Pemahaman kebutuhan</label>
                            <textarea id="proposal-understanding" name="pemahaman" rows="3" maxlength="5000">{{ old('pemahaman', $offer->pemahaman) }}</textarea>
                            @error('pemahaman')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                        </div>

                    </div>

                    <section class="proposal-form-section" aria-labelledby="proposal-days-heading">
                        <header class="proposal-form-section-heading proposal-form-section-heading-row">
                            <div>
                                <h2 id="proposal-days-heading">Rencana kegiatan</h2>
                                <p>Susun aktivitas per hari. Anda bisa menambah atau menghapus hari.</p>
                            </div>
                            <button class="button-secondary" type="button" data-add-day>+ Tambah hari</button>
                        </header>
                        <div id="proposal-days" class="proposal-day-list">
                            @forelse ($offer->days as $index => $day)
                                <fieldset class="proposal-day-row">
                                    <legend class="sr-only">Rencana hari {{ $index + 1 }}</legend>
                                    <p class="proposal-day-number">Hari {{ $index + 1 }}</p>
                                    <div class="form-field">
                                        <label for="proposal-day-title-{{ $index }}">Judul hari</label>
                                        <input id="proposal-day-title-{{ $index }}" name="days[{{ $index }}][judul]" maxlength="60" value="{{ old('days.'.$index.'.judul', $day->judul) }}">
                                    </div>
                                    <div class="form-field">
                                        <label for="proposal-day-activities-{{ $index }}">Aktivitas</label>
                                        <textarea id="proposal-day-activities-{{ $index }}" name="days[{{ $index }}][isi]" rows="3" maxlength="5000">{{ old('days.'.$index.'.isi', $day->isi) }}</textarea>
                                    </div>
                                    <button class="proposal-remove-button" type="button" data-remove-row>Hapus hari</button>
                                </fieldset>
                            @empty
                                <fieldset class="proposal-day-row">
                                    <legend class="sr-only">Rencana hari 1</legend>
                                    <p class="proposal-day-number">Hari 1</p>
                                    <div class="form-field">
                                        <label for="proposal-day-title-0">Judul hari</label>
                                        <input id="proposal-day-title-0" name="days[0][judul]" maxlength="60" value="Hari 1">
                                    </div>
                                    <div class="form-field">
                                        <label for="proposal-day-activities-0">Aktivitas</label>
                                        <textarea id="proposal-day-activities-0" name="days[0][isi]" rows="3" maxlength="5000"></textarea>
                                    </div>
                                    <button class="proposal-remove-button" type="button" data-remove-row>Hapus hari</button>
                                </fieldset>
                            @endforelse
                        </div>
                        @error('days')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                    </section>

                        <section class="proposal-form-section" aria-label="Cakupan dan ketentuan">
                            <header class="proposal-form-section-heading">
                                <h2>Cakupan dan ketentuan</h2>
                                <p>Jelaskan dengan terang apa yang termasuk, pengecualian, dan informasi operasional.</p>
                            </header>
                            <div class="proposal-terms-grid">
                                <div class="form-field">
                                    <label for="proposal-included">Sudah termasuk</label>
                                    <textarea id="proposal-included" name="cakupan_termasuk" rows="4" maxlength="5000">{{ old('cakupan_termasuk', $offer->cakupan_termasuk) }}</textarea>
                                </div>
                                <div class="form-field">
                                    <label for="proposal-excluded">Belum termasuk</label>
                                    <textarea id="proposal-excluded" name="cakupan_tidak" rows="4" maxlength="5000">{{ old('cakupan_tidak', $offer->cakupan_tidak) }}</textarea>
                                </div>
                                <div class="form-field">
                                    <label for="proposal-safety">Keselamatan dan operasional</label>
                                    <textarea id="proposal-safety" name="keselamatan" rows="4" maxlength="5000">{{ old('keselamatan', $offer->keselamatan) }}</textarea>
                                </div>
                                <div class="form-field">
                                    <label for="proposal-terms">Syarat dan ketentuan</label>
                                    <textarea id="proposal-terms" name="syarat" rows="4" maxlength="5000">{{ old('syarat', $offer->syarat) }}</textarea>
                                </div>
                                <div class="form-field proposal-validity-field">
                                    <label for="proposal-valid-days">Masa berlaku penawaran</label>
                                    <div class="proposal-validity-control">
                                        <input id="proposal-valid-days" type="number" name="berlaku_hari" min="1" max="365" value="{{ old('berlaku_hari', $offer->berlaku_hari) }}" required>
                                        <span>hari</span>
                                    </div>
                                </div>
                            </div>
                        </section>

                    </div>
                </form>

                @php
                    $coverPhoto = $offer->photos->firstWhere('jenis', 'sampul');
                    $destinationPhotos = $offer->photos->where('jenis', 'destinasi');
                    $galleryPhotos = $offer->photos->where('jenis', 'galeri');
                @endphp
                <section id="proposal-photos" class="proposal-form-section" aria-labelledby="proposal-photos-heading">
                    <header class="proposal-form-section-heading">
                        <h2 id="proposal-photos-heading">Foto proposal</h2>
                        <p>Gunakan foto yang membantu klien membayangkan kegiatan. JPG, PNG, atau WebP, maksimal 2 MB per foto.</p>
                    </header>
                    <div class="space-y-4">
                        <section class="proposal-photo-category" aria-labelledby="proposal-logo-heading">
                            <h3 id="proposal-logo-heading" class="text-xs font-semibold text-gray-900 sm:text-sm">Logo biro atau klien</h3>
                            @if ($offer->logo_path)
                                <img class="max-h-20 max-w-48 rounded border border-gray-200 object-contain p-2" src="{{ asset('storage/'.$offer->logo_path) }}" alt="Logo klien">
                            @else
                                <p class="text-[10px] text-gray-600 sm:text-xs">Belum ada logo.</p>
                            @endif
                            <form action="{{ route('admin.offers.photos.store', $offer) }}" method="POST" enctype="multipart/form-data" class="proposal-photo-upload grid gap-2 sm:grid-cols-[1fr_auto] sm:items-end" data-proposal-photo-mutation>
                                @csrf
                                <input type="hidden" name="jenis" value="logo">
                                <div class="form-field">
                                    <label class="text-[10px] sm:text-sm" for="proposal-logo-file">Pilih logo (maks. 2 MB)</label>
                                    <input id="proposal-logo-file" name="foto" type="file" accept="image/jpeg,image/png,image/webp" required>
                                </div>
                                <button class="button-secondary text-[10px] sm:text-sm" type="submit">{{ $offer->logo_path ? 'Ganti logo' : 'Tambah logo' }}</button>
                            </form>
                            @if ($offer->logo_path)
                                <form action="{{ route('admin.offers.logo.destroy', $offer) }}" method="POST" data-proposal-photo-mutation>
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-[10px] font-semibold text-red-700 hover:underline sm:text-sm" type="submit">Hapus logo</button>
                                </form>
                            @endif
                        </section>

                        <section class="proposal-photo-category" aria-labelledby="proposal-cover-heading">
                            <h3 id="proposal-cover-heading" class="text-xs font-semibold text-gray-900 sm:text-sm">Foto sampul</h3>
                            @if ($coverPhoto)
                                <figure class="max-w-sm">
                                    <img class="h-28 w-full rounded-lg object-cover sm:h-40" src="{{ asset('storage/'.$coverPhoto->path) }}" alt="{{ $coverPhoto->keterangan ?: 'Foto sampul proposal' }}">
                                    @if ($coverPhoto->keterangan)
                                        <figcaption class="mt-1 text-[10px] text-gray-600 sm:text-xs">{{ $coverPhoto->keterangan }}</figcaption>
                                    @endif
                                </figure>
                                <div class="flex flex-wrap gap-3">
                                    <details>
                                        <summary class="cursor-pointer text-[10px] font-semibold text-red-700 sm:text-sm">Edit foto sampul</summary>
                                        <form action="{{ route('admin.consultations.offers.photos.update', [$offer->id_konsultasi, $offer, $coverPhoto]) }}" method="POST" enctype="multipart/form-data" class="mt-2 grid gap-2" data-proposal-photo-mutation>
                                            @csrf
                                            @method('PUT')
                                            <div class="form-field">
                                                <label class="text-[10px] sm:text-sm" for="edit-proposal-cover-file">Ganti gambar (opsional)</label>
                                                <input id="edit-proposal-cover-file" name="foto" type="file" accept="image/jpeg,image/png,image/webp">
                                            </div>
                                            <div class="form-field">
                                                <label class="text-[10px] sm:text-sm" for="edit-proposal-cover-caption">Keterangan</label>
                                                <input id="edit-proposal-cover-caption" name="keterangan" value="{{ $coverPhoto->keterangan }}" maxlength="200">
                                            </div>
                                            <button class="text-left text-[10px] font-semibold text-red-700 hover:underline sm:text-sm" type="submit">Simpan perubahan</button>
                                        </form>
                                    </details>
                                    <form action="{{ route('admin.offers.photos.destroy', [$offer, $coverPhoto]) }}" method="POST" data-proposal-photo-mutation>
                                        @csrf
                                        @method('DELETE')
                                        <button class="text-[10px] font-semibold text-red-700 hover:underline sm:text-sm" type="submit">Hapus foto sampul</button>
                                    </form>
                                </div>
                            @else
                                <figure class="max-w-sm">
                                    <img class="h-28 w-full rounded-lg object-cover sm:h-40" src="{{ asset('images/destinasi/hero-solo.png') }}" alt="Ilustrasi sampul Empirise Jalan-Jalan">
                                    <figcaption class="mt-1 text-[10px] text-gray-600 sm:text-xs">Sampul ilustrasi bawaan. Unggah foto untuk menggantinya.</figcaption>
                                </figure>
                            @endif
                            <form action="{{ route('admin.offers.photos.store', $offer) }}" method="POST" enctype="multipart/form-data" class="proposal-photo-upload grid gap-2 sm:grid-cols-[1fr_auto] sm:items-end" data-proposal-photo-mutation>
                                @csrf
                                <input type="hidden" name="jenis" value="sampul">
                                <div class="form-field">
                                    <label class="text-[10px] sm:text-sm" for="proposal-cover-file">Pilih foto sampul (maks. 2 MB)</label>
                                    <input id="proposal-cover-file" name="foto" type="file" accept="image/jpeg,image/png,image/webp" required>
                                </div>
                                <button class="button-secondary text-[10px] sm:text-sm" type="submit">{{ $coverPhoto ? 'Ganti foto sampul' : 'Tambah foto sampul' }}</button>
                            </form>
                        </section>

                        <section class="proposal-photo-category" aria-labelledby="proposal-destinations-heading">
                            <h3 id="proposal-destinations-heading" class="text-xs font-semibold text-gray-900 sm:text-sm">Foto destinasi</h3>
                            @forelse ($destinationPhotos as $photo)
                                <figure class="grid gap-2 rounded-lg border border-gray-100 p-2 sm:grid-cols-[minmax(0,12rem)_1fr]">
                                    <img class="h-24 w-full rounded-lg object-cover" src="{{ asset('storage/'.$photo->path) }}" alt="{{ $photo->nama_destinasi ?: 'Foto destinasi' }}">
                                    <div class="min-w-0">
                                        <figcaption class="text-xs font-semibold text-gray-800">{{ $photo->nama_destinasi ?: 'Destinasi' }}{{ $photo->keterangan ? ' · '.$photo->keterangan : '' }}</figcaption>
                                        <details class="mt-2">
                                            <summary class="cursor-pointer text-[10px] font-semibold text-red-700 sm:text-sm">Edit foto destinasi</summary>
                                            <form action="{{ route('admin.consultations.offers.photos.update', [$offer->id_konsultasi, $offer, $photo]) }}" method="POST" enctype="multipart/form-data" class="mt-2 grid gap-2" data-proposal-photo-mutation>
                                                @csrf
                                                @method('PUT')
                                                <div class="form-field">
                                                    <label class="text-[10px] sm:text-sm" for="edit-destination-file-{{ $photo->getKey() }}">Ganti gambar (opsional)</label>
                                                    <input id="edit-destination-file-{{ $photo->getKey() }}" name="foto" type="file" accept="image/jpeg,image/png,image/webp">
                                                </div>
                                                <div class="form-field">
                                                    <label class="text-[10px] sm:text-sm" for="edit-destination-name-{{ $photo->getKey() }}">Nama destinasi</label>
                                                    <input id="edit-destination-name-{{ $photo->getKey() }}" name="nama_destinasi" value="{{ $photo->nama_destinasi }}" maxlength="150">
                                                </div>
                                                <div class="form-field">
                                                    <label class="text-[10px] sm:text-sm" for="edit-destination-caption-{{ $photo->getKey() }}">Keterangan</label>
                                                    <input id="edit-destination-caption-{{ $photo->getKey() }}" name="keterangan" value="{{ $photo->keterangan }}" maxlength="200">
                                                </div>
                                                <button class="text-left text-[10px] font-semibold text-red-700 hover:underline sm:text-sm" type="submit">Simpan perubahan</button>
                                            </form>
                                        </details>
                                        <form action="{{ route('admin.offers.photos.destroy', [$offer, $photo]) }}" method="POST" class="mt-2" data-proposal-photo-mutation>
                                            @csrf
                                            @method('DELETE')
                                            <button class="text-[10px] font-semibold text-red-700 hover:underline sm:text-sm" type="submit">Hapus foto destinasi</button>
                                        </form>
                                    </div>
                                </figure>
                            @empty
                                <p class="text-[10px] text-gray-600 sm:text-xs">Belum ada foto destinasi.</p>
                            @endforelse
                            <form action="{{ route('admin.offers.photos.store', $offer) }}" method="POST" enctype="multipart/form-data" class="proposal-photo-upload grid gap-2 sm:grid-cols-2" data-proposal-photo-mutation>
                                @csrf
                                <input type="hidden" name="jenis" value="destinasi">
                                <div class="form-field">
                                    <label class="text-[10px] sm:text-sm" for="proposal-destination-file">Pilih foto destinasi</label>
                                    <input id="proposal-destination-file" name="foto" type="file" accept="image/jpeg,image/png,image/webp" required>
                                </div>
                                <div class="form-field">
                                    <label class="text-[10px] sm:text-sm" for="proposal-destination-name">Nama destinasi</label>
                                    <input id="proposal-destination-name" name="nama_destinasi" maxlength="150" required>
                                </div>
                                <div class="form-field sm:col-span-2">
                                    <label class="text-[10px] sm:text-sm" for="proposal-destination-caption">Keterangan (opsional)</label>
                                    <input id="proposal-destination-caption" name="keterangan" maxlength="200">
                                </div>
                                <button class="button-secondary text-[10px] sm:col-span-2 sm:justify-self-start sm:text-sm" type="submit">Tambah foto destinasi</button>
                            </form>
                        </section>

                        <section class="proposal-photo-category" aria-labelledby="proposal-gallery-heading">
                            <h3 id="proposal-gallery-heading" class="text-xs font-semibold text-gray-900 sm:text-sm">Galeri kegiatan</h3>
                            @forelse ($galleryPhotos as $photo)
                                <figure class="grid gap-2 rounded-lg border border-gray-100 p-2 sm:grid-cols-[minmax(0,12rem)_1fr]">
                                    <img class="h-24 w-full rounded-lg object-cover" src="{{ asset('storage/'.$photo->path) }}" alt="{{ $photo->keterangan ?: 'Foto galeri kegiatan' }}">
                                    <div class="min-w-0">
                                        <details>
                                            <summary class="cursor-pointer text-[10px] font-semibold text-red-700 sm:text-sm">Edit foto galeri</summary>
                                            <form action="{{ route('admin.consultations.offers.photos.update', [$offer->id_konsultasi, $offer, $photo]) }}" method="POST" enctype="multipart/form-data" class="mt-2 grid gap-2" data-proposal-photo-mutation>
                                                @csrf
                                                @method('PUT')
                                                <div class="form-field">
                                                    <label class="text-[10px] sm:text-sm" for="edit-gallery-file-{{ $photo->getKey() }}">Ganti gambar (opsional)</label>
                                                    <input id="edit-gallery-file-{{ $photo->getKey() }}" name="foto" type="file" accept="image/jpeg,image/png,image/webp">
                                                </div>
                                                <div class="form-field">
                                                    <label class="text-[10px] sm:text-sm" for="edit-gallery-caption-{{ $photo->getKey() }}">Keterangan</label>
                                                    <input id="edit-gallery-caption-{{ $photo->getKey() }}" name="keterangan" value="{{ $photo->keterangan }}" maxlength="200">
                                                </div>
                                                <button class="text-left text-[10px] font-semibold text-red-700 hover:underline sm:text-sm" type="submit">Simpan perubahan</button>
                                            </form>
                                        </details>
                                        <form action="{{ route('admin.offers.photos.destroy', [$offer, $photo]) }}" method="POST" class="mt-2" data-proposal-photo-mutation>
                                            @csrf
                                            @method('DELETE')
                                            <button class="text-[10px] font-semibold text-red-700 hover:underline sm:text-sm" type="submit">Hapus foto galeri</button>
                                        </form>
                                    </div>
                                </figure>
                            @empty
                                <p class="text-[10px] text-gray-600 sm:text-xs">Belum ada foto galeri.</p>
                            @endforelse
                            <form action="{{ route('admin.offers.photos.store', $offer) }}" method="POST" enctype="multipart/form-data" class="proposal-photo-upload grid gap-2 sm:grid-cols-[1fr_auto] sm:items-end" data-proposal-photo-mutation>
                                @csrf
                                <input type="hidden" name="jenis" value="galeri">
                                <div class="form-field">
                                    <label class="text-[10px] sm:text-sm" for="proposal-gallery-file">Pilih foto galeri (maks. 2 MB)</label>
                                    <input id="proposal-gallery-file" name="foto" type="file" accept="image/jpeg,image/png,image/webp" required>
                                </div>
                                <div class="grid gap-2 sm:grid-cols-[1fr_auto] sm:items-end">
                                    <div class="form-field">
                                        <label class="text-[10px] sm:text-sm" for="proposal-gallery-caption">Keterangan (opsional)</label>
                                        <input id="proposal-gallery-caption" name="keterangan" maxlength="200">
                                    </div>
                                    <button class="button-secondary text-[10px] sm:text-sm" type="submit">Tambah ke galeri</button>
                                </div>
                            </form>
                        </section>
                    </div>
                </section>

                <section class="proposal-form-section" aria-labelledby="proposal-items-heading">
                    <header class="proposal-form-section-heading">
                        <h2 id="proposal-items-heading">Rincian biaya</h2>
                        <p>Masukkan komponen, jumlah, dan harga satuan. Total dihitung otomatis.</p>
                    </header>
                    <div class="overflow-x-auto">
                        <table class="admin-proposal-cost-table">
                            <thead>
                                <tr>
                                    <th scope="col">Item</th>
                                    <th scope="col">Jumlah</th>
                                    <th scope="col">Harga satuan (Rp)</th>
                                    <th scope="col"><span class="sr-only">Tindakan</span></th>
                                </tr>
                            </thead>
                            <tbody id="proposal-items">
                                @forelse ($offer->details as $index => $item)
                                    <tr class="proposal-item-row">
                                        <td>
                                            <label class="sr-only" for="proposal-item-name-{{ $index }}">Nama komponen {{ $index + 1 }}</label>
                                            <input form="proposal-editor" id="proposal-item-name-{{ $index }}" name="items[{{ $index }}][nama_item]" maxlength="190" value="{{ old('items.'.$index.'.nama_item', $item->nama_item) }}" required>
                                            <details class="mt-1">
                                                <summary class="cursor-pointer text-[9px] text-gray-600">Deskripsi</summary>
                                                <label class="sr-only" for="proposal-item-description-{{ $index }}">Deskripsi komponen {{ $index + 1 }}</label>
                                                <input form="proposal-editor" class="mt-1" id="proposal-item-description-{{ $index }}" name="items[{{ $index }}][deskripsi]" maxlength="2000" value="{{ old('items.'.$index.'.deskripsi', $item->deskripsi) }}" placeholder="Deskripsi (opsional)">
                                            </details>
                                        </td>
                                        <td>
                                            <details>
                                                <summary class="cursor-pointer text-[10px] text-gray-700">{{ number_format((float) $item->jumlah, 0, ',', '.') }} {{ $item->satuan }}</summary>
                                                <div class="mt-1 grid gap-1">
                                                    <label class="sr-only" for="proposal-item-quantity-{{ $index }}">Jumlah {{ $index + 1 }}</label>
                                                    <input form="proposal-editor" id="proposal-item-quantity-{{ $index }}" name="items[{{ $index }}][jumlah]" type="number" min="0.01" step="0.01" value="{{ old('items.'.$index.'.jumlah', $item->jumlah) }}" required>
                                                    <label class="sr-only" for="proposal-item-unit-{{ $index }}">Satuan {{ $index + 1 }}</label>
                                                    <input form="proposal-editor" id="proposal-item-unit-{{ $index }}" name="items[{{ $index }}][satuan]" maxlength="30" value="{{ old('items.'.$index.'.satuan', $item->satuan) }}" required>
                                                </div>
                                            </details>
                                        </td>
                                        <td>
                                            <label class="sr-only" for="proposal-item-price-{{ $index }}">Harga satuan {{ $index + 1 }}</label>
                                            <input form="proposal-editor" id="proposal-item-price-{{ $index }}" name="items[{{ $index }}][harga_satuan]" type="number" min="0" step="1" value="{{ old('items.'.$index.'.harga_satuan', $item->harga_satuan) }}" data-price>
                                        </td>
                                        <td class="text-right">
                                            <button class="proposal-remove-button" type="button" data-remove-row aria-label="Hapus baris {{ $index + 1 }}">Hapus</button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr class="proposal-item-row">
                                        <td>
                                            <label class="sr-only" for="proposal-item-name-0">Nama komponen 1</label>
                                            <input form="proposal-editor" id="proposal-item-name-0" name="items[0][nama_item]" maxlength="190" value="Paket kegiatan" required>
                                            <details class="mt-1">
                                                <summary class="cursor-pointer text-[9px] text-gray-600">Deskripsi</summary>
                                                <label class="sr-only" for="proposal-item-description-0">Deskripsi komponen 1</label>
                                                <input form="proposal-editor" class="mt-1" id="proposal-item-description-0" name="items[0][deskripsi]" maxlength="2000" placeholder="Deskripsi (opsional)">
                                            </details>
                                        </td>
                                        <td>
                                            <details>
                                                <summary class="cursor-pointer text-[10px] text-gray-700">1 paket</summary>
                                                <div class="mt-1 grid gap-1">
                                                    <label class="sr-only" for="proposal-item-quantity-0">Jumlah 1</label>
                                                    <input form="proposal-editor" id="proposal-item-quantity-0" name="items[0][jumlah]" type="number" min="0.01" step="0.01" value="1" required>
                                                    <label class="sr-only" for="proposal-item-unit-0">Satuan 1</label>
                                                    <input form="proposal-editor" id="proposal-item-unit-0" name="items[0][satuan]" maxlength="30" value="paket" required>
                                                </div>
                                            </details>
                                        </td>
                                        <td>
                                            <label class="sr-only" for="proposal-item-price-0">Harga satuan 1</label>
                                            <input form="proposal-editor" id="proposal-item-price-0" name="items[0][harga_satuan]" type="number" min="0" step="1" data-price>
                                        </td>
                                        <td class="text-right">
                                            <button class="proposal-remove-button" type="button" data-remove-row aria-label="Hapus baris 1">Hapus</button>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="proposal-cost-actions">
                        <button class="button-secondary" type="button" data-add-item>+ Tambah komponen biaya</button>
                        <p class="proposal-total">Total penawaran <strong id="proposal-total">Rp 0</strong></p>
                    </div>
                    @error('items')<p class="form-error">{{ $message }}</p>@enderror
                    <div class="proposal-payment-note">
                        <span>Jadwal termin 30/40/30 dibuat otomatis setelah proposal disetujui.</span>
                        <a class="button-secondary" href="{{ route('admin.offers.pdf', $offer) }}" target="_blank" rel="noopener">Lihat PDF</a>
                    </div>
                    <div class="proposal-save-actions">
                        <button class="button-secondary" type="button" id="proposal-save">Simpan draf</button>
                        <span>Penyimpanan otomatis setiap 30 detik.</span>
                    </div>
                    <form id="proposal-send-form" class="proposal-send-panel" action="{{ route('admin.offers.send', $offer) }}" method="POST"
                          data-summary="{{ $offer->consultation->nama }} · {{ $offer->consultation->email }} · Versi {{ $offer->versi }} · Berlaku {{ $offer->berlaku_hari }} hari · {{ $offer->photos->count() }} foto">
                        @csrf
                        <button class="button-primary text-[10px] sm:text-sm" type="submit">Kirim Proposal Lengkap ke Klien</button>
                        <p>Periksa pratinjau dan pastikan rincian biaya sudah benar. Setelah dikirim, proposal ini tidak bisa diubah; perubahan dibuat sebagai versi baru.</p>
                    </form>
                </section>
            </section>

            <aside class="min-w-0 space-y-2 sm:space-y-4" aria-label="Pratinjau proposal">
                <div class="flex flex-wrap items-center justify-between gap-1">
                    <h2 id="proposal-preview-heading" class="text-[10px] font-bold text-gray-900 sm:text-base">Pratinjau langsung PDF</h2>
                    <button class="button-secondary text-xs" type="button" id="proposal-preview-real">PDF asli</button>
                    <button class="button-secondary hidden text-xs" type="button" id="proposal-preview-return">Kembali</button>
                    <a class="button-secondary text-xs" href="{{ route('admin.offers.pdf', $offer) }}" target="_blank" rel="noopener">Unduh</a>
                </div>
                <iframe id="proposal-preview"
                        class="h-[calc(100vh-7rem)] min-h-[520px] w-full rounded-xl border border-gray-300 bg-gray-100 shadow-sm sm:rounded-2xl"
                        title="Pratinjau proposal"
                        data-pdf-url="{{ route('admin.offers.pdf', [$offer, 'inline' => 1]) }}"
                        sandbox></iframe>
            </aside>
        </div>
    </section>

    <script>
        (() => {
            const form = document.getElementById('proposal-editor');
            const saveButton = document.getElementById('proposal-save');
            const saveStatus = document.getElementById('proposal-save-status');
            const saveError = document.getElementById('proposal-save-error');
            const preview = document.getElementById('proposal-preview');
            const previewHeading = document.getElementById('proposal-preview-heading');
            const previewPdfButton = document.getElementById('proposal-preview-real');
            const previewReturnButton = document.getElementById('proposal-preview-return');
            const itemRows = document.getElementById('proposal-items');
            const dayRows = document.getElementById('proposal-days');
            const sendForm = document.getElementById('proposal-send-form');
            const csrf = form.querySelector('input[name="_token"]').value;
            let dirty = false;
            let saving = false;
            let previewTimer;
            let pdfPreviewUrl;
            let sendConfirmed = false;
            let nextItemIndex = itemRows.querySelectorAll('.proposal-item-row').length;
            let nextDayIndex = dayRows.querySelectorAll('.proposal-day-row').length;

            const updateTotal = () => {
                const total = [...itemRows.querySelectorAll('.proposal-item-row')].reduce((sum, row) => {
                    const quantity = Number(row.querySelector('[name$="[jumlah]"]')?.value || 0);
                    const price = Number(row.querySelector('[data-price]')?.value || 0);
                    return sum + Math.round(quantity * price);
                }, 0);
                document.getElementById('proposal-total').textContent = 'Rp ' + new Intl.NumberFormat('id-ID').format(total);
            };

            const queuePreviewRender = () => {
                clearTimeout(previewTimer);
                previewTimer = setTimeout(renderPreview, 300);
            };

            const renderPreview = async () => {
                previewHeading.textContent = 'Pratinjau langsung PDF';
                previewPdfButton.classList.remove('hidden');
                previewReturnButton.classList.add('hidden');
                try {
                    if (pdfPreviewUrl) {
                        URL.revokeObjectURL(pdfPreviewUrl);
                        pdfPreviewUrl = null;
                    }
                    preview.removeAttribute('src');
                    preview.setAttribute('sandbox', '');
                    const data = new FormData(form);
                    data.delete('_method');
                    const response = await fetch(form.dataset.previewUrl, {
                        method: 'POST',
                        headers: {'X-CSRF-TOKEN': csrf, 'Accept': 'text/html'},
                        body: data,
                    });
                    if (!response.ok || response.redirected) {
                        throw new Error('Pratinjau gagal diperbarui.');
                    }
                    preview.srcdoc = await response.text();
                } catch (error) {
                    saveError.textContent = error.message || 'Pratinjau gagal diperbarui.';
                    saveError.classList.remove('hidden');
                }
            };

            previewPdfButton.addEventListener('click', async () => {
                if (!await saveDraft()) return;

                try {
                    const response = await fetch(preview.dataset.pdfUrl, {
                        headers: {'Accept': 'application/pdf'},
                    });
                    if (!response.ok) {
                        throw new Error('PDF asli gagal dibuat.');
                    }
                    pdfPreviewUrl = URL.createObjectURL(await response.blob());
                    preview.removeAttribute('sandbox');
                    preview.removeAttribute('srcdoc');
                    preview.src = pdfPreviewUrl;
                    previewHeading.textContent = 'PDF asli';
                    previewPdfButton.classList.add('hidden');
                    previewReturnButton.classList.remove('hidden');
                } catch (error) {
                    saveError.textContent = error.message || 'PDF asli gagal dibuat.';
                    saveError.classList.remove('hidden');
                }
            });

            previewReturnButton.addEventListener('click', () => {
                previewReturnButton.classList.add('hidden');
                previewPdfButton.classList.remove('hidden');
                previewHeading.textContent = 'Pratinjau langsung PDF';
                renderPreview();
            });

            const saveDraft = async () => {
                if (saving) return false;
                saving = true;
                saveStatus.textContent = 'Menyimpan…';
                saveStatus.dataset.state = 'saving';
                saveError.classList.add('hidden');
                try {
                    const response = await fetch(form.dataset.saveUrl, {
                        method: 'POST',
                        headers: {'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'},
                        body: new FormData(form),
                    });
                    const result = await response.json();
                    if (!response.ok) {
                        throw new Error(Object.values(result.errors || {}).flat()[0] || 'Draf gagal disimpan.');
                    }
                    form.querySelector('input[name="updated_at"]').value = result.updated_at;
                    saveStatus.textContent = 'Tersimpan ' + new Intl.DateTimeFormat('id-ID', {hour: '2-digit', minute: '2-digit'}).format(new Date(result.updated_at));
                    saveStatus.dataset.state = 'saved';
                    if (result.conflict_warning) {
                        saveError.textContent = result.conflict_warning;
                        saveError.classList.remove('hidden');
                    }
                    dirty = false;
                    await renderPreview();
                    return true;
                } catch (error) {
                    saveStatus.textContent = 'Belum tersimpan';
                    saveStatus.dataset.state = 'error';
                    saveError.textContent = error.message || 'Draf gagal disimpan. Isi formulir tetap tersedia.';
                    saveError.classList.remove('hidden');
                    return false;
                } finally {
                    saving = false;
                }
            };

            const refreshPhotoEditor = async () => {
                const response = await fetch(window.location.href, {
                    headers: {'Accept': 'text/html'},
                });
                if (!response.ok || response.redirected) {
                    throw new Error('Daftar gambar proposal gagal diperbarui.');
                }

                const documentAfterUpdate = new DOMParser().parseFromString(await response.text(), 'text/html');
                const updatedPhotoEditor = documentAfterUpdate.getElementById('proposal-photos');
                const currentPhotoEditor = document.getElementById('proposal-photos');
                if (!updatedPhotoEditor || !currentPhotoEditor) {
                    throw new Error('Editor gambar proposal tidak ditemukan.');
                }

                currentPhotoEditor.replaceWith(updatedPhotoEditor);
            };

            document.addEventListener('submit', async (event) => {
                const photoForm = event.target.closest('form[data-proposal-photo-mutation]');
                if (!photoForm) return;

                event.preventDefault();
                if (!await saveDraft()) return;

                const submitButton = photoForm.querySelector('button[type="submit"]');
                if (submitButton) submitButton.disabled = true;
                saveStatus.textContent = 'Menyimpan gambar dan memperbarui pratinjau…';
                saveError.classList.add('hidden');
                let imageSaved = false;

                try {
                    const response = await fetch(photoForm.action, {
                        method: photoForm.method.toUpperCase(),
                        headers: {'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'},
                        body: new FormData(photoForm),
                    });
                    const result = await response.json();
                    if (!response.ok) {
                        throw new Error(Object.values(result.errors || {}).flat()[0] || result.message || 'Perubahan gambar gagal disimpan.');
                    }

                    imageSaved = true;
                    await refreshPhotoEditor();
                    await renderPreview();
                    saveStatus.textContent = 'Gambar tersimpan dan pratinjau telah diperbarui.';
                } catch (error) {
                    saveStatus.textContent = imageSaved ? 'Gambar tersimpan' : 'Gambar belum tersimpan';
                    saveError.textContent = imageSaved
                        ? 'Gambar berhasil disimpan, tetapi pratinjau gagal diperbarui: ' + (error.message || 'Coba muat ulang pratinjau.')
                        : error.message || 'Gambar gagal disimpan. Coba lagi.';
                    saveError.classList.remove('hidden');
                } finally {
                    if (submitButton?.isConnected) submitButton.disabled = false;
                }
            });

            const addRow = (container, kind) => {
                const index = kind === 'items' ? nextItemIndex++ : nextDayIndex++;
                const row = document.createElement(kind === 'items' ? 'tr' : 'fieldset');
                if (kind === 'items') {
                    row.className = 'proposal-item-row';
                    row.innerHTML = `                    <td>
                        <label class="sr-only" for="proposal-item-name-${index}">Nama komponen ${index + 1}</label>
                        <input id="proposal-item-name-${index}" name="items[${index}][nama_item]" maxlength="190" required>
                        <details class="mt-1">
                            <summary class="cursor-pointer text-[9px] text-gray-600">Deskripsi</summary>
                            <label class="sr-only" for="proposal-item-description-${index}">Deskripsi komponen ${index + 1}</label>
                            <input class="mt-1" id="proposal-item-description-${index}" name="items[${index}][deskripsi]" maxlength="2000" placeholder="Deskripsi (opsional)">
                        </details>
                    </td>
                    <td><div class="grid min-w-0 gap-1">
                        <label class="sr-only" for="proposal-item-quantity-${index}">Jumlah ${index + 1}</label>
                        <input id="proposal-item-quantity-${index}" name="items[${index}][jumlah]" type="number" min="0.01" step="0.01" value="1" required>
                        <label class="sr-only" for="proposal-item-unit-${index}">Satuan ${index + 1}</label>
                        <input id="proposal-item-unit-${index}" name="items[${index}][satuan]" maxlength="30" value="paket" required>
                    </div></td>
                    <td>
                        <label class="sr-only" for="proposal-item-price-${index}">Harga satuan ${index + 1}</label>
                        <input id="proposal-item-price-${index}" name="items[${index}][harga_satuan]" type="number" min="0" step="1" data-price>
                    </td>
                    <td class="text-right"><button class="text-sm font-semibold text-red-700 hover:underline" type="button" data-remove-row>Hapus</button></td>`;
                } else {
                    row.className = 'proposal-day-row';
                    row.innerHTML = `<legend class="sr-only">Rencana hari ${index + 1}</legend>
                        <p class="proposal-day-number">Hari ${index + 1}</p>
                        <div class="form-field"><label for="proposal-day-title-${index}">Judul hari</label><input id="proposal-day-title-${index}" name="days[${index}][judul]" maxlength="60" value="Hari ${index + 1}"></div>
                        <div class="form-field"><label for="proposal-day-activities-${index}">Aktivitas</label><textarea id="proposal-day-activities-${index}" name="days[${index}][isi]" rows="3" maxlength="5000"></textarea></div>
                        <button class="proposal-remove-button" type="button" data-remove-row>Hapus hari</button>`;
                }
                if (kind === 'items') {
                    row.querySelectorAll('input').forEach((input) => input.setAttribute('form', form.id));
                }
                container.append(row);
                dirty = true;
                saveStatus.textContent = 'Perubahan belum disimpan';
                saveStatus.dataset.state = 'pending';
                updateTotal();
                queuePreviewRender();
            };

            const markEditorChanged = (event) => {
                if (event.target.form !== form) return;
                dirty = true;
                saveStatus.textContent = 'Perubahan belum disimpan';
                saveStatus.dataset.state = 'pending';
                updateTotal();
                queuePreviewRender();
            };
            const markEditorDirty = (event) => {
                if (event.target.form === form) {
                    dirty = true;
                    saveStatus.textContent = 'Perubahan belum disimpan';
                    saveStatus.dataset.state = 'pending';
                }
            };
            form.addEventListener('input', markEditorChanged);
            itemRows.addEventListener('input', markEditorChanged);
            form.addEventListener('change', markEditorDirty);
            itemRows.addEventListener('change', markEditorDirty);
            saveButton.addEventListener('click', saveDraft);
            document.querySelector('[data-add-item]').addEventListener('click', () => addRow(itemRows, 'items'));
            document.querySelector('[data-add-day]').addEventListener('click', () => addRow(dayRows, 'days'));
            document.addEventListener('click', (event) => {
                if (event.target.matches('[data-remove-row]')) {
                    const row = event.target.closest('tr') || event.target.closest('fieldset');
                    row.remove();
                    dirty = true;
                    saveStatus.textContent = 'Perubahan belum disimpan';
                    saveStatus.dataset.state = 'pending';
                    updateTotal();
                    queuePreviewRender();
                }
            });
            sendForm.addEventListener('submit', async (event) => {
                if (sendConfirmed) return;
                event.preventDefault();
                const summary = sendForm.dataset.summary + ' · Total ' + document.getElementById('proposal-total').textContent;
                if (!window.confirm(summary + '\n\nSetelah dikirim, proposal ini tidak dapat diubah. Kirim sekarang?')) return;
                if (!await saveDraft()) return;
                sendConfirmed = true;
                sendForm.requestSubmit();
            });
            window.addEventListener('beforeunload', (event) => {
                if (dirty) {
                    event.preventDefault();
                    event.returnValue = '';
                }
            });

            updateTotal();
            renderPreview();
            setInterval(() => { if (dirty) saveDraft(); }, 30000);
        })();
    </script>
