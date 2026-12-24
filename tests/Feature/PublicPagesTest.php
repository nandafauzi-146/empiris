<?php

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('renders each public page', function (string $url, string $heading) {
    $this->get($url)
        ->assertOk()
        ->assertSeeText($heading);
})->with([
    'home' => ['/', 'Malang'],
    'about' => ['/tentang', 'PT Empirise Karya Hutama'],
    'services' => ['/layanan', 'Satu mitra untuk seluruh kebutuhan kegiatan Anda.'],
    'service details' => ['/layanan/tour-wisata', 'Tour & Wisata'],
    'destinations' => ['/destinasi', 'Temukan tempat untuk cerita perjalanan berikutnya.'],
    'destination details' => ['/destinasi/solo', 'Solo'],
    'package details' => ['/paket/jelajah-solo', 'Jelajah Solo'],
    'vehicles' => ['/armada', 'Perjalanan kelompok, lebih nyaman bersama.'],
    'portfolios' => ['/portofolio', 'Kegiatan yang telah kami wujudkan.'],
    'portfolio details' => ['/portofolio/rapat-kerja-nasional-instansi', 'Rapat Kerja Nasional Instansi'],
    'clients' => ['/klien', 'Dipercaya berbagai instansi dan perusahaan.'],
    'consultation' => ['/konsultasi', 'AI Kami Memahami Dulu Kebutuhannya'],
    'contact' => ['/faq-kontak', 'Ada yang ingin Anda tanyakan?'],
]);

it('renders an auto-rotating destination hero with synchronized background images', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('data-hero-image', false)
        ->assertSee('data-hero-image-next', false)
        ->assertSee('data-destination-autoplay', false)
        ->assertSee('aria-label="Jeda slide otomatis"', false)
        ->assertSee('data-featured', false)
        ->assertSeeText('Jawa Timur')
        ->assertSeeText('Malang')
        ->assertSeeText('05 / 12');
});

it('renders the animated navigation header on public content pages', function (string $url) {
    $this->get($url)
        ->assertOk()
        ->assertSee('data-scroll-header', false)
        ->assertSee('class="nav-link', false);
})->with([
    'services' => '/layanan',
    'destinations' => '/destinasi',
    'consultation' => '/konsultasi',
    'contact' => '/faq-kontak',
]);

it('renders the home portfolio as a featured carousel', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('data-portfolio-carousel', false)
        ->assertSee('data-portfolio-slide', false)
        ->assertSee('data-portfolio-prev', false)
        ->assertSee('data-portfolio-next', false)
        ->assertSee('data-portfolio-dot', false)
        ->assertSeeText('Klik kegiatan untuk melihat dokumentasi lengkapnya.');
});

it('keeps the assistant conversation closed until the visitor opens it', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('class="assistant-panel hidden"', false)
        ->assertSee('aria-label="Buka asisten"', false)
        ->assertSee('aria-expanded="false"', false);
});

it('returns not found for a destination outside the published list', function () {
    $this->get('/destinasi/not-a-destination')
        ->assertNotFound();
});

it('links the home consultation call to the consultation page', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('href="'.route('consultation.create').'"', false);
});

it('renders the AI story planner on the consultation page', function () {
    $this->get('/konsultasi')
        ->assertOk()
        ->assertSeeText('Ceritakan Rencana Anda')
        ->assertSeeText('AI Kami Memahami Dulu Kebutuhannya')
        ->assertSee('id="rencana-ai"', false)
        ->assertSee('id="textarea-cerita"', false);
});

it('uses the PRD consultation URL and keeps the existing URL available', function () {
    expect(route('consultation.create'))->toEndWith('/konsultasi/baru');

    $this->get('/konsultasi/baru')
        ->assertOk()
        ->assertSeeText('AI Kami Memahami Dulu Kebutuhannya');

    $this->get('/konsultasi')
        ->assertOk()
        ->assertSeeText('AI Kami Memahami Dulu Kebutuhannya');
});

it('provides local filters for destination and portfolio listings', function () {
    $this->get('/destinasi')
        ->assertOk()
        ->assertSee('data-destination-search', false)
        ->assertSee('data-destination-region', false)
        ->assertSee('data-destination-category', false);

    $this->get('/portofolio')
        ->assertOk()
        ->assertSee('data-portfolio-category', false)
        ->assertSee('data-portfolio-year', false)
        ->assertSeeText('Bandung · 2025');
});

it('renders the services page hero banner, 6-card catalog grid, and consultation CTA strip', function () {
    $this->get('/layanan')
        ->assertOk()
        ->assertSeeText('Solusi Perjalanan & Kebersamaan Tim dalam Satu Atap.')
        ->assertSeeText('Satu mitra untuk seluruh kebutuhan kegiatan Anda.')
        ->assertSeeText('Tour & Wisata')
        ->assertSeeText('Kunjungan Industri & Edukasi')
        ->assertSeeText('Konsultasikan layanan')
        ->assertSeeText('Mulai Konsultasi');
});
