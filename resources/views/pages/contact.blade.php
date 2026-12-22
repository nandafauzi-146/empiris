@extends('layouts.public')

@section('title', 'FAQ & Kontak — Empirise Jalan-Jalan')
@section('meta_description', 'Temukan jawaban pertanyaan umum atau hubungi tim Empirise Jalan-Jalan.')

@section('content')
    @php
        $faqs = [
            ['Layanan apa saja yang tersedia?', 'Kami melayani tour & wisata, event & gathering, outbound, rental armada, dan team building.'],
            ['Bisakah itinerary disesuaikan dengan kebutuhan kami?', 'Ya. Destinasi, kegiatan, durasi, dan kebutuhan rombongan dapat dibicarakan saat konsultasi.'],
            ['Bagaimana cara mengetahui biaya kegiatan?', 'Biaya disusun berdasarkan kebutuhan dan rincian kegiatan. Hubungi tim kami untuk membahas perkiraan yang sesuai.'],
            ['Kapan sebaiknya kami mulai merencanakan?', 'Hubungi kami lebih awal agar tersedia waktu untuk membahas pilihan tanggal, perjalanan, dan persiapan kegiatan.'],
        ];

        if (in_array('faq', $managedContentTypes, true)) {
            $faqs = $managedContent->get('faq', collect())
                ->map(fn ($content): array => [$content->judul, $content->deskripsi ?? ''])
                ->all();
        }

        $partnerClients = ['UTY', 'UAD', 'UNY', 'KPU', 'Pertamina', 'KAI'];
        $whatsappNumber = preg_replace('/\D+/', '', (string) config('empirise.whatsapp_number', '6285643062158'));
        $displayPhone = '0856 4306 2158';
    @endphp

    <div class="public-page contact-page">
        <!-- 1. Contact Hero & Overlapping Partner Strip -->
        <section class="contact-hero-section">
            <div class="contact-hero-banner">
                <div class="about-shell contact-hero-inner">
                    <p class="section-eyebrow">KONTAK EMPIRISE</p>
                    <h1>Hubungi Kami</h1>
                    <svg class="contact-wave-accent" viewBox="0 0 120 14" fill="none" aria-hidden="true">
                        <path d="M2 7c9.5-7 19-7 28.5 0s19 7 28.5 0 19-7 28.5 0 19 7 30.5 0" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>
                    </svg>
                    <p class="contact-hero-copy">
                        Ada rencana perjalanan, gathering, outbound, atau sewa armada? Tim Empirise Jalan-Jalan siap membantu kebutuhan kegiatan Anda.
                    </p>
                </div>
            </div>

            <div class="about-shell contact-partner-wrap">
                <div class="contact-partner-bar" aria-label="Mitra dan klien Empirise">
                    <span class="contact-partner-label">Dipercaya oleh</span>
                    <div class="contact-partner-logos">
                        @foreach ($partnerClients as $partner)
                            <x-client-logo :name="$partner" />
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

        <!-- 2. Centered Contact Form -->
        <section class="contact-band">
            <div class="about-shell">
                <div class="contact-form-wrap">
                    <form class="contact-form-card" action="{{ route('consultation.store') }}" method="POST">
                        @csrf
                        <input type="hidden" name="layanan" value="Tour & Wisata">

                        <div class="contact-card-head">
                            <p class="section-eyebrow">KIRIM PESAN</p>
                            <h2>Ceritakan kebutuhan kegiatan Anda</h2>
                        </div>

                        <div class="contact-form-grid">
                            <div class="form-field form-field-half">
                                <label for="contact-email">Email</label>
                                <input id="contact-email" name="email" type="email" autocomplete="email" placeholder="nama@email.com" value="{{ old('email') }}" required>
                                @error('email')
                                    <p class="form-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="form-field form-field-half">
                                <label for="contact-phone">Nomor telepon / WhatsApp</label>
                                <input id="contact-phone" name="telepon" type="tel" autocomplete="tel" placeholder="08xxxxxxxxxx" value="{{ old('telepon') }}" required>
                                @error('telepon')
                                    <p class="form-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="form-field">
                                <label for="contact-name">Nama lengkap</label>
                                <input id="contact-name" name="nama" type="text" autocomplete="name" placeholder="Masukkan nama Anda" value="{{ old('nama') }}" required>
                                @error('nama')
                                    <p class="form-error">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="form-field">
                                <label for="contact-message">Pesan</label>
                                <textarea id="contact-message" name="cerita_kebutuhan" rows="4" placeholder="Tulis tujuan perjalanan, perkiraan tanggal, jumlah peserta, atau pertanyaan Anda..." required>{{ old('cerita_kebutuhan') }}</textarea>
                                @error('cerita_kebutuhan')
                                    <p class="form-error">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <button class="contact-pill-submit" type="submit">
                            <span>Kirim Pesan</span>
                            <span aria-hidden="true">→</span>
                        </button>
                    </form>
                </div>
            </div>
        </section>

        <!-- 3. 3-Column Contact Cards & Map -->
        <section class="contact-band contact-band-muted">
            <div class="about-shell contact-stack">
                <div class="contact-info-grid">
                    <a class="contact-info-tile" href="https://wa.me/{{ $whatsappNumber }}" target="_blank" rel="noopener">
                        <span class="contact-info-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 2 .7 2.8a2 2 0 0 1-.4 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7A2 2 0 0 1 22 16.9Z"/></svg>
                        </span>
                        <span class="contact-info-eyebrow">Telepon / WhatsApp</span>
                        <strong>{{ $displayPhone }}</strong>
                        <p>Respons cepat untuk konsultasi rute, acara, dan penawaran resmi.</p>
                    </a>

                    <a class="contact-info-tile" href="mailto:halo@empirise.id">
                        <span class="contact-info-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                        </span>
                        <span class="contact-info-eyebrow">Email Resmi</span>
                        <strong>halo@empirise.id</strong>
                        <p>Kirim brief kegiatan, kebutuhan instansi, atau permintaan proposal.</p>
                    </a>

                    <div class="contact-info-tile">
                        <span class="contact-info-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-6.2-7-11a7 7 0 1 1 14 0c0 4.8-7 11-7 11Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                        </span>
                        <span class="contact-info-eyebrow">Alamat Kantor</span>
                        <strong>Yogyakarta</strong>
                        <p>Jl. Kyai Ahmad Dahlan No.59, Ngupasan, Gondomanan, D.I. Yogyakarta.</p>
                    </div>
                </div>

                <div class="contact-map-card">
                    <div class="contact-map-frame">
                        <iframe
                            title="Lokasi Kantor Empirise Jalan-Jalan"
                            src="https://maps.google.com/maps?q=Jl.%20Kyai%20Ahmad%20Dahlan%20No.59,%20Ngupasan,%20Gondomanan,%20Yogyakarta&t=&z=15&ie=UTF8&iwloc=&output=embed"
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"
                        ></iframe>
                    </div>
                    <div class="contact-map-bar">
                        <span>PT Empirise Karya Hutama · Jl. Kyai Ahmad Dahlan No.59, Yogyakarta</span>
                        <a href="https://maps.google.com/?q=Jl.+Kyai+Ahmad+Dahlan+No.59,+Ngupasan,+Gondomanan,+Yogyakarta" target="_blank" rel="noopener">
                            Buka di Google Maps <span aria-hidden="true">→</span>
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <!-- 4. FAQ Band -->
        <section class="contact-band" id="faq">
            <div class="about-shell">
                <div class="faq-list contact-faq-wrap">
                    <x-section-heading eyebrow="PERTANYAAN UMUM" title="Ada yang ingin Anda tanyakan?" align="left" />
                    @foreach ($faqs as [$question, $answer])
                        <details>
                            <summary>{{ $question }}</summary>
                            <p>{{ $answer }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>
    </div>
@endsection
