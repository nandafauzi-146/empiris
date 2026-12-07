<?php

use App\Enums\PenawaranStatus;
use App\Enums\UserRole;
use App\Models\Consultation;
use App\Models\User;
use App\Services\PenawaranService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(LazilyRefreshDatabase::class);

it('allows admin to download proposal pdf and view preview', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $client = User::factory()->create(['role' => UserRole::Klien]);
    $consultation = Consultation::factory()->create([
        'id_klien' => $client->id,
        'layanan' => 'Tour & Wisata',
    ]);

    $service = app(PenawaranService::class);
    $offer = $service->buat(
        $consultation,
        [
            ['nama_item' => 'Paket Wisata Solo 2 Hari', 'jumlah' => 20, 'satuan' => 'orang', 'harga_satuan' => 400000],
        ],
        'Catatan admin',
        [
            'judul' => 'Proposal Solo Wisata Budaya',
            'pemahaman' => "Klien merencanakan wisata budaya Solo untuk 20 orang.\nFokus pada kenyamanan dan keselamatan rombongan.",
            'cakupan_termasuk' => 'Transportasi, makan, tiket.',
            'cakupan_tidak' => 'Belanja pribadi.',
            'keselamatan' => 'SOP P3K dan asuransi aktif.',
            'syarat' => 'Berlaku 14 hari.',
            'berlaku_hari' => 14,
            'days' => [
                ['judul' => 'Hari 1', 'isi' => 'Kraton Solo dan Pasar Klewer'],
                ['judul' => 'Hari 2', 'isi' => 'Museum Radya Pustaka'],
            ],
        ]
    );

    // Pratinjau Proposal oleh Admin
    $previewResponse = $this->actingAs($admin)
        ->get(route('admin.consultations.offers.preview', [$consultation, $offer]));
    $previewResponse->assertOk()
        ->assertSeeText('Empirise Jalan-Jalan')
        ->assertSeeText('Proposal Solo Wisata Budaya')
        ->assertSeeText('Paket Wisata Solo 2 Hari')
        ->assertSee(asset('images/destinasi/hero-solo.png'), false)
        ->assertSeeText('Sampul ilustrasi')
        ->assertSeeText('Pemahaman Kebutuhan')
        ->assertSeeText('Rencana Kegiatan')
        ->assertSeeText('Jadwal Pembayaran');

    // Unduh PDF Proposal oleh Admin
    $pdfResponse = $this->actingAs($admin)
        ->get(route('admin.consultations.offers.pdf', [$consultation, $offer]));
    $pdfResponse->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    $inlinePdfResponse = $this->get(route('admin.offers.pdf', [$offer, 'inline' => 1]));
    $inlinePdfResponse->assertOk()
        ->assertHeader('content-type', 'application/pdf');
    expect($inlinePdfResponse->headers->get('content-disposition'))->toStartWith('inline;');
});

