@extends('layouts.public')

@section('title', 'Layanan — Empirise Jalan-Jalan')
@section('meta_description', 'Lihat layanan tour & wisata, event & gathering, outbound, rental armada, team building, dan kunjungan industri dari Empirise.')

@section('content')
    @php
        $services = [
            ['title' => 'Tour & Wisata', 'description' => 'Perjalanan wisata domestik dan internasional dengan itinerary yang disesuaikan untuk rombongan perusahaan, kampus, dan komunitas.', 'slug' => 'tour-wisata', 'icon' => 'map'],
            ['title' => 'Event & Gathering', 'description' => 'Perencanaan acara perusahaan, family gathering, dan perayaan korporat mulai dari konsep hingga pelaksanaan di lapangan.', 'slug' => 'event-gathering', 'icon' => 'calendar'],
            ['title' => 'Outbound', 'description' => 'Program outbound dan fun games interaktif bersama fasilitator berpengalaman untuk membangun keakraban peserta.', 'slug' => 'outbound', 'icon' => 'gamepad'],
            ['title' => 'Rental Armada', 'description' => 'Penyewaan bus pariwisata, hiace, dan minibus nyaman bersama pengemudi profesional untuk perjalanan kelompok.', 'slug' => 'rental-armada', 'icon' => 'bus'],
            ['title' => 'Team Building', 'description' => 'Modul penguatan kolaborasi, komunikasi tim, dan sesi refleksi terarah yang selaras dengan target organisasi.', 'slug' => 'team-building', 'icon' => 'users'],
            ['title' => 'Kunjungan Industri & Edukasi', 'description' => 'Program kunjungan perusahaan, pabrik, dan institusi pendidikan dengan koordinasi audiensi yang tertata rapi.', 'slug' => 'kunjungan-industri-edukasi', 'icon' => 'building'],
        ];

        $allowedSlugs = [
            'tour-wisata',
            'event-gathering',
            'outbound',
            'rental-armada',
            'team-building',
            'kunjungan-industri-edukasi',
            'pelatihan-pengembangan-sdm',
            'hiburan-awarding',
        ];

        if (in_array('layanan', $managedContentTypes, true)) {
            $services = $managedContent->get('layanan', collect())
                ->take(6)
                ->map(fn ($content): array => [
                    'title' => $content->judul,
                    'description' => $content->deskripsi ?? '',
                    'slug' => $content->slug ?? '',
                    'icon' => $content->metadata['icon'] ?? 'map',
                ])->all();
        }
    @endphp

    <div class="public-page services-page">
        <!-- 1. Full-Width Hero Banner -->
        <section class="services-hero-banner">
            <img
                class="services-hero-photo"
                src="{{ asset('images/portfolios/korporat-team-building-1.webp') }}"
                alt="Tim peserta kegiatan Empirise Jalan-Jalan"
                loading="eager"
            >
            <div class="services-hero-overlay" aria-hidden="true"></div>
            <div class="about-shell services-hero-inner">
                <div class="services-hero-copy">
                    <h1>Solusi Perjalanan &amp; Kebersamaan Tim dalam Satu Atap.</h1>
                    <p class="services-hero-lead">
                        Dari wisata korporat hingga gathering berskala besar, setiap agenda kami rancang terukur agar tim Anda fokus menikmati momen&nbsp;bersama.
                    </p>
                </div>
            </div>
        </section>

        <!-- 2. Two-Column Editorial Intro -->
        <section class="services-intro-section">
            <div class="about-shell services-intro-grid">
                <div class="services-intro-heading">
                    <h2>
                        Satu mitra untuk seluruh
                        <span class="services-intro-accent">kebutuhan kegiatan Anda.</span>
                    </h2>
                </div>
                <div class="services-intro-copy">
                    <p>
                        Dari memilih destinasi, menyusun susunan acara, menyiapkan armada berlisensi, hingga pendampingan fasilitator di lokasi, kami membantu setiap tahap berjalan lebih mudah, aman, dan tepat waktu.
                    </p>
                    <ul class="services-intro-highlights" aria-label="Standar layanan Empirise">
                        <li>Itinerary &amp; konsep fleksibel</li>
                        <li>Koordinator lapangan berpengalaman</li>
                        <li>Penawaran transparan &amp; terstruktur</li>
                    </ul>
                </div>
            </div>
        </section>

        <!-- 3. 6-Card Service Grid -->
        <section class="services-grid-section" aria-labelledby="services-catalog-title">
            <div class="about-shell">
                <h2 id="services-catalog-title" class="sr-only">Daftar layanan Empirise</h2>
                <div class="services-catalog-grid">
                    @foreach ($services as $service)
                        @php
                            $consultUrl = route('consultation.create', ['layanan' => $service['title']]);
                            $detailUrl = in_array($service['slug'], $allowedSlugs, true)
                                ? route('services.show', $service['slug'])
                                : null;
                        @endphp
                        <article class="services-catalog-card group">
                            <div class="services-catalog-card-top">
                                <div class="services-catalog-card-head">
                                    <div class="services-catalog-title-row">
                                        <span class="services-catalog-icon" aria-hidden="true">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round">
                                                @switch($service['icon'])
                                                    @case('calendar')
                                                        <rect x="3" y="4" width="18" height="17" rx="2"/>
                                                        <path d="M8 2v4M16 2v4M3 10h18"/>
                                                        @break
                                                    @case('gamepad')
                                                        <path d="M7 16H5.5A3.5 3.5 0 0 1 2 12.5v-1A3.5 3.5 0 0 1 5.5 8h13A3.5 3.5 0 0 1 22 11.5v1a3.5 3.5 0 0 1-3.5 3.5H17l-2 3h-6l-2-3ZM7 11v4M5 13h4M16.5 12h.01M18.5 14h.01"/>
                                                        @break
                                                    @case('bus')
                                                        <path d="M5 16V6a3 3 0 0 1 3-3h8a3 3 0 0 1 3 3v10M3 16h18M5 16v3M19 16v3M7 19h10M7 7h10v5H7z"/>
                                                        @break
                                                    @case('users')
                                                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                                                        <circle cx="9" cy="7" r="4"/>
                                                        <path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
                                                        @break
                                                    @case('building')
                                                        <path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/>
                                                        <path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2M10 6h4M10 10h4M10 14h4M10 18h4"/>
                                                        @break
                                                    @case('award')
                                                        <circle cx="12" cy="8" r="6"/>
                                                        <path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/>
                                                        @break
                                                    @case('sparkles')
                                                        <path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/>
                                                        @break
                                                    @default
                                                        <path d="M3 6l6-3 6 3 6-3v15l-6 3-6-3-6 3V6Z"/>
                                                        <path d="M9 3v15"/>
                                                        <path d="M15 6v15"/>
                                                @endswitch
                                            </svg>
                                        </span>
                                        <h3>{{ $service['title'] }}</h3>
                                    </div>
                                    <span class="services-catalog-index" aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                </div>
                                <p>{{ preg_replace('/\s+(\S+)$/u', "\u{00A0}$1", trim($service['description'])) }}</p>
                            </div>
                            <div class="services-catalog-card-actions">
                                <a class="services-consult-link" href="{{ $consultUrl }}">
                                    <span>Konsultasikan layanan</span>
                                    <span class="services-link-arrow" aria-hidden="true">→</span>
                                </a>
                                @if ($detailUrl)
                                    <a class="services-detail-link" href="{{ $detailUrl }}">Detail</a>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <!-- 4. Compact Red/Rose Consultation CTA Strip -->
        <section class="services-cta-section" aria-label="Konsultasi layanan Empirise">
            <div class="about-shell">
                <div class="services-cta-strip">
                    <div class="services-cta-copy">
                        <h2>Ceritakan rencana kegiatan Anda kepada tim kami.</h2>
                        <p>Dapatkan saran rute, rundown awal, dan estimasi anggaran yang disesuaikan dengan rombongan Anda.</p>
                    </div>
                    <a class="services-cta-button" href="{{ route('consultation.create') }}">
                        <span>Mulai Konsultasi</span>
                        <span aria-hidden="true">→</span>
                    </a>
                </div>
            </div>
        </section>
    </div>
@endsection
