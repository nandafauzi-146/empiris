@extends('layouts.public')
@php
    $destinationName = $destination['name'];
    $destinationRegion = $destination['region'];
    $destinationCategory = $destination['category'];
    $destinationDescription = $destination['description'];
    $cityRegularPackages = $regularPackages ?? \App\Support\DestinationPackageCatalog::regularForCity($destination);
    $cityCustomPackage = $customPackage ?? \App\Support\DestinationPackageCatalog::customForCity($destination);
    $totalPackagesCount = count($cityRegularPackages) + 1;
    $otherCities = $otherDestinations ?? collect(\App\Http\Controllers\Public\DestinationController::defaultCitySummaries())
        ->reject(fn (array $item): bool => $item['slug'] === $destination['slug'])
        ->take(4)
        ->values();
@endphp

@section('title', $destinationName.' — Destinasi Empirise')
@section('meta_description', $destinationDescription)

@section('content')
    <div class="public-page">
        <section class="destination-detail-hero">
            <img src="{{ str_starts_with($destination['image'], 'http') ? $destination['image'] : asset($destination['image']) }}" alt="" fetchpriority="high">
            <div class="destination-detail-shade" aria-hidden="true"></div>
            <div class="page-shell destination-detail-copy">
                <a class="destination-back-pill" href="{{ route('destinations.index') }}">
                    <svg viewBox="0 0 16 16" aria-hidden="true">
                        <path d="M10 3.5 5.5 8 10 12.5" />
                    </svg>
                    <span>Semua destinasi</span>
                </a>
                <p class="section-eyebrow">{{ $destinationRegion }} <span aria-hidden="true">/</span> {{ $destinationCategory }}</p>
                <h1 class="destination-detail-title">{{ $destinationName }}</h1>
                <p>{{ $destinationDescription }}</p>
            </div>
        </section>

        <section class="content-section destination-packages-section page-shell" aria-labelledby="destination-packages-heading">
            <header class="destination-packages-header">
                <p class="section-eyebrow">{{ $totalPackagesCount }} PAKET TERSEDIA</p>
                <h2 id="destination-packages-heading">Paket Wisata {{ $destinationName }}</h2>
            </header>

            <div class="destination-package-grid">
                @foreach ($cityRegularPackages as $package)
                    <a
                        class="destination-package-card"
                        href="{{ route('packages.show', $package['slug']) }}"
                        aria-label="Lihat detail {{ $package['title'] }}"
                    >
                        <img src="{{ asset($package['image']) }}" alt="" loading="lazy">
                        <span class="destination-package-scrim" aria-hidden="true"></span>
                        <div class="destination-package-content">
                            <div class="destination-package-info">
                                <h3>{{ $package['title'] }}</h3>
                                <p class="destination-package-duration">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <circle cx="12" cy="12" r="9" />
                                        <path d="M12 7v5l3 2" />
                                    </svg>
                                    <span>{{ $package['duration'] }}</span>
                                </p>
                            </div>
                            <span class="destination-package-detail-pill">Detail</span>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>

        <section class="content-section destination-addon-section page-shell" aria-labelledby="destination-addon-heading">
            <h2 class="destination-subsection-title" id="destination-addon-heading">Layanan Tambahan</h2>

            <a
                class="destination-addon-card"
                href="{{ route('packages.show', $cityCustomPackage['slug']) }}"
                aria-label="Lihat detail Custom Tour {{ $destinationName }}"
            >
                <img src="{{ asset($cityCustomPackage['image']) }}" alt="" loading="lazy">
                <span class="destination-addon-scrim" aria-hidden="true"></span>
                <div class="destination-addon-content">
                    <div class="destination-addon-copy">
                        <h3>{{ $cityCustomPackage['title'] }}</h3>
                        <p>{{ $cityCustomPackage['summary'] }}</p>
                    </div>
                    <span class="destination-addon-detail-pill">DETAIL</span>
                </div>
            </a>
        </section>

        @if ($otherCities->isNotEmpty())
            <section class="content-section destination-other-section page-shell" aria-labelledby="destination-other-heading">
                <h2 class="destination-subsection-title" id="destination-other-heading">Destinasi lainnya</h2>

                <div class="destination-other-grid">
                    @foreach ($otherCities as $otherCity)
                        <a
                            class="destination-other-card"
                            href="{{ route('destinations.show', $otherCity['slug']) }}"
                            aria-label="Jelajahi destinasi {{ $otherCity['name'] }}"
                        >
                            <img src="{{ str_starts_with($otherCity['image'], 'http') ? $otherCity['image'] : asset($otherCity['image']) }}" alt="" loading="lazy">
                            <span class="destination-other-scrim" aria-hidden="true"></span>
                            <h3>{{ $otherCity['name'] }}</h3>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