it('renders the live preview with prototype sections and current editor values without saving them', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $client = User::factory()->create(['role' => UserRole::Klien]);
    $consultation = Consultation::factory()->create([
        'id_klien' => $client->id,
        'tujuan' => 'Yogyakarta',
    ]);
    $offer = app(PenawaranService::class)->buat(
        $consultation,
        [['nama_item' => 'Biaya awal', 'jumlah' => 1, 'satuan' => 'paket', 'harga_satuan' => null]],
        null,
        [
            'judul' => 'Judul tersimpan',
            'pemahaman' => 'Ringkasan tersimpan',
            'berlaku_hari' => 14,
            'days' => [['judul' => 'Hari tersimpan', 'isi' => 'Kegiatan tersimpan']],
        ],
    );

    $response = $this->actingAs($admin)->post(route('admin.offers.preview', $offer), [
        'judul' => 'Proposal versi pratinjau',
        'pemahaman' => 'Pemahaman terbaru untuk acara kantor.',
        'cakupan_termasuk' => "Transportasi\nKonsumsi",
        'cakupan_tidak' => 'Belanja pribadi',
        'keselamatan' => 'Pendamping kegiatan tersedia',
        'syarat' => 'Berlaku 14 hari',
        'berlaku_hari' => 14,
        'days' => [['judul' => 'Hari pertama terbaru', 'isi' => "Kunjungan destinasi\nSesi team building"]],
        'items' => [[
            'nama_item' => 'Transportasi terbaru',
            'jumlah' => 2,
            'satuan' => 'bus',
            'harga_satuan' => 1000000,
        ]],
    ]);

    $response->assertOk()
        ->assertSeeText('Proposal versi pratinjau')
        ->assertSeeText('Pemahaman terbaru untuk acara kantor.')
        ->assertSeeText('Hari pertama terbaru')
        ->assertSeeText('Kunjungan destinasi')
        ->assertSeeText('Transportasi terbaru')
        ->assertSeeText('Rp 2.000.000')
        ->assertSeeText('Yogyakarta');

    $content = $response->getContent();
    expect(strpos($content, 'Pemahaman Kebutuhan'))
        ->toBeLessThan(strpos($content, 'Destinasi dan Dokumentasi'))
        ->and(strpos($content, 'Destinasi dan Dokumentasi'))
        ->toBeLessThan(strpos($content, 'Rencana Kegiatan'))
        ->and(strpos($content, 'Rencana Kegiatan'))
        ->toBeLessThan(strpos($content, 'Rincian Biaya'))
        ->and(strpos($content, 'Rincian Biaya'))
        ->toBeLessThan(strpos($content, 'Jadwal Pembayaran'));

    $offer->refresh();
    expect($offer->judul)->toBe('Judul tersimpan')
        ->and($offer->details()->firstOrFail()->nama_item)->toBe('Biaya awal');
});

it('allows client to download own proposal pdf and forbids accessing other client proposal (R1)', function () {
    $clientA = User::factory()->create(['role' => UserRole::Klien, 'email_verified_at' => now()]);
    $clientB = User::factory()->create(['role' => UserRole::Klien, 'email_verified_at' => now()]);

    $consultationA = Consultation::factory()->create(['id_klien' => $clientA->id]);
    $service = app(PenawaranService::class);
    $offerA = $service->buat(
        $consultationA,
        [['nama_item' => 'Paket Outbound', 'jumlah' => 15, 'satuan' => 'orang', 'harga_satuan' => 350000]],
        null,
        [
            'judul' => 'Proposal Outbound Klien A',
            'pemahaman' => 'Kegiatan outbound untuk klien.',
            'days' => [['judul' => 'Hari 1', 'isi' => 'Kegiatan outbound dan team building.']],
        ],
    );
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $service->kirim($offerA, $admin);

    // Klien A bisa mengunduh PDF proposal miliknya
    $responseA = $this->actingAs($clientA)
        ->get(route('account.offers.pdf', $offerA));
    $responseA->assertOk()
        ->assertHeader('content-type', 'application/pdf');

    // Klien B tidak bisa mengakses proposal milik Klien A (R1 Isolasi Data -> 404)
    $responseB = $this->actingAs($clientB)
        ->get(route('account.offers.pdf', $offerA));
    $responseB->assertNotFound();
});

