@extends('layouts.public')

@section('title', 'Destinasi — Empirise Jalan-Jalan')
@section('meta_description', 'Jelajahi pilihan destinasi perjalanan di Indonesia bersama Empirise Jalan-Jalan.')

@section('content')
    @php
        $featuredDestination = $destinations->firstWhere('slug', 'bali')
            ?? $destinations->firstWhere('slug', 'labuan-bajo')
            ?? $destinations->first();
        $featuredImage = $featuredDestination
            ? (str_starts_with($featuredDestination['image'], 'http')
                ? $featuredDestination['image']
                : asset($featuredDestination['image']))
            : asset('images/figma/bali.png');
    @endphp

    <div class="public-page">
        <section class="content-section destination-directory-section page-shell">
            <div class="destination-showcase-frame" aria-label="Pencarian dan sorotan destinasi Empirise">
                <div class="destination-showcase-backdrop" aria-hidden="true">
                    <img class="destination-showcase-bg" src="{{ $featuredImage }}" alt="" loading="eager">
                    <span class="destination-showcase-scrim"></span>
                </div>

                <div class="destination-showcase-inner">
                    <div class="destination-showcase-hero-copy">
                        <p class="destination-showcase-kicker">
                            <span class="destination-kicker-dash" aria-hidden="true"></span>
                            <span>DESTINASI EMPIRISE</span>
                        </p>

                        <div class="destination-showcase-proof">
                            <div class="destination-proof-avatars" aria-hidden="true">
                                <img src="{{ asset('images/figma/yogyakarta.png') }}" alt="">
                                <img src="{{ asset('images/figma/bali.png') }}" alt="">
                                <img src="{{ asset('images/figma/solo.png') }}" alt="">
                                <img src="{{ asset('images/figma/labuan-bajo.png') }}" alt="">
                                <span class="destination-proof-plus">+24</span>
                            </div>
                            <p>120+ rombongan merencanakan perjalanan bersama Empirise</p>
                        </div>

                        <h1>Temukan tempat untuk cerita perjalanan berikutnya.</h1>
                        <p class="destination-showcase-subtitle">
                            Pilihan kota budaya, alam, dan pesisir untuk perjalanan bersama tim, keluarga, atau komunitas.
                        </p>
                    </div>

                    <div class="destination-search-widget" aria-label="Filter destinasi">
                        <div class="destination-widget-tabs" role="tablist" aria-label="Filter cepat kategori destinasi">
                            <button type="button" class="destination-widget-tab is-active" data-destination-quick-category="" aria-pressed="true">Semua</button>
                            <button type="button" class="destination-widget-tab" data-destination-quick-category="Budaya" aria-pressed="false">Budaya</button>
                            <button type="button" class="destination-widget-tab" data-destination-quick-category="Alam" aria-pressed="false">Alam</button>
                            <button type="button" class="destination-widget-tab" data-destination-quick-category="Kota" aria-pressed="false">Kota</button>
                        </div>

                        <div class="destination-widget-panel">
                            <div class="destination-widget-subbar">
                                <div class="destination-widget-sublinks" role="group" aria-label="Filter cepat wilayah">
                                    <button type="button" class="destination-sublink is-active" data-destination-quick-region="" aria-pressed="true">Semua Wilayah</button>
                                    <button type="button" class="destination-sublink" data-destination-quick-region="Jawa Tengah & DIY" aria-pressed="false">Jawa Tengah &amp; DIY</button>
                                    <button type="button" class="destination-sublink" data-destination-quick-region="Bali" aria-pressed="false">Bali</button>
                                    <button type="button" class="destination-sublink" data-destination-quick-region="Nusa Tenggara" aria-pressed="false">Nusa Tenggara</button>
                                    <button type="button" class="destination-sublink" data-destination-quick-region="Jawa Timur" aria-pressed="false">Jawa Timur</button>
                                </div>
                                <span class="destination-filter-count" data-destination-count>{{ $destinations->count() }} destinasi</span>
                            </div>

                            <div class="destination-widget-fields">
                                <label class="destination-widget-field destination-widget-search" for="destination-search">
                                    <span class="destination-field-label">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M12 21s-6-5.3-6-10a6 6 0 1 1 12 0c0 4.7-6 10-6 10Z" />
                                            <circle cx="12" cy="11" r="2.2" />
                                        </svg>
                                        Cari destinasi
                                    </span>
                                    <input id="destination-search" type="search" placeholder="Contoh: Solo, Bali, Malang..." data-destination-search>
                                </label>

                                <label class="destination-widget-field" for="destination-region">
                                    <span class="destination-field-label">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <circle cx="12" cy="12" r="9" />
                                            <path d="M3 12h18M12 3a14.5 14.5 0 0 1 0 18M12 3a14.5 14.5 0 0 0 0 18" />
                                        </svg>
                                        Wilayah
                                    </span>
                                    <select id="destination-region" data-destination-region data-custom-select>
                                        <option value="">Semua wilayah</option>
                                        <option>Jawa Tengah &amp; DIY</option>
                                        <option>Jawa Timur</option>
                                        <option>Bali</option>
                                        <option>Nusa Tenggara</option>
                                        <option>Jawa Barat</option>
                                        <option>DKI Jakarta</option>
                                    </select>
                                </label>

                                <label class="destination-widget-field" for="destination-category">
                                    <span class="destination-field-label">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M4 7h16M4 12h10M4 17h7" />
                                        </svg>
                                        Kategori
                                    </span>
                                    <select id="destination-category" data-destination-category data-custom-select>
                                        <option value="">Semua kategori</option>
                                        <option>Budaya</option>
                                        <option>Alam</option>
                                        <option>Kota</option>
                                    </select>
                                </label>

                                <button class="destination-widget-submit" type="button" data-destination-scroll-results>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <circle cx="11" cy="11" r="7" />
                                        <path d="m20 20-3.5-3.5" />
                                    </svg>
                                    <span>Cari Rute</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="destination-grid" id="destination-grid">
                @foreach ($destinations as $destination)
                    <a
                        class="destination-listing-card"
                        href="{{ route('destinations.show', $destination['slug']) }}"
                        data-destination-listing
                        data-name="{{ $destination['name'] }}"
                        data-region="{{ $destination['region'] }}"
                        data-category="{{ $destination['category'] }}"
                    >
                        <img src="{{ str_starts_with($destination['image'], 'http') ? $destination['image'] : asset($destination['image']) }}" alt="" loading="lazy">
                        <div class="destination-listing-body">
                            <p class="destination-listing-eyebrow">{{ $destination['region'] }} <span aria-hidden="true">/</span> {{ $destination['category'] }}</p>
                            <h2>{{ $destination['name'] }}</h2>
                            <span class="destination-listing-cta">
                                Detail
                                <svg viewBox="0 0 16 16" aria-hidden="true">
                                    <path d="M6 3.5 10.5 8 6 12.5" />
                                </svg>
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>
            <p class="listing-empty hidden" data-destination-empty>Tidak ada destinasi yang cocok dengan pilihan Anda.</p>
        </section>
    </div>
@endsection
