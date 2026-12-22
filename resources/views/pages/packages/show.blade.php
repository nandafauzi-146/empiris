@extends('layouts.public')

@php
    $packageName = $package['title'];
    $packageDuration = $package['duration'];
    $packageSummary = $package['summary'];
    $packageImage = $package['image'] ?? null;
    $citySlug = $package['city_slug'] ?? null;
    $cityName = $package['city_name'] ?? null;
@endphp

@section('title', $packageName.' — Paket Empirise')
@section('meta_description', $packageSummary)

@section('content')
    <div class="public-page">
        <section class="page-shell package-cover-shell" aria-label="Detail paket {{ $packageName }}">
            <div class="package-topbar">
                <a
                    class="package-back-link"
                    href="{{ $citySlug ? route('destinations.show', $citySlug) : route('destinations.index') }}"
                >
                    <svg viewBox="0 0 16 16" aria-hidden="true">
                        <path d="M10.5 3.5 6 8l4.5 4.5" />
                    </svg>
                    <span>{{ $cityName ? 'Kembali ke '.$cityName : 'Semua destinasi' }}</span>
                </a>
            </div>

            @if ($packageImage)
                <div class="package-cover-frame">
                    <img src="{{ asset($packageImage) }}" alt="{{ $packageName }}" loading="eager">
                    <span class="package-cover-scrim" aria-hidden="true"></span>
                    <div class="package-cover-copy">
                        <p class="package-cover-meta">{{ $packageDuration }} <span aria-hidden="true">·</span> Rencana dapat disesuaikan</p>
                        <h1>{{ $packageName }}</h1>
                        <p class="package-cover-summary">{{ $packageSummary }}</p>
                    </div>
                </div>
            @else
                <h1 class="sr-only">{{ $packageName }}</h1>
            @endif
        </section>

        <section class="content-section content-section-tint">
            <div class="page-shell package-detail-grid">
                <div>
                    <x-section-heading eyebrow="RENCANA PERJALANAN" title="Gambaran kegiatan" align="left" />
                    <ol class="itinerary-list">
                        <li><span>Hari 1</span><p>Kedatangan, orientasi, dan waktu untuk memulai perjalanan.</p></li>
                        <li><span>Hari 2</span><p>Jelajahi destinasi utama bersama rombongan.</p></li>
                        <li><span>Hari 3</span><p>Waktu bebas, perjalanan pulang, dan penutupan kegiatan.</p></li>
                    </ol>
                </div>
                <aside class="package-note">
                    <h2>Rincian paket</h2>
                    <p>Harga dan fasilitas bergantung pada tanggal, jumlah peserta, dan kebutuhan perjalanan.</p>
                    <x-consultation-button :href="route('consultation.create')" label="Tanyakan paket ini" :show-arrow="false" />
                </aside>
            </div>
        </section>
    </div>
@endsection