it('allows admin to upload client logo and photos to proposal', function () {
    Storage::fake('public');

    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $client = User::factory()->create(['role' => UserRole::Klien]);
    $consultation = Consultation::factory()->create(['id_klien' => $client->id]);

    $service = app(PenawaranService::class);
    $offer = $service->buat(
        $consultation,
        [['nama_item' => 'Paket Family Gathering', 'jumlah' => 10, 'satuan' => 'orang', 'harga_satuan' => 300000]]
    );

    // Upload logo
    $logoFile = UploadedFile::fake()->image('client-logo.png');
    $this->actingAs($admin)
        ->post(route('admin.consultations.offers.logo', [$consultation, $offer]), [
            'logo' => $logoFile,
        ])
        ->assertRedirect(route('admin.consultations.show', $consultation));

    $offer->refresh();
    expect($offer->logo_path)->not->toBeNull();
    Storage::disk('public')->assertExists($offer->logo_path);

    $logoPath = $offer->logo_path;
    $this->get(route('admin.offers.show', $offer))
        ->assertOk()
        ->assertSeeText('Hapus logo');

    $this->withHeader('Accept', 'application/json')
        ->delete(route('admin.offers.logo.destroy', $offer))
        ->assertOk()
        ->assertJsonPath('status', 'Logo berhasil dihapus dari proposal.');

    $offer->refresh();
    expect($offer->logo_path)->toBeNull();
    Storage::disk('public')->assertMissing($logoPath);
    $this->get(route('admin.consultations.offers.preview', [$consultation, $offer]))
        ->assertOk()
        ->assertDontSee(asset('storage/'.$logoPath), false);

    // Upload foto destinasi
    $photoFile = UploadedFile::fake()->image('destination.jpg');
    $this->actingAs($admin)
        ->post(route('admin.consultations.offers.photos.store', [$consultation, $offer]), [
            'foto' => $photoFile,
            'jenis' => 'destinasi',
            'nama_destinasi' => 'Prambanan',
            'keterangan' => 'Foto candi utama',
        ])
        ->assertRedirect(route('admin.consultations.show', $consultation));

    $offer->refresh();
    expect($offer->photos)->toHaveCount(1)
        ->and($offer->photos->first()->jenis)->toBe('destinasi')
        ->and($offer->photos->first()->nama_destinasi)->toBe('Prambanan');

    $this->get(route('admin.consultations.offers.preview', [$consultation, $offer]))
        ->assertOk()
        ->assertSee(asset('storage/'.$offer->photos->first()->path), false)
        ->assertSeeText('Prambanan');
});

it('keeps multiple gallery images when admin uploads another gallery image', function () {
    Storage::fake('public');

    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $client = User::factory()->create(['role' => UserRole::Klien]);
    $consultation = Consultation::factory()->create(['id_klien' => $client->id]);
    $offer = app(PenawaranService::class)->buat(
        $consultation,
        [['nama_item' => 'Paket Wisata', 'jumlah' => 1, 'satuan' => 'paket', 'harga_satuan' => 250000]]
    );

    foreach (['gallery-one.jpg', 'gallery-two.jpg'] as $filename) {
        $this->actingAs($admin)
            ->post(route('admin.offers.photos.store', $offer), [
                'foto' => UploadedFile::fake()->image($filename),
                'jenis' => 'galeri',
                'keterangan' => $filename,
            ])
            ->assertRedirect(route('admin.offers.show', $offer));
    }

    expect($offer->photos()->where('jenis', 'galeri')->count())->toBe(2);
    Storage::disk('public')->assertExists($offer->photos()->firstOrFail()->path);
});

it('replaces an existing cover when admin uploads another cover photo', function () {
    Storage::fake('public');

    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $client = User::factory()->create(['role' => UserRole::Klien]);
    $consultation = Consultation::factory()->create(['id_klien' => $client->id]);
    $offer = app(PenawaranService::class)->buat(
        $consultation,
        [['nama_item' => 'Paket Wisata', 'jumlah' => 10, 'satuan' => 'orang', 'harga_satuan' => 250000]]
    );
    $oldPath = UploadedFile::fake()->image('cover-lama.jpg')->store('proposals/photos', 'public');
    $photo = $offer->photos()->create([
        'jenis' => 'sampul',
        'path' => $oldPath,
        'keterangan' => 'Sampul lama',
        'urutan' => 1,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.offers.photos.store', $offer), [
            'foto' => UploadedFile::fake()->image('cover-baru.jpg'),
            'jenis' => 'sampul',
            'keterangan' => 'Sampul baru',
        ])
        ->assertRedirect(route('admin.offers.show', $offer));

    $photo->refresh();
    expect($offer->photos()->count())->toBe(1)
        ->and($photo->keterangan)->toBe('Sampul baru')
        ->and($photo->path)->not->toBe($oldPath);
    Storage::disk('public')->assertMissing($oldPath);
    Storage::disk('public')->assertExists($photo->path);
});

