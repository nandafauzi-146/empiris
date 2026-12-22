@extends('layouts.admin')

@section('title', 'Konten Web — Empirise Jalan-Jalan')
@section('content')
    @php
        $shouldOpenCreateDrawer = $errors->any() && old('jenis') === $type && old('_method') !== 'PATCH';
        $oldForCreate = fn (string $field, mixed $default = '') => $shouldOpenCreateDrawer ? old($field, $default) : $default;
        $isSplitType = in_array($type, ['tim', 'layanan', 'portofolio', 'destinasi', 'faq'], true);
    @endphp

    @if ($isSplitType)
        @php
            $splitItems = $contents->getCollection();
            $failedSplitCreate = $errors->any() && old('jenis') === $type && old('_method') !== 'PATCH';
            $failedSplitUpdateId = $errors->any() && old('jenis') === $type && old('_method') === 'PATCH'
                ? (int) old('edit_id', 0)
                : 0;
            $isTeam = $type === 'tim';
            $isService = $type === 'layanan';
            $isPortfolio = $type === 'portofolio';
            $isDestination = $type === 'destinasi';
            $isFaq = $type === 'faq';

            if ($failedSplitCreate) {
                $selectedItem = null;
                $splitMode = 'create';
            } elseif ($failedSplitUpdateId > 0) {
                $selectedItem = $splitItems->firstWhere('id_konten', $failedSplitUpdateId) ?? $splitItems->first();
                $splitMode = $selectedItem !== null ? 'edit' : 'create';
            } else {
                $selectedItem = null;
                $splitMode = 'create';
            }

            $splitInitialOpen = $failedSplitCreate || $failedSplitUpdateId > 0;
            $nextSplitOrder = ((int) ($splitItems->max('urutan') ?? 0)) + 1;
            $selectedImage = is_string($selectedItem?->metadata['image'] ?? $selectedItem?->metadata['gambar'] ?? null)
                ? ($selectedItem->metadata['image'] ?? $selectedItem->metadata['gambar'])
                : '';
            $selectedImageUrl = $selectedImage !== ''
                ? (str_starts_with($selectedImage, 'http') ? $selectedImage : asset($selectedImage))
                : '';
            $splitFormAction = $splitMode === 'edit' && $selectedItem !== null
                ? route('admin.content.update', $selectedItem)
                : route('admin.content.store');
            $splitCreateLabel = 'Tambah '.$typeLabel;
            $splitEditLabel = 'Ubah '.$typeLabel;
            $splitHeading = $splitMode === 'edit' ? $splitEditLabel : $splitCreateLabel;
            $hasSplitErrors = $failedSplitCreate || $failedSplitUpdateId > 0;
            $splitFormTitle = $hasSplitErrors
                ? old('judul', $selectedItem?->judul ?? '')
                : ($selectedItem?->judul ?? '');
            $splitFormRole = $hasSplitErrors
                ? old('peran', $selectedItem?->metadata['peran'] ?? $selectedItem?->metadata['jabatan'] ?? '')
                : ($selectedItem?->metadata['peran'] ?? $selectedItem?->metadata['jabatan'] ?? '');
            $splitFormIcon = $hasSplitErrors
                ? old('icon', $selectedItem?->metadata['icon'] ?? 'Star')
                : ($selectedItem?->metadata['icon'] ?? ($isService && $splitMode === 'create' ? 'Star' : ''));
            $splitFormSegment = $hasSplitErrors
                ? old('segmen', $selectedItem?->metadata['kategori'] ?? $selectedItem?->metadata['category'] ?? 'Korporat')
                : ($selectedItem?->metadata['kategori'] ?? $selectedItem?->metadata['category'] ?? ($isPortfolio ? 'Korporat' : ''));
            $splitFormYear = $hasSplitErrors
                ? old('tahun', $selectedItem?->metadata['tahun'] ?? $selectedItem?->metadata['year'] ?? '2025')
                : ($selectedItem?->metadata['tahun'] ?? $selectedItem?->metadata['year'] ?? ($isPortfolio ? '2025' : ''));
            $splitFormLocation = $hasSplitErrors
                ? old('lokasi', $selectedItem?->metadata['lokasi'] ?? $selectedItem?->metadata['location'] ?? '')
                : ($selectedItem?->metadata['lokasi'] ?? $selectedItem?->metadata['location'] ?? '');
            $splitFormTestimonial = $hasSplitErrors
                ? old('testimoni', $selectedItem?->metadata['testimoni'] ?? '')
                : ($selectedItem?->metadata['testimoni'] ?? '');
            $splitFormTestimonialAuthor = $hasSplitErrors
                ? old('pemberi_testimoni', $selectedItem?->metadata['pemberi_testimoni'] ?? '')
                : ($selectedItem?->metadata['pemberi_testimoni'] ?? '');
            $splitFormRegion = $hasSplitErrors
                ? old('wilayah', $selectedItem?->metadata['wilayah'] ?? $selectedItem?->metadata['region'] ?? '')
                : ($selectedItem?->metadata['wilayah'] ?? $selectedItem?->metadata['region'] ?? '');
            $splitFormCategory = $hasSplitErrors
                ? old('kategori', $selectedItem?->metadata['kategori'] ?? $selectedItem?->metadata['category'] ?? '')
                : ($selectedItem?->metadata['kategori'] ?? $selectedItem?->metadata['category'] ?? '');
            $splitFormEstimatedCost = $hasSplitErrors
                ? old('estimasi_biaya', $selectedItem?->metadata['estimasi_biaya'] ?? 0)
                : ($selectedItem?->metadata['estimasi_biaya'] ?? 0);
            $splitFormKeywords = $hasSplitErrors
                ? old('kata_kunci', $selectedItem?->metadata['kata_kunci'] ?? '')
                : ($selectedItem?->metadata['kata_kunci'] ?? '');
            $splitFormDesc = $hasSplitErrors
                ? old('deskripsi', $selectedItem?->deskripsi ?? '')
                : ($selectedItem?->deskripsi ?? '');
            $splitFormSlug = $hasSplitErrors
                ? old('slug', $selectedItem?->slug ?? '')
                : ($selectedItem?->slug ?? '');
            $splitFormOrder = $hasSplitErrors
                ? old('urutan', $selectedItem?->urutan ?? $nextSplitOrder)
                : ($selectedItem?->urutan ?? $nextSplitOrder);
            $splitFormStatus = $hasSplitErrors
                ? old('status', $selectedItem?->status ?? 'tampil')
                : ($selectedItem?->status ?? 'tampil');
            $splitFormActive = $hasSplitErrors
                ? (bool) old('aktif', true)
                : ($selectedItem?->aktif ?? true);
            $deleteConfirmText = $isTeam
                ? 'Nonaktifkan anggota tim ini?'
                : ($isPortfolio
                    ? 'Nonaktifkan portofolio ini?'
                    : ($isDestination
                        ? 'Nonaktifkan destinasi ini?'
                        : ($isFaq ? 'Nonaktifkan pertanyaan FAQ ini?' : 'Nonaktifkan layanan ini?')));
        @endphp

        <header class="mb-5 flex flex-wrap items-center justify-between gap-4">
            <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">Konten web</h1>
            <button
                class="admin-content-add-btn inline-flex shrink-0 items-center gap-2 rounded-full bg-brand px-5 py-2.5 text-sm font-semibold text-white"
                type="button"
                data-split-add-trigger
                aria-expanded="{{ $splitInitialOpen && $splitMode === 'create' ? 'true' : 'false' }}"
                aria-controls="content-split-drawer"
            >
                <span class="text-base leading-none" aria-hidden="true">+</span>
                <span>Tambah</span>
            </button>
        </header>

        <nav class="mb-6 flex flex-wrap gap-2" aria-label="Kategori konten">
            @foreach ($typeLinks as $typeLink)
                <a
                    class="admin-content-tab rounded-full border px-4 py-2 text-sm font-semibold {{ $typeLink->className }}"
                    href="{{ $typeLink->url }}"
                    data-content-tab-link
                    @if ($typeLink->isCurrent) aria-current="page" @endif
                >{{ $typeLink->label }}</a>
            @endforeach
        </nav>

        <div class="admin-team-layout flex flex-col gap-6 overflow-hidden lg:flex-row lg:items-start" data-split-layout>
            <div class="min-w-0 flex-1 space-y-3">
                @forelse ($contents as $content)
                    @php
                        $itemImage = $content->metadata['image'] ?? $content->metadata['gambar'] ?? '';
                        $itemImageUrl = is_string($itemImage) && $itemImage !== ''
                            ? (str_starts_with($itemImage, 'http') ? $itemImage : asset($itemImage))
                            : '';
                        $itemRole = (string) ($content->metadata['peran'] ?? $content->metadata['jabatan'] ?? '');
                        $itemIcon = (string) ($content->metadata['icon'] ?? '');
                        $itemSegment = (string) ($content->metadata['kategori'] ?? $content->metadata['category'] ?? 'Korporat');
                        $itemYear = (string) ($content->metadata['tahun'] ?? $content->metadata['year'] ?? '');
                        $itemLocation = (string) ($content->metadata['lokasi'] ?? $content->metadata['location'] ?? '');
                        $itemTestimonial = (string) ($content->metadata['testimoni'] ?? '');
                        $itemTestimonialAuthor = (string) ($content->metadata['pemberi_testimoni'] ?? '');
                        $itemRegion = (string) ($content->metadata['wilayah'] ?? $content->metadata['region'] ?? '');
                        $itemCategory = (string) ($content->metadata['kategori'] ?? $content->metadata['category'] ?? '');
                        $itemEstimatedCost = (string) ($content->metadata['estimasi_biaya'] ?? '0');
                        $itemKeywords = (string) ($content->metadata['kata_kunci'] ?? '');
                        $isSelectedRow = $splitMode === 'edit' && $selectedItem?->id_konten === $content->id_konten;
                    @endphp
                    <article
                        class="admin-team-row flex items-center justify-between gap-4 rounded-2xl border border-neutral-200/80 bg-white px-5 py-3.5 shadow-none {{ $isSelectedRow ? 'is-active' : '' }}"
                        data-split-row="{{ $content->id_konten }}"
                    >
                        <div class="flex min-w-0 items-center gap-2.5">
                            <h2 class="truncate text-sm font-semibold text-ink sm:text-[15px]">{{ $content->judul }}</h2>
                            @if ($content->metadata['contoh'] ?? false)
                                <span class="shrink-0 rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-900">CONTOH</span>
                            @endif
                        </div>
                        <div class="flex shrink-0 items-center gap-1.5">
                            <button
                                class="admin-team-edit-btn grid size-9 place-items-center rounded-xl text-ink {{ $isSelectedRow ? 'is-active' : '' }}"
                                type="button"
                                data-split-edit-trigger
                                data-id="{{ $content->id_konten }}"
                                data-action="{{ route('admin.content.update', $content) }}"
                                data-judul="{{ $content->judul }}"
                                data-slug="{{ $content->slug }}"
                                data-peran="{{ $itemRole }}"
                                data-icon="{{ $itemIcon }}"
                                data-segmen="{{ $itemSegment }}"
                                data-tahun="{{ $itemYear }}"
                                data-lokasi="{{ $itemLocation }}"
                                data-testimoni="{{ $itemTestimonial }}"
                                data-pemberi-testimoni="{{ $itemTestimonialAuthor }}"
                                data-wilayah="{{ $itemRegion }}"
                                data-kategori="{{ $itemCategory }}"
                                data-estimasi-biaya="{{ $itemEstimatedCost }}"
                                data-kata-kunci="{{ $itemKeywords }}"
                                data-deskripsi="{{ $content->deskripsi }}"
                                data-image="{{ $itemImageUrl }}"
                                data-urutan="{{ $content->urutan }}"
                                data-status="{{ $content->status }}"
                                data-aktif="{{ $content->aktif ? '1' : '0' }}"
                                aria-label="Ubah {{ $content->judul }}"
                                aria-pressed="{{ $isSelectedRow ? 'true' : 'false' }}"
                            >
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 20h9"/>
                                    <path d="M16.5 3.5a2.12 2.12 0 1 1 3 3L7 19l-4 1 1-4Z"/>
                                </svg>
                            </button>
                            <form action="{{ route('admin.content.destroy', $content) }}" method="POST" onsubmit="return confirm('{{ $deleteConfirmText }}')">
                                @csrf
                                @method('DELETE')
                                <button
                                    class="admin-team-delete-btn grid size-9 place-items-center rounded-xl text-red-600"
                                    type="submit"
                                    aria-label="Nonaktifkan {{ $content->judul }}"
                                >
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M3 6h18"/>
                                        <path d="M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2"/>
                                        <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                                        <path d="M10 11v6M14 11v6"/>
                                    </svg>
                                </button>
                            </form>
                        </div>
                    </article>
                @empty
                    <p class="rounded-2xl border border-dashed border-neutral-200/80 bg-white p-8 text-center text-sm text-copy shadow-none">Belum ada {{ strtolower($typeLabel) }}. Klik <strong>+ Tambah</strong> untuk menambahkan.</p>
                @endforelse
                {{ $contents->links() }}
            </div>

            <aside
                id="content-split-drawer"
                class="admin-team-drawer admin-content-drawer w-full shrink-0 lg:w-[400px] {{ $splitInitialOpen ? 'is-open' : 'hidden' }}"
                data-split-drawer
                data-content-edit-panel
                data-store-action="{{ route('admin.content.store') }}"
                data-next-order="{{ $nextSplitOrder }}"
                data-create-label="{{ $splitCreateLabel }}"
                data-edit-label="{{ $splitEditLabel }}"
                data-default-icon="{{ $isService ? 'Star' : '' }}"
                data-default-segment="{{ $isPortfolio ? 'Korporat' : '' }}"
                data-default-year="{{ $isPortfolio ? '2025' : '' }}"
                data-default-cost="{{ $isDestination ? '0' : '' }}"
                data-initial-open="{{ $splitInitialOpen ? 'true' : 'false' }}"
                data-initial-mode="{{ $splitMode }}"
                aria-label="{{ $splitHeading }}"
                aria-hidden="{{ $splitInitialOpen ? 'false' : 'true' }}"
                @if (! $splitInitialOpen) inert @endif
            >
                <div class="rounded-2xl border border-neutral-200/80 bg-white p-6 shadow-none">
                    <h2 class="text-lg font-bold tracking-tight text-ink" data-split-drawer-title>{{ $splitHeading }}</h2>

                    <form
                        class="admin-content-form mt-5 space-y-4"
                        action="{{ $splitFormAction }}"
                        method="POST"
                        enctype="multipart/form-data"
                        data-content-preview-form
                        data-split-form
                    >
                        @csrf
                        <input type="hidden" name="_method" value="PATCH" data-split-method @if ($splitMode !== 'edit') disabled @endif>
                        <input type="hidden" name="edit_id" value="{{ $splitMode === 'edit' ? ($selectedItem?->id_konten ?? '') : '' }}" data-split-edit-id>
                        <input type="hidden" name="jenis" value="{{ $type }}">
                        <input type="hidden" name="slug" value="{{ $splitFormSlug }}" data-split-slug>
                        <input type="hidden" name="urutan" value="{{ $splitFormOrder }}" data-split-order>
                        <input type="hidden" name="status" value="{{ $splitFormStatus }}" data-split-status>
                        <input type="hidden" name="aktif" value="{{ $splitFormActive ? '1' : '0' }}" data-split-active>

                        @if ($hasSplitErrors)
                            <p class="rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-semibold text-red-700" role="alert">{{ $errors->first() }}</p>
                        @endif

                        @if ($isTeam)
                            <div>
                                <span class="block text-sm font-semibold text-ink">Foto</span>
                                <label class="admin-team-dropzone mt-1.5" data-split-dropzone>
                                    <input
                                        class="sr-only"
                                        type="file"
                                        name="gambar"
                                        accept="image/jpeg,image/png,image/webp"
                                        data-preview-image-input
                                        data-split-image-input
                                    >
                                    <img
                                        class="admin-team-dropzone-preview {{ $selectedImageUrl !== '' ? '' : 'hidden' }}"
                                        src="{{ $selectedImageUrl }}"
                                        alt="Pratinjau foto tim"
                                        data-split-image-preview
                                    >
                                    <span class="admin-team-dropzone-placeholder {{ $selectedImageUrl !== '' ? 'hidden' : '' }}" data-split-image-placeholder>
                                        <svg class="mx-auto size-5 text-neutral-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                            <polyline points="17 8 12 3 7 8"/>
                                            <line x1="12" y1="3" x2="12" y2="15"/>
                                        </svg>
                                        <span class="mt-2 block text-sm font-medium text-neutral-600">Unggah gambar</span>
                                        <span class="mt-0.5 block text-xs text-neutral-400">klik atau seret file ke sini</span>
                                    </span>
                                    <span class="admin-team-dropzone-replace {{ $selectedImageUrl !== '' ? '' : 'hidden' }}" data-split-image-replace>Ganti gambar</span>
                                </label>
                            </div>

                            <label class="block text-sm font-semibold text-ink">Nama
                                <input
                                    class="mt-1.5 w-full rounded-xl"
                                    name="judul"
                                    maxlength="190"
                                    value="{{ $splitFormTitle }}"
                                    data-preview-title
                                    data-split-title-input
                                    required
                                >
                            </label>

                            <label class="block text-sm font-semibold text-ink">Peran
                                <input
                                    class="mt-1.5 w-full rounded-xl"
                                    name="peran"
                                    maxlength="120"
                                    placeholder="Contoh: Direktur Operasional"
                                    value="{{ $splitFormRole }}"
                                    data-split-role-input
                                >
                            </label>

                            <label class="block text-sm font-semibold text-ink">Bio
                                <textarea
                                    class="mt-1.5 w-full rounded-xl"
                                    name="deskripsi"
                                    rows="3"
                                    maxlength="10000"
                                    data-preview-description
                                    data-split-desc-input
                                >{{ $splitFormDesc }}</textarea>
                            </label>
                        @elseif ($isPortfolio)
                            <div class="admin-content-drawer-body max-h-[calc(100vh-14rem)] space-y-4 overflow-y-auto pr-1">
                                <div>
                                    <span class="block text-sm font-semibold text-ink">Foto</span>
                                    <label class="admin-team-dropzone mt-1.5" data-split-dropzone>
                                        <input
                                            class="sr-only"
                                            type="file"
                                            name="gambar"
                                            accept="image/jpeg,image/png,image/webp"
                                            data-preview-image-input
                                            data-split-image-input
                                        >
                                        <img
                                            class="admin-team-dropzone-preview {{ $selectedImageUrl !== '' ? '' : 'hidden' }}"
                                            src="{{ $selectedImageUrl }}"
                                            alt="Pratinjau foto portofolio"
                                            data-split-image-preview
                                        >
                                        <span class="admin-team-dropzone-placeholder {{ $selectedImageUrl !== '' ? 'hidden' : '' }}" data-split-image-placeholder>
                                            <svg class="mx-auto size-5 text-neutral-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                                <polyline points="17 8 12 3 7 8"/>
                                                <line x1="12" y1="3" x2="12" y2="15"/>
                                            </svg>
                                            <span class="mt-2 block text-sm font-medium text-neutral-600">Unggah gambar</span>
                                            <span class="mt-0.5 block text-xs text-neutral-400">klik atau seret file ke sini</span>
                                        </span>
                                        <span class="admin-team-dropzone-replace {{ $selectedImageUrl !== '' ? '' : 'hidden' }}" data-split-image-replace>Ganti gambar</span>
                                    </label>
                                </div>

                                <label class="block text-sm font-semibold text-ink">Judul
                                    <input
                                        class="mt-1.5 w-full rounded-xl"
                                        name="judul"
                                        maxlength="190"
                                        value="{{ $splitFormTitle }}"
                                        data-preview-title
                                        data-split-title-input
                                        required
                                    >
                                </label>

                                <label class="block text-sm font-semibold text-ink" for="portfolio-segment-select">Segmen
                                    <div class="mt-1.5">
                                        <select
                                            id="portfolio-segment-select"
                                            class="w-full rounded-xl"
                                            name="segmen"
                                            data-custom-select
                                            data-split-segment-input
                                        >
                                            @foreach (['Korporat', 'Kampus', 'Instansi'] as $segmentOption)
                                                <option value="{{ $segmentOption }}" @selected($splitFormSegment === $segmentOption)>{{ $segmentOption }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </label>

                                <label class="block text-sm font-semibold text-ink">Tahun
                                    <input
                                        class="mt-1.5 w-full rounded-xl"
                                        name="tahun"
                                        maxlength="20"
                                        placeholder="2025"
                                        value="{{ $splitFormYear }}"
                                        data-split-year-input
                                    >
                                </label>

                                <label class="block text-sm font-semibold text-ink">Lokasi
                                    <input
                                        class="mt-1.5 w-full rounded-xl"
                                        name="lokasi"
                                        maxlength="120"
                                        value="{{ $splitFormLocation }}"
                                        data-split-location-input
                                    >
                                </label>

                                <label class="block text-sm font-semibold text-ink">Deskripsi
                                    <textarea
                                        class="mt-1.5 w-full rounded-xl"
                                        name="deskripsi"
                                        rows="3"
                                        maxlength="10000"
                                        data-preview-description
                                        data-split-desc-input
                                    >{{ $splitFormDesc }}</textarea>
                                </label>

                                <label class="block text-sm font-semibold text-ink">Testimoni
                                    <textarea
                                        class="mt-1.5 w-full rounded-xl"
                                        name="testimoni"
                                        rows="3"
                                        maxlength="2000"
                                        data-split-testimonial-input
                                    >{{ $splitFormTestimonial }}</textarea>
                                </label>

                                <label class="block text-sm font-semibold text-ink">Pemberi testimoni
                                    <input
                                        class="mt-1.5 w-full rounded-xl"
                                        name="pemberi_testimoni"
                                        maxlength="120"
                                        value="{{ $splitFormTestimonialAuthor }}"
                                        data-split-testimonial-author-input
                                    >
                                </label>
                            </div>
                        @elseif ($isDestination)
                            <div class="admin-content-drawer-body max-h-[calc(100vh-14rem)] space-y-4 overflow-y-auto pr-1">
                                <div>
                                    <span class="block text-sm font-semibold text-ink">Foto</span>
                                    <label class="admin-team-dropzone mt-1.5" data-split-dropzone>
                                        <input
                                            class="sr-only"
                                            type="file"
                                            name="gambar"
                                            accept="image/jpeg,image/png,image/webp"
                                            data-preview-image-input
                                            data-split-image-input
                                        >
                                        <img
                                            class="admin-team-dropzone-preview {{ $selectedImageUrl !== '' ? '' : 'hidden' }}"
                                            src="{{ $selectedImageUrl }}"
                                            alt="Pratinjau foto destinasi"
                                            data-split-image-preview
                                        >
                                        <span class="admin-team-dropzone-placeholder {{ $selectedImageUrl !== '' ? 'hidden' : '' }}" data-split-image-placeholder>
                                            <svg class="mx-auto size-5 text-neutral-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                                                <polyline points="17 8 12 3 7 8"/>
                                                <line x1="12" y1="3" x2="12" y2="15"/>
                                            </svg>
                                            <span class="mt-2 block text-sm font-medium text-neutral-600">Unggah gambar</span>
                                            <span class="mt-0.5 block text-xs text-neutral-400">klik atau seret file ke sini</span>
                                        </span>
                                        <span class="admin-team-dropzone-replace {{ $selectedImageUrl !== '' ? '' : 'hidden' }}" data-split-image-replace>Ganti gambar</span>
                                    </label>
                                </div>

                                <label class="block text-sm font-semibold text-ink">Nama
                                    <input
                                        class="mt-1.5 w-full rounded-xl"
                                        name="judul"
                                        maxlength="190"
                                        value="{{ $splitFormTitle }}"
                                        data-preview-title
                                        data-split-title-input
                                        required
                                    >
                                </label>

                                <label class="block text-sm font-semibold text-ink">Wilayah
                                    <input
                                        class="mt-1.5 w-full rounded-xl"
                                        name="wilayah"
                                        maxlength="120"
                                        value="{{ $splitFormRegion }}"
                                        data-split-region-input
                                    >
                                </label>

                                <label class="block text-sm font-semibold text-ink">Kategori
                                    <input
                                        class="mt-1.5 w-full rounded-xl"
                                        name="kategori"
                                        maxlength="120"
                                        value="{{ $splitFormCategory }}"
                                        data-split-category-input
                                    >
                                </label>

                                <label class="block text-sm font-semibold text-ink">Estimasi biaya / orang
                                    <input
                                        class="mt-1.5 w-full rounded-xl"
                                        type="number"
                                        name="estimasi_biaya"
                                        min="0"
                                        step="1000"
                                        value="{{ $splitFormEstimatedCost }}"
                                        data-split-cost-input
                                    >
                                </label>

                                <label class="block text-sm font-semibold text-ink">Kata kunci (untuk rekomendasi)
                                    <input
                                        class="mt-1.5 w-full rounded-xl"
                                        name="kata_kunci"
                                        maxlength="500"
                                        value="{{ $splitFormKeywords }}"
                                        data-split-keywords-input
                                    >
                                </label>

                                <label class="block text-sm font-semibold text-ink">Deskripsi
                                    <textarea
                                        class="mt-1.5 w-full rounded-xl"
                                        name="deskripsi"
                                        rows="3"
                                        maxlength="10000"
                                        data-preview-description
                                        data-split-desc-input
                                    >{{ $splitFormDesc }}</textarea>
                                </label>
                            </div>
                        @elseif ($isFaq)
                            <label class="block text-sm font-semibold text-ink">Pertanyaan
                                <input
                                    class="mt-1.5 w-full rounded-xl"
                                    name="judul"
                                    maxlength="190"
                                    value="{{ $splitFormTitle }}"
                                    data-preview-title
                                    data-split-title-input
                                    required
                                >
                            </label>

                            <label class="block text-sm font-semibold text-ink">Jawaban
                                <textarea
                                    class="mt-1.5 w-full rounded-xl"
                                    name="deskripsi"
                                    rows="4"
                                    maxlength="10000"
                                    data-preview-description
                                    data-split-desc-input
                                >{{ $splitFormDesc }}</textarea>
                            </label>
                        @else
                            <label class="block text-sm font-semibold text-ink">Judul
                                <input
                                    class="mt-1.5 w-full rounded-xl"
                                    name="judul"
                                    maxlength="190"
                                    value="{{ $splitFormTitle }}"
                                    data-preview-title
                                    data-split-title-input
                                    required
                                >
                            </label>

                            <label class="block text-sm font-semibold text-ink">Ikon (nama Lucide)
                                <input
                                    class="mt-1.5 w-full rounded-xl"
                                    name="icon"
                                    maxlength="60"
                                    list="lucide-service-icons"
                                    placeholder="Star"
                                    value="{{ $splitFormIcon }}"
                                    data-preview-icon-input
                                    data-split-icon-input
                                >
                                <datalist id="lucide-service-icons">
                                    <option value="Star"></option>
                                    <option value="Map"></option>
                                    <option value="Calendar"></option>
                                    <option value="Gamepad2"></option>
                                    <option value="Bus"></option>
                                    <option value="Users"></option>
                                    <option value="Compass"></option>
                                    <option value="MapPin"></option>
                                </datalist>
                            </label>

                            <label class="block text-sm font-semibold text-ink">Deskripsi
                                <textarea
                                    class="mt-1.5 w-full rounded-xl"
                                    name="deskripsi"
                                    rows="4"
                                    maxlength="10000"
                                    data-preview-description
                                    data-split-desc-input
                                >{{ $splitFormDesc }}</textarea>
                            </label>
                        @endif

                        <div class="flex flex-wrap items-center gap-2.5 pt-1">
                            <button
                                class="rounded-full bg-brand px-6 py-2 text-sm font-semibold text-white"
                                type="submit"
                            >Simpan</button>
                            <button
                                class="admin-content-secondary-btn rounded-full border border-neutral-200/80 bg-white px-5 py-2 text-sm font-semibold text-ink"
                                type="button"
                                data-split-cancel
                            >Batal</button>
                            <div class="admin-team-preview-slot ml-auto">
                                @include('admin.content.preview', ['contentType' => $type, 'content' => $selectedItem])
                            </div>
                        </div>
                    </form>
                </div>
            </aside>
        </div>
    @else
        <header class="mb-6 flex flex-wrap items-end justify-between gap-4">
            <div class="min-w-0">
                <p class="text-xs font-bold tracking-[0.18em] text-brand">SITUS WEB</p>
                <h1 class="mt-2 text-3xl font-bold sm:text-4xl">Konten Web</h1>
                <p class="mt-2 text-copy">Kelola konten yang tampil di situs. Item yang dinonaktifkan tetap tersimpan.</p>
            </div>
            <button
                class="admin-content-add-btn inline-flex shrink-0 items-center gap-2 rounded-full bg-brand px-5 py-2.5 text-sm font-semibold text-white"
                type="button"
                data-content-create-toggle
                aria-expanded="{{ $shouldOpenCreateDrawer ? 'true' : 'false' }}"
                aria-controls="content-create-drawer"
            >
                <span class="text-base leading-none" aria-hidden="true">+</span>
                <span>Tambah {{ $typeLabel }}</span>
            </button>
        </header>

        <p class="mb-6 rounded-2xl border border-amber-200/80 bg-amber-50/90 p-4 text-sm text-amber-900 shadow-none">
            Konten awal yang diberi label <strong>CONTOH</strong> adalah data tampilan awal. Periksa dan sesuaikan sebelum digunakan sebagai informasi resmi.
        </p>

        <nav class="mb-6 flex flex-wrap gap-2" aria-label="Kategori konten">
            @foreach ($typeLinks as $typeLink)
                <a
                    class="admin-content-tab rounded-full border px-4 py-2 text-sm font-semibold {{ $typeLink->className }}"
                    href="{{ $typeLink->url }}"
                    data-content-tab-link
                    @if ($typeLink->isCurrent) aria-current="page" @endif
                >{{ $typeLink->label }}</a>
            @endforeach
        </nav>

        <div class="admin-content-layout flex flex-col gap-6 overflow-hidden lg:flex-row lg:items-start" data-content-layout>
            <div class="min-w-0 flex-1 space-y-4">
                @forelse ($contents as $content)
                    @php
                        $contentImage = $content->metadata['image'] ?? $content->metadata['gambar'] ?? null;
                    @endphp
                    <article class="admin-content-card rounded-2xl border border-neutral-200/80 bg-white p-5 shadow-none">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="flex min-w-0 items-start gap-4">
                                @if (is_string($contentImage) && $contentImage !== '')
                                    <img
                                        class="size-20 shrink-0 rounded-xl border border-neutral-200/70 object-cover"
                                        src="{{ str_starts_with($contentImage, 'http') ? $contentImage : asset($contentImage) }}"
                                        alt="Gambar {{ $content->judul }}"
                                        loading="lazy"
                                    >
                                @endif
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h2 class="font-bold">{{ $content->judul }}</h2>
                                        @if ($content->metadata['contoh'] ?? false)
                                            <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-bold text-amber-900">CONTOH</span>
                                        @endif
                                    </div>
                                    <p class="mt-1 text-sm text-copy">{{ $content->slug ?: 'Tanpa slug' }} · Urutan {{ $content->urutan }} · {{ $content->aktif ? 'Aktif' : 'Nonaktif' }} · {{ ucfirst($content->status) }}</p>
                                    @foreach (['wilayah', 'kategori', 'lokasi', 'tahun', 'penulis', 'icon'] as $metadataKey)
                                        @if (is_scalar(data_get($content->metadata, $metadataKey)))
                                            <p class="mt-1 text-xs text-copy">{{ ucfirst($metadataKey) }}: {{ data_get($content->metadata, $metadataKey) }}</p>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                            <button
                                class="admin-content-secondary-btn shrink-0 rounded-full border border-neutral-200/80 bg-white px-4 py-2 text-sm font-semibold"
                                type="button"
                                data-content-edit-toggle
                                aria-expanded="false"
                            >Edit</button>
                        </div>
                        <p class="mt-3 whitespace-pre-line text-sm text-copy">{{ $content->deskripsi }}</p>
                        <form class="mt-3" action="{{ route('admin.content.destroy', $content) }}" method="POST" onsubmit="return confirm('Nonaktifkan konten ini?')">
                            @csrf
                            @method('DELETE')
                            <button class="text-sm font-semibold text-red-700 underline" type="submit">Nonaktifkan</button>
                        </form>
                        <div class="admin-content-edit-panel mt-4 hidden border-t border-neutral-200/70 pt-4" data-content-edit-panel>
                            <form class="admin-content-form grid gap-3 sm:grid-cols-2" action="{{ route('admin.content.update', $content) }}" method="POST" enctype="multipart/form-data" data-content-preview-form>
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="jenis" value="{{ $content->jenis }}">
                                <label class="text-sm font-semibold">Judul
                                    <input class="mt-1 w-full rounded-xl" name="judul" data-preview-title value="{{ $content->judul }}" required>
                                </label>
                                <label class="text-sm font-semibold">Slug
                                    <input class="mt-1 w-full rounded-xl" name="slug" value="{{ $content->slug }}">
                                </label>
                                <label class="text-sm font-semibold sm:col-span-2">Deskripsi
                                    <textarea class="mt-1 w-full rounded-xl" name="deskripsi" data-preview-description rows="3">{{ $content->deskripsi }}</textarea>
                                </label>
                                @if ($content->jenis === 'portofolio')
                                    <label class="text-sm font-semibold sm:col-span-2">Ganti gambar
                                        <input class="mt-1 w-full rounded-xl" type="file" name="gambar" accept="image/jpeg,image/png,image/webp" data-preview-image-input>
                                    </label>
                                @endif
                                <label class="text-sm font-semibold sm:col-span-2">Metadata JSON (opsional)
                                    <textarea class="mt-1 w-full rounded-xl font-mono text-xs" name="metadata_json" data-preview-metadata rows="4">{{ json_encode($content->metadata ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</textarea>
                                </label>
                                <label class="text-sm font-semibold">Urutan
                                    <input class="mt-1 w-full rounded-xl" type="number" name="urutan" min="0" value="{{ $content->urutan }}" required>
                                </label>
                                <label class="text-sm font-semibold">Status
                                    <select class="mt-1 w-full rounded-xl" name="status">
                                        <option value="tampil" @selected($content->status === 'tampil')>Tampil</option>
                                        <option value="draf" @selected($content->status === 'draf')>Draf</option>
                                        <option value="tersembunyi" @selected($content->status === 'tersembunyi')>Tersembunyi</option>
                                    </select>
                                </label>
                                <label class="flex items-center gap-2 text-sm font-semibold">
                                    <input type="checkbox" name="aktif" value="1" @checked($content->aktif)> Aktif
                                </label>
                                @include('admin.content.preview', ['contentType' => $content->jenis, 'content' => $content, 'previewNumber' => $loop->iteration])
                                <div class="sm:col-span-2">
                                    <button class="rounded-full bg-ink px-5 py-2.5 text-sm font-bold text-white" type="submit">Simpan perubahan</button>
                                </div>
                            </form>
                        </div>
                    </article>
                @empty
                    <p class="rounded-2xl border border-dashed border-neutral-200/80 bg-white p-8 text-center text-copy shadow-none">Belum ada konten pada kategori {{ $typeLabel }}.</p>
                @endforelse
                {{ $contents->links() }}
            </div>

            <aside
                id="content-create-drawer"
                class="admin-content-drawer w-full shrink-0 lg:w-[400px] {{ $shouldOpenCreateDrawer ? 'is-open' : 'hidden' }}"
                data-content-create-drawer
                data-content-type="{{ $type }}"
                data-initial-open="{{ $shouldOpenCreateDrawer ? 'true' : 'false' }}"
                aria-label="Form tambah {{ $typeLabel }}"
                aria-hidden="{{ $shouldOpenCreateDrawer ? 'false' : 'true' }}"
                @if (! $shouldOpenCreateDrawer) inert @endif
            >
                <div class="overflow-hidden rounded-2xl border border-neutral-200/80 bg-white shadow-none">
                    <div class="flex items-start justify-between gap-3 border-b border-neutral-200/70 px-5 py-4">
                        <div class="min-w-0">
                            <p class="text-[11px] font-bold uppercase tracking-[0.16em] text-brand">Tambah baru</p>
                            <h2 class="mt-0.5 truncate text-lg font-bold">{{ $typeLabel }}</h2>
                        </div>
                        <button
                            class="admin-content-close-btn grid size-9 shrink-0 place-items-center rounded-full border border-neutral-200/80 bg-white text-neutral-600"
                            type="button"
                            data-content-create-close
                            aria-label="Tutup form tambah {{ $typeLabel }}"
                        >
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M18 6 6 18M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>

                    <form
                        class="admin-content-form flex flex-col"
                        action="{{ route('admin.content.store') }}"
                        method="POST"
                        enctype="multipart/form-data"
                        data-content-preview-form
                        data-content-create-form
                    >
                        @csrf
                        <input type="hidden" name="jenis" value="{{ $type }}">

                        <div class="admin-content-drawer-body space-y-4 overflow-y-auto px-5 py-4 max-h-[calc(100vh-14rem)]">
                            @if ($shouldOpenCreateDrawer)
                                <p class="rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-semibold text-red-700" role="alert">{{ $errors->first() }}</p>
                            @endif

                            <div class="rounded-xl border border-neutral-200/70 bg-neutral-50/80 p-3.5 text-xs leading-relaxed text-copy">
                                @switch($type)
                                    @case('klien')
                                        Maksimal 40 nama klien tampil di seluruh bagian situs. Metadata <code>bagian</code> membedakan <code>beranda</code> dan <code>tentang</code>.
                                        @break
                                    @case('testimoni')
                                        Maksimal 6 testimoni tampil di seluruh bagian situs. Deskripsi adalah kutipan; metadata <code>bagian</code> membedakan <code>beranda</code> dan <code>tentang</code>.
                                        @break
                                    @default
                                        Gunakan urutan dari angka terkecil untuk menentukan posisi konten.
                                @endswitch
                            </div>

                            <div class="grid gap-3.5">
                                <label class="text-sm font-semibold">Judul
                                    <input class="mt-1 w-full rounded-xl" name="judul" data-preview-title maxlength="190" value="{{ $oldForCreate('judul') }}" required>
                                </label>
                                <label class="text-sm font-semibold">Slug (opsional)
                                    <input class="mt-1 w-full rounded-xl" name="slug" maxlength="190" value="{{ $oldForCreate('slug') }}">
                                </label>
                                <label class="text-sm font-semibold">Deskripsi
                                    <textarea class="mt-1 w-full rounded-xl" name="deskripsi" data-preview-description rows="3" maxlength="10000">{{ $oldForCreate('deskripsi') }}</textarea>
                                </label>
                                @if ($supportsImages)
                                    <label class="text-sm font-semibold">Gambar
                                        <input class="mt-1 w-full rounded-xl" type="file" name="gambar" accept="image/jpeg,image/png,image/webp" data-preview-image-input>
                                        <span class="mt-1 block text-xs font-normal text-copy">JPG, PNG, atau WebP; maksimal 4 MB.</span>
                                    </label>
                                @endif
                                <label class="text-sm font-semibold">Metadata JSON (opsional)
                                    @switch($type)
                                        @case('destinasi')
                                            <textarea class="mt-1 w-full rounded-xl font-mono text-xs" name="metadata_json" data-preview-metadata rows="4" placeholder='{"wilayah":"Bali","kategori":"Alam"}'>{{ $oldForCreate('metadata_json') }}</textarea>
                                            @break
                                        @case('portofolio')
                                            <textarea class="mt-1 w-full rounded-xl font-mono text-xs" name="metadata_json" data-preview-metadata rows="4" placeholder='{"lokasi":"Bandung","kategori":"Instansi","tahun":"2026"}'>{{ $oldForCreate('metadata_json') }}</textarea>
                                            @break
                                        @case('testimoni')
                                            <textarea class="mt-1 w-full rounded-xl font-mono text-xs" name="metadata_json" data-preview-metadata rows="4" placeholder='{"penulis":"HR Manager"}'>{{ $oldForCreate('metadata_json') }}</textarea>
                                            @break
                                        @default
                                            <textarea class="mt-1 w-full rounded-xl font-mono text-xs" name="metadata_json" data-preview-metadata rows="4" placeholder='{"icon":"map"}'>{{ $oldForCreate('metadata_json') }}</textarea>
                                    @endswitch
                                </label>
                                <div class="grid gap-3.5 sm:grid-cols-2">
                                    <label class="text-sm font-semibold">Urutan
                                        <input class="mt-1 w-full rounded-xl" type="number" name="urutan" min="0" value="{{ $oldForCreate('urutan', 0) }}" required>
                                    </label>
                                    <label class="text-sm font-semibold">Status
                                        <select class="mt-1 w-full rounded-xl" name="status">
                                            <option value="tampil" @selected($oldForCreate('status', 'tampil') === 'tampil')>Tampil</option>
                                            <option value="draf" @selected($oldForCreate('status') === 'draf')>Draf</option>
                                            <option value="tersembunyi" @selected($oldForCreate('status') === 'tersembunyi')>Tersembunyi</option>
                                        </select>
                                    </label>
                                </div>
                                <label class="flex items-center gap-2 text-sm font-semibold">
                                    <input type="checkbox" name="aktif" value="1" @checked($shouldOpenCreateDrawer ? (bool) old('aktif') : true)> Aktif
                                </label>
                                @include('admin.content.preview', ['contentType' => $type, 'content' => null])
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-end gap-2.5 border-t border-neutral-200/70 bg-neutral-50/70 px-5 py-3.5">
                            <button
                                class="admin-content-secondary-btn rounded-full border border-neutral-200/80 bg-white px-4 py-2 text-sm font-semibold"
                                type="button"
                                data-content-create-close
                            >Batal</button>
                            <button
                                class="rounded-full bg-brand px-5 py-2 text-sm font-semibold text-white"
                                type="submit"
                            >Simpan konten</button>
                        </div>
                    </form>
                </div>
            </aside>
        </div>
    @endif
@endsection
