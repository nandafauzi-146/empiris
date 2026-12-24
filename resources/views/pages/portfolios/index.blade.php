@extends('layouts.public')

@section('title', 'Portofolio — Empirise Jalan-Jalan')
@section('meta_description', 'Lihat contoh kegiatan dan perjalanan yang didampingi oleh Empirise Jalan-Jalan.')

@section('content')
    @php
        $portfolioPresets = config('empirise.portfolios', []);
        $portfolios = collect($portfolioPresets)
            ->map(fn (array $item, string $slug): array => [
                $item['title'],
                $item['location'],
                $item['category'],
                $item['year'],
                $slug,
                $item['cover'],
            ])
            ->values()
            ->all();

        if (in_array('portofolio', $managedContentTypes, true)) {
            $portfolios = $managedContent->get('portofolio', collect())
                ->reject(fn ($content): bool => ($content->slug ?? '') === 'wisuda-wisata-angkatan')
                ->take(6)
                ->map(function ($content) use ($portfolioPresets): array {
                    $slug = $content->slug ?? '';
                    $rawImage = $content->metadata['image'] ?? $content->metadata['gambar'] ?? '';
                    $resolvedImage = (is_string($rawImage) && $rawImage !== '' && ! str_starts_with($rawImage, 'images/figma/'))
                        ? $rawImage
                        : ($portfolioPresets[$slug]['cover'] ?? null);

                    return [
                        $content->judul,
                        $content->metadata['lokasi'] ?? $content->metadata['location'] ?? '',
                        $content->metadata['kategori'] ?? $content->metadata['category'] ?? '',
                        $content->metadata['tahun'] ?? $content->metadata['year'] ?? '',
                        $slug,
                        $resolvedImage,
                    ];
                })->all();
        }
        $preferredOrder = [
            'gathering-tahunan-400-karyawan' => 0,
            'studi-lapangan-mahasiswa-arsitektur' => 1,
            'outbound-pegawai-dinas' => 2,
            'team-building-startup-teknologi' => 3,
            'rapat-kerja-nasional-instansi' => 4,
        ];

        usort($portfolios, function (array $a, array $b) use ($preferredOrder): int {
            $orderA = $preferredOrder[$a[4]] ?? 999;
            $orderB = $preferredOrder[$b[4]] ?? 999;

            return $orderA <=> $orderB;
        });

        $categories = ['Korporat', 'Kampus', 'Instansi'];
    @endphp

    <div class="public-page portfolio-index-page">
        <section class="portfolio-index-section page-shell">
            <header class="portfolio-index-header">
                <p class="section-eyebrow">PORTOFOLIO</p>
                <h1>Hasil kerja kami</h1>

                <div class="portfolio-filter-pills" role="group" aria-label="Filter kategori portofolio" data-portfolio-filters>
                    <button
                        type="button"
                        class="portfolio-filter-pill is-active"
                        data-portfolio-filter=""
                        aria-pressed="true"
                    >
                        Semua
                    </button>
                    @foreach ($categories as $categoryOption)
                        <button
                            type="button"
                            class="portfolio-filter-pill"
                            data-portfolio-filter="{{ $categoryOption }}"
                            aria-pressed="false"
                        >
                            {{ $categoryOption }}
                        </button>
                    @endforeach
                </div>
            </header>

            <div class="portfolio-grid">
                @foreach ($portfolios as [$title, $location, $category, $year, $slug, $image])
                    @php
                        $href = array_key_exists($slug, $portfolioPresets)
                            ? route('portfolios.show', $slug)
                            : route('portfolios.index');
                        $imageUrl = $image
                            ? (str_starts_with($image, 'http') ? $image : asset($image))
                            : null;
                    @endphp
                    <a
                        href="{{ $href }}"
                        class="portfolio-index-card"
                        data-portfolio-listing
                        data-category="{{ $category }}"
                    >
                        <div class="portfolio-index-media">
                            @if ($imageUrl)
                                <img src="{{ $imageUrl }}" alt="{{ $title }}" loading="lazy">
                            @else
                                <div class="portfolio-index-fallback" aria-hidden="true">
                                    <span>{{ $category }}</span>
                                </div>
                            @endif
                        </div>
                        <div class="portfolio-index-body">
                            <div class="portfolio-index-meta">
                                <span class="portfolio-index-badge">{{ $category }}</span>
                                <span class="portfolio-index-year">{{ $year }}</span>
                            </div>
                            <h2>{{ $title }}</h2>
                        </div>
                    </a>
                @endforeach
            </div>

            <p class="listing-empty hidden" data-portfolio-empty>Tidak ada portofolio yang cocok dengan pilihan Anda.</p>
        </section>
    </div>
@endsection