it('returns JSON for image changes and renders the changed cover in the proposal preview', function () {
    Storage::fake('public');

    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $client = User::factory()->create(['role' => UserRole::Klien]);
    $consultation = Consultation::factory()->create(['id_klien' => $client->id]);
    $offer = app(PenawaranService::class)->buat(
        $consultation,
        [['nama_item' => 'Paket Wisata', 'jumlah' => 1, 'satuan' => 'paket', 'harga_satuan' => 250000]]
    );

    $this->actingAs($admin)
        ->withHeader('Accept', 'application/json')
        ->post(route('admin.offers.photos.store', $offer), [
            'foto' => UploadedFile::fake()->image('cover-preview.jpg'),
            'jenis' => 'sampul',
        ])
        ->assertOk()
        ->assertJsonPath('status', 'Gambar proposal berhasil diperbarui.');

    $photo = $offer->photos()->firstOrFail();
    $this->get(route('admin.consultations.offers.preview', [$consultation, $offer]))
        ->assertOk()
        ->assertSee(asset('storage/'.$photo->path), false);

    $this->withHeader('Accept', 'application/json')
        ->delete(route('admin.offers.photos.destroy', [$offer, $photo]))
        ->assertOk()
        ->assertJsonPath('status', 'Gambar proposal berhasil dihapus.');

    $this->get(route('admin.consultations.offers.preview', [$consultation, $offer]))
        ->assertOk()
        ->assertSee(asset('images/destinasi/hero-solo.png'), false);
    Storage::disk('public')->assertMissing($photo->path);
});

