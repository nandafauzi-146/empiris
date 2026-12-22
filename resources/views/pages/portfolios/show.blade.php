@extends('layouts.public')

@php
    $portfolioPresets = config('empirise.portfolios', []);
    $preset = $portfolioPresets[$slug] ?? null;

    abort_unless($preset !== null || in_array('portofolio', $managedContentTypes, true), 404);

    $portfolioTitle = $preset['title'] ?? '';
    $portfolioLocation = $preset['location'] ?? '';
    $portfolioCategory = $preset['category'] ?? '';
    $portfolioYear = $preset['year'] ?? '';
    $portfolioDescription = $preset['summary'] ?? 'Rincian dokumentasi kegiatan ini belum tersedia di situs. Hubungi tim kami untuk membahas kegiatan serupa.';
    $portfolioGallery = $preset['gallery'] ?? [];

    if (in_array('portofolio', $managedContentTypes, true)) {
        $managedPortfolio = $managedContent->get('portofolio', collect())->firstWhere('slug', $slug);
        abort_unless($managedPortfolio, 404);

        $portfolioTitle = $managedPortfolio->judul;
        $portfolioLocation = $managedPortfolio->metadata['lokasi'] ?? $managedPortfolio->metadata['location'] ?? $portfolioLocation;
        $portfolioCategory = $managedPortfolio->metadata['kategori'] ?? $managedPortfolio->metadata['category'] ?? $portfolioCategory;
        $portfolioYear = $managedPortfolio->metadata['tahun'] ?? $managedPortfolio->metadata['year'] ?? $portfolioYear;
        $portfolioDescription = filled($managedPortfolio->deskripsi) ? $managedPortfolio->deskripsi : $portfolioDescription;

        $managedImage = $managedPortfolio->metadata['image'] ?? $managedPortfolio->metadata['gambar'] ?? null;
        if (is_string($managedImage) && $managedImage !== '' && ! str_starts_with($managedImage, 'images/figma/') && $portfolioGallery === []) {
            $portfolioGallery = [
                ['image' => $managedImage, 'caption' => 'Dokumentasi 01 — '.$portfolioTitle],
            ];
        }
    }

    $resolveAsset = static fn (string $path): string => str_starts_with($path, 'http') ? $path : asset($path);
@endphp

@section('title', $portfolioTitle.' — Portofolio Empirise')
@section('meta_description', $portfolioDescription)

@section('content')
    <div class="public-page">
        <section class="page-intro page-intro-compact page-shell portfolio-detail-header">
            <a class="portfolio-back-link" href="{{ route('portfolios.index') }}">
                <span aria-hidden="true">←</span> Kembali ke portofolio
            </a>

            <div class="portfolio-detail-meta">
                @if ($portfolioCategory !== '')
                    <span class="portfolio-detail-badge">{{ $portfolioCategory }}</span>
                @endif
                @if ($portfolioYear !== '')
                    <span>{{ $portfolioYear }}</span>
                @endif
                @if ($portfolioLocation !== '')
                    <span class="portfolio-detail-location">
                        <img src="{{ asset('images/figma/icon-pin.svg') }}" alt="" aria-hidden="true">
                        {{ $portfolioLocation }}
                    </span>
                @endif
            </div>

            <h1>{{ $portfolioTitle }}</h1>
            <p class="portfolio-detail-summary">{{ $portfolioDescription }}</p>
        </section>

        @if ($portfolioGallery !== [])
            <section
                class="content-section page-shell portfolio-gallery-section"
                aria-label="Galeri dokumentasi kegiatan"
                data-portfolio-gallery
            >
                <div
                    class="portfolio-gallery-shell"
                    role="region"
                    aria-roledescription="carousel"
                    aria-label="Galeri foto {{ $portfolioTitle }}"
                >
                    <div class="portfolio-gallery-viewport" data-gallery-viewport>
                        <div class="portfolio-gallery-track" style="--gallery-count: {{ count($portfolioGallery) }}" data-gallery-track>
                            @foreach ($portfolioGallery as $index => $slide)
                                @php
                                    $isInitial = $index === 0;
                                    [$captionEyebrow, $captionTitle] = array_pad(explode(' — ', $slide['caption'], 2), 2, '');
                                    if ($captionTitle === '') {
                                        $captionTitle = $captionEyebrow;
                                        $captionEyebrow = 'Dokumentasi '.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);
                                    }
                                @endphp
                                <button
                                    type="button"
                                    class="portfolio-gallery-slide {{ $isInitial ? 'is-active' : '' }}"
                                    data-gallery-slide
                                    data-index="{{ $index }}"
                                    aria-label="Tampilkan {{ $slide['caption'] }}"
                                    aria-pressed="{{ $isInitial ? 'true' : 'false' }}"
                                >
                                    <img
                                        src="{{ $resolveAsset($slide['image']) }}"
                                        alt="{{ $slide['caption'] }}"
                                        loading="{{ $isInitial ? 'eager' : 'lazy' }}"
                                        draggable="false"
                                    >
                                    <span class="portfolio-gallery-scrim" aria-hidden="true"></span>
                                    <span class="portfolio-gallery-caption">
                                        <span class="portfolio-gallery-caption-eyebrow">{{ $captionEyebrow }}</span>
                                        <span class="portfolio-gallery-caption-title">{{ $captionTitle }}</span>
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="portfolio-gallery-controls">
                    <div
                        class="portfolio-gallery-progress"
                        role="progressbar"
                        aria-label="Progres galeri dokumentasi"
                        aria-valuemin="1"
                        aria-valuemax="{{ count($portfolioGallery) }}"
                        aria-valuenow="1"
                        data-gallery-progress
                    >
                        <span style="width: {{ (1 / count($portfolioGallery)) * 100 }}%" data-gallery-progress-bar></span>
                    </div>

                    <div class="portfolio-gallery-numbers" role="group" aria-label="Pilih slide dokumentasi">
                        @foreach ($portfolioGallery as $index => $slide)
                            <button
                                type="button"
                                class="portfolio-gallery-number {{ $index === 0 ? 'is-active' : '' }}"
                                data-gallery-index="{{ $index }}"
                                aria-label="Slide {{ $index + 1 }}: {{ $slide['caption'] }}"
                                aria-pressed="{{ $index === 0 ? 'true' : 'false' }}"
                            >
                                {{ $index + 1 }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="portfolio-detail-cta">
                    <x-consultation-button :href="route('consultation.create')" />
                </div>
            </section>
        @else
            <section class="content-section page-shell">
                <x-consultation-button :href="route('consultation.create')" />
            </section>
        @endif
    </div>
@endsection
