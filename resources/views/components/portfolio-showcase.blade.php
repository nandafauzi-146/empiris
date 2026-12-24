@props([
    'portfolios',
    'showAllLink' => false,
])

@php
    $defaultPortfolios = config('empirise.portfolios', []);
    $initialSlideOffset = min(3, max(0, count($portfolios) - 1));
@endphp

<div
    class="portfolio-carousel"
    role="region"
    aria-label="Portofolio pilihan"
    aria-roledescription="carousel"
    data-portfolio-carousel
    data-active-index="{{ count($portfolios) + $initialSlideOffset }}"
>
    <div class="portfolio-carousel-viewport">
        @foreach ([0, 1, 2] as $copyIndex)
            @foreach ($portfolios as $index => [$title, $location, $category, $year, $slug, $image])
                @php $isInitialActive = $copyIndex === 1 && $index === $initialSlideOffset; @endphp
                <div
                    class="portfolio-slide {{ $isInitialActive ? 'is-active' : '' }}"
                    role="group"
                    aria-roledescription="slide"
                    aria-label="{{ $index + 1 }} dari {{ count($portfolios) }}"
                    aria-hidden="{{ $isInitialActive ? 'false' : 'true' }}"
                    data-portfolio-slide
                    data-index="{{ $index }}"
                    data-copy="{{ $copyIndex }}"
                >
                    <x-portfolio-card
                        :title="$title"
                        :location="$location"
                        :category="$category"
                        :year="$year"
                        :image="is_string($image) && $image !== '' ? (str_starts_with($image, 'http') ? $image : asset($image)) : null"
                        :href="array_key_exists($slug, $defaultPortfolios) ? route('portfolios.show', $slug) : route('portfolios.index')"
                    />
                </div>
            @endforeach
        @endforeach

        <button
            class="portfolio-carousel-arrow portfolio-carousel-prev"
            type="button"
            aria-label="Portofolio sebelumnya"
            data-portfolio-prev
        >
            <img src="{{ asset('images/figma/icon-chevron-left.svg') }}" alt="" aria-hidden="true">
        </button>
        <button
            class="portfolio-carousel-arrow portfolio-carousel-next"
            type="button"
            aria-label="Portofolio berikutnya"
            data-portfolio-next
        >
            <img src="{{ asset('images/figma/icon-chevron-right.svg') }}" alt="" aria-hidden="true">
        </button>
    </div>

    <div class="portfolio-carousel-dots" role="group" aria-label="Pilih portofolio">
        @foreach ($portfolios as $index => [$title])
            <button
                class="portfolio-carousel-dot {{ $index === $initialSlideOffset ? 'is-active' : '' }}"
                type="button"
                aria-label="Tampilkan {{ $title }}"
                aria-pressed="{{ $index === $initialSlideOffset ? 'true' : 'false' }}"
                data-portfolio-dot="{{ $index }}"
            ></button>
        @endforeach
    </div>

    @if ($showAllLink)
        <div class="section-actions">
            <a class="button-secondary button-secondary-dark" href="{{ route('portfolios.index') }}">
                Semua portofolio <span aria-hidden="true">→</span>
            </a>
        </div>
    @endif
</div>