it('renders image editing controls and saves photo updates on the admin consultation page', function () {
    Storage::fake('public');

    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $client = User::factory()->create(['role' => UserRole::Klien]);
    $consultation = Consultation::factory()->create(['id_klien' => $client->id]);
    $offer = app(PenawaranService::class)->buat(
        $consultation,
        [['nama_item' => 'Paket Wisata', 'jumlah' => 10, 'satuan' => 'orang', 'harga_satuan' => 250000]]
    );
    $oldPath = UploadedFile::fake()->image('destination-old.jpg')->store('proposals/photos', 'public');
    $photo = $offer->photos()->create([
        'jenis' => 'destinasi',
        'nama_destinasi' => 'Solo',
        'path' => $oldPath,
        'keterangan' => 'Foto lama',
        'urutan' => 1,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.consultations.show', $consultation))
        ->assertOk()
        ->assertSeeText('Edit foto destinasi')
        ->assertSeeText('Simpan perubahan')
        ->assertSeeText('Logo biro atau klien')
        ->assertSeeText('Foto sampul')
        ->assertSeeText('Foto destinasi')
        ->assertSeeText('Galeri kegiatan')
        ->assertSeeText('Tambah foto destinasi')
        ->assertSeeText('Tambah ke galeri')
        ->assertSee('name="jenis" value="logo"', false)
        ->assertSee('name="jenis" value="sampul"', false)
        ->assertSee('name="jenis" value="destinasi"', false)
        ->assertSee('name="jenis" value="galeri"', false)
        ->assertDontSee('<select id="proposal-photo-type"', false)
        ->assertDontSee('<select id="offer-photo-kind-', false)
        ->assertSee('data-proposal-photo-mutation', false)
        ->assertSee(route('admin.consultations.offers.photos.update', [$consultation, $offer, $photo]), false);

    $this->put(route('admin.consultations.offers.photos.update', [$consultation, $offer, $photo]), [
        'nama_destinasi' => 'Solo',
        'keterangan' => 'Keterangan diperbarui',
    ])->assertRedirect(route('admin.consultations.show', $consultation));

    $photo->refresh();
    expect($photo->keterangan)->toBe('Keterangan diperbarui')
        ->and($photo->path)->toBe($oldPath);

    $this->withHeader('Accept', 'application/json')
        ->put(route('admin.consultations.offers.photos.update', [$consultation, $offer, $photo]), [
            'foto' => UploadedFile::fake()->image('destination-new.jpg'),
            'nama_destinasi' => 'Keraton Solo',
            'keterangan' => 'Foto terbaru',
        ])
        ->assertOk()
        ->assertJsonPath('status', 'Gambar proposal berhasil diperbarui.');

    $photo->refresh();
    expect($photo->nama_destinasi)->toBe('Keraton Solo')
        ->and($photo->keterangan)->toBe('Foto terbaru')
        ->and($photo->path)->not->toBe($oldPath);
    Storage::disk('public')->assertMissing($oldPath);
    Storage::disk('public')->assertExists($photo->path);
    $this->get(route('admin.consultations.offers.preview', [$consultation, $offer]))
        ->assertOk()
        ->assertSee(asset('storage/'.$photo->path), false)
        ->assertSeeText('Keraton Solo')
        ->assertSeeText('Foto terbaru');
});

it('returns 404 when an admin tries to edit a photo from another proposal', function () {
    Storage::fake('public');

    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $client = User::factory()->create(['role' => UserRole::Klien]);
    $consultation = Consultation::factory()->create(['id_klien' => $client->id]);
    $service = app(PenawaranService::class);
    $offer = $service->buat(
        $consultation,
        [['nama_item' => 'Paket Pertama', 'jumlah' => 1, 'satuan' => 'paket', 'harga_satuan' => 100000]]
    );
    $otherConsultation = Consultation::factory()->create(['id_klien' => $client->id]);
    $otherOffer = $service->buat(
        $otherConsultation,
        [['nama_item' => 'Paket Kedua', 'jumlah' => 1, 'satuan' => 'paket', 'harga_satuan' => 100000]]
    );
    $photoPath = UploadedFile::fake()->image('private-photo.jpg')->store('proposals/photos', 'public');
    $photo = $otherOffer->photos()->create([
        'jenis' => 'galeri',
        'path' => $photoPath,
        'urutan' => 1,
    ]);

    $this->actingAs($admin)
        ->put(route('admin.consultations.offers.photos.update', [$consultation, $offer, $photo]), [
            'keterangan' => 'Tidak boleh berpindah proposal',
        ])
        ->assertNotFound();

    expect($photo->fresh()->keterangan)->toBeNull();
    Storage::disk('public')->assertExists($photoPath);
});

it('keeps draft content and images isolated between consultation proposals', function () {
    Storage::fake('public');

    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $client = User::factory()->create(['role' => UserRole::Klien]);
    $firstConsultation = Consultation::factory()->create(['id_klien' => $client->id]);
    $secondConsultation = Consultation::factory()->create(['id_klien' => $client->id]);
    $service = app(PenawaranService::class);
    $firstOffer = $service->buat(
        $firstConsultation,
        [['nama_item' => 'Paket konsultasi satu', 'jumlah' => 1, 'satuan' => 'paket', 'harga_satuan' => 100000]],
        null,
        [
            'judul' => 'Proposal konsultasi satu',
            'pemahaman' => 'Isi konsultasi satu.',
            'days' => [['judul' => 'Hari satu', 'isi' => 'Kegiatan satu.']],
        ],
    );
    $secondOffer = $service->buat(
        $secondConsultation,
        [['nama_item' => 'Paket konsultasi dua', 'jumlah' => 1, 'satuan' => 'paket', 'harga_satuan' => 200000]],
        null,
        [
            'judul' => 'Proposal konsultasi dua',
            'pemahaman' => 'Isi konsultasi dua.',
            'days' => [['judul' => 'Hari dua', 'isi' => 'Kegiatan dua.']],
        ],
    );
    $secondCoverPath = UploadedFile::fake()->image('consultation-two-cover.jpg')
        ->store('proposals/photos', 'public');
    $secondCover = $secondOffer->photos()->create([
        'jenis' => 'sampul',
        'path' => $secondCoverPath,
        'keterangan' => 'Sampul konsultasi dua',
        'urutan' => 1,
    ]);

    $this->actingAs($admin)
        ->withHeader('Accept', 'application/json')
        ->put(route('admin.offers.update', $firstOffer), [
            'judul' => 'Proposal konsultasi satu diperbarui',
            'pemahaman' => 'Isi konsultasi satu diperbarui.',
            'berlaku_hari' => 14,
            'days' => [['judul' => 'Hari satu baru', 'isi' => 'Kegiatan konsultasi satu baru.']],
            'items' => [[
                'nama_item' => 'Paket konsultasi satu baru',
                'jumlah' => 1,
                'satuan' => 'paket',
                'harga_satuan' => 150000,
            ]],
        ])
        ->assertOk();

    $this->post(route('admin.offers.photos.store', $firstOffer), [
        'foto' => UploadedFile::fake()->image('consultation-one-cover.jpg'),
        'jenis' => 'sampul',
        'keterangan' => 'Sampul konsultasi satu',
    ])->assertOk()
        ->assertJsonPath('status', 'Gambar proposal berhasil diperbarui.');

    $firstOffer->refresh();
    $secondOffer->refresh();
    $secondCover->refresh();
    expect($firstOffer->judul)->toBe('Proposal konsultasi satu diperbarui')
        ->and($firstOffer->photos()->where('jenis', 'sampul')->count())->toBe(1)
        ->and($secondOffer->judul)->toBe('Proposal konsultasi dua')
        ->and($secondOffer->pemahaman)->toBe('Isi konsultasi dua.')
        ->and($secondOffer->details()->firstOrFail()->nama_item)->toBe('Paket konsultasi dua')
        ->and($secondOffer->days()->firstOrFail()->judul)->toBe('Hari dua')
        ->and($secondCover->path)->toBe($secondCoverPath)
        ->and($secondCover->keterangan)->toBe('Sampul konsultasi dua');

    Storage::disk('public')->assertExists($secondCoverPath);
    $this->get(route('admin.consultations.offers.preview', [$secondConsultation, $secondOffer]))
        ->assertOk()
        ->assertSee(asset('storage/'.$secondCoverPath), false)
        ->assertSeeText('Proposal konsultasi dua')
        ->assertDontSeeText('Proposal konsultasi satu diperbarui');
});

it('prevents changing photos on a sent proposal version', function () {
    Storage::fake('public');

    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $client = User::factory()->create(['role' => UserRole::Klien]);
    $consultation = Consultation::factory()->create(['id_klien' => $client->id]);
    $offer = app(PenawaranService::class)->buat(
        $consultation,
        [['nama_item' => 'Paket Wisata', 'jumlah' => 10, 'satuan' => 'orang', 'harga_satuan' => 250000]]
    );

    $this->actingAs($admin)
        ->post(route('admin.consultations.offers.photos.store', [$consultation, $offer]), [
            'foto' => UploadedFile::fake()->image('cover.jpg'),
            'jenis' => 'sampul',
        ])
        ->assertRedirect();

    $offer->update(['status' => PenawaranStatus::Dikirim]);
    $photo = $offer->photos()->firstOrFail();
    $photoPath = $photo->path;

    $this->post(route('admin.consultations.offers.photos.store', [$consultation, $offer]), [
        'foto' => UploadedFile::fake()->image('replacement.jpg'),
        'jenis' => 'sampul',
    ])->assertNotFound();

    $this->put(route('admin.consultations.offers.photos.update', [$consultation, $offer, $photo]), [
        'keterangan' => 'Tidak boleh diubah',
    ])->assertNotFound();

    $this->delete(route('admin.consultations.offers.photos.destroy', [$consultation, $offer, $photo]))
        ->assertNotFound();

    Storage::disk('public')->assertExists($photoPath);
    expect($offer->photos()->count())->toBe(1);
});

it('prevents changing proposal identity files after a proposal is sent', function () {
    Storage::fake('public');

    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $client = User::factory()->create(['role' => UserRole::Klien]);
    $consultation = Consultation::factory()->create(['id_klien' => $client->id]);
    $offer = app(PenawaranService::class)->buat(
        $consultation,
        [['nama_item' => 'Paket Wisata', 'jumlah' => 10, 'satuan' => 'orang', 'harga_satuan' => 250000]]
    );

    $offer->update(['status' => PenawaranStatus::Dikirim, 'logo_path' => 'proposals/logos/original.png']);

    $this->actingAs($admin)
        ->post(route('admin.consultations.offers.logo', [$consultation, $offer]), [
            'logo' => UploadedFile::fake()->image('replacement.png'),
        ])
        ->assertNotFound();

    $offer->refresh();
    expect($offer->logo_path)->toBe('proposals/logos/original.png');
});
