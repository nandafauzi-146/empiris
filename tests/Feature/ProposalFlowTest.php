<?php

use App\Enums\UserRole;
use App\Jobs\SendProposalEmail;
use App\Mail\ProposalNotification;
use App\Models\Consultation;
use App\Models\EmailLog;
use App\Models\Penawaran;
use App\Models\User;
use App\Services\PenawaranService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

uses(LazilyRefreshDatabase::class);

function buatProposalFlowTerkirim(Consultation $consultation, ?User $admin = null): Penawaran
{
    $service = app(PenawaranService::class);
    $offer = $service->buat(
        $consultation,
        [['nama_item' => 'Paket kegiatan', 'jumlah' => 1, 'satuan' => 'paket', 'harga_satuan' => 1500000]],
        null,
        [
            'judul' => 'Proposal Team Building',
            'pemahaman' => 'Kegiatan team building untuk klien.',
            'berlaku_hari' => 14,
            'days' => [['judul' => 'Hari 1', 'isi' => 'Ice breaking dan team building.']],
        ],
    );
    $service->kirim($offer, $admin ?? User::factory()->create(['role' => UserRole::Admin]));

    return $offer;
}

it('shows proposal actions and records owner access once per five minutes', function () {
    Queue::fake();
    $client = User::factory()->create(['role' => UserRole::Klien]);
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $consultation = Consultation::factory()->create([
        'id_klien' => $client->getKey(),
        'tanggal_rencana' => today()->addMonth(),
    ]);
    $offer = buatProposalFlowTerkirim($consultation, $admin);

    $this->actingAs($client)->get(route('account.consultations.show', $consultation))
        ->assertOk()
        ->assertSeeText('Subtotal')
        ->assertSeeText('Paket kegiatan')
        ->assertSeeText('Rp 1.500.000')
        ->assertSeeText('Teruskan ke email atasan')
        ->assertSeeText('Minta Revisi')
        ->assertSeeText('Setuju dan Lanjutkan');

    $url = route('account.offers.show', $offer);
    $this->actingAs($client)->get($url)
        ->assertOk()
        ->assertSeeText('Jadwal Pembayaran')
        ->assertSeeText('Unduh PDF')
        ->assertSeeText('Setuju')
        ->assertSeeText('Negosiasi / minta revisi')
        ->assertSeeText('Bagikan ke atasan');

    $this->actingAs($client)->get($url)->assertOk();

    $this->assertDatabaseCount('penawaran_akses', 1);
    $this->assertDatabaseHas('penawaran_akses', [
        'id_penawaran' => $offer->getKey(),
        'jenis' => 'buka',
        'id_user' => $client->getKey(),
        'ip_hash' => hash('sha256', '127.0.0.1'),
    ]);
    Queue::assertPushed(SendProposalEmail::class);
});

it('sends the proposal email with a PDF attachment instead of proposal links', function () {
    Queue::fake();
    Mail::fake();

    $client = User::factory()->create(['role' => UserRole::Klien]);
    $consultation = Consultation::factory()->create(['id_klien' => $client->getKey()]);
    $offer = buatProposalFlowTerkirim($consultation);
    $emailLog = EmailLog::query()
        ->where('id_penawaran', $offer->getKey())
        ->where('jenis', 'proposal_dikirim')
        ->firstOrFail();

    (new SendProposalEmail((int) $emailLog->getKey()))->handle();

    Mail::assertSent(ProposalNotification::class, function (ProposalNotification $mail) use ($offer): bool {
        $mail->assertSeeInHtml('Proposal lengkap terlampir dalam PDF')
            ->assertDontSeeInHtml(route('account.offers.show', $offer), false)
            ->assertDontSeeInHtml(route('account.offers.pdf', $offer), false)
            ->assertSeeInText('Proposal lengkap terlampir dalam PDF')
            ->assertDontSeeInText(route('account.offers.show', $offer))
            ->assertDontSeeInText(route('account.offers.pdf', $offer));

        $attachments = $mail->attachments();
        expect($attachments)->toHaveCount(1)
            ->and($attachments[0]->as)->toEndWith('.pdf')
            ->and($attachments[0]->mime)->toBe('application/pdf');

        $pdfContents = $attachments[0]->attachWith(
            fn ($path) => $path,
            fn ($data) => $data(),
        );
        expect($pdfContents)->toStartWith('%PDF-');

        return true;
    });

    $resendMail = new ProposalNotification($offer, 'proposal_kirim_ulang');
    $resendMail->assertSeeInHtml('Proposal lengkap terlampir dalam PDF')
        ->assertDontSeeInHtml(route('account.offers.show', $offer), false)
        ->assertDontSeeInHtml(route('account.offers.pdf', $offer), false);
    expect($resendMail->attachments())->toHaveCount(1);

    $this->assertDatabaseHas('email_log', [
        'id_email' => $emailLog->getKey(),
        'status' => 'terkirim',
    ]);
});

it('opens draft editor from consultation and displays pricing as a table', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $client = User::factory()->create(['role' => UserRole::Klien]);
    $consultation = Consultation::factory()->create(['id_klien' => $client->getKey()]);
    $offer = app(PenawaranService::class)->buat(
        $consultation,
        [['nama_item' => 'Paket kegiatan', 'jumlah' => 10, 'satuan' => 'orang', 'harga_satuan' => 250000]],
    );

    $this->actingAs($admin)
        ->get(route('admin.consultations.show', $consultation))
        ->assertOk()
        ->assertSeeText('Proposal lengkap (draf)')
        ->assertSeeText('Harga satuan (Rp)')
        ->assertSeeText('Kirim Proposal Lengkap ke Klien')
        ->assertSeeText('Terisi otomatis dari cerita klien')
        ->assertSee('id="proposal-editor"', false)
        ->assertSee('id="proposal-preview"', false)
        ->assertDontSeeText('Sunting draf');

    $this->get(route('admin.offers.show', $offer))
        ->assertOk()
        ->assertSeeText('Proposal lengkap (draf)')
        ->assertSeeText('Terisi otomatis dari cerita klien')
        ->assertSeeText('Gambaran kegiatan per hari')
        ->assertSeeText('Logo biro atau klien')
        ->assertSeeText('Foto sampul')
        ->assertSeeText('Foto destinasi')
        ->assertSeeText('Galeri kegiatan')
        ->assertSeeText('Rincian biaya')
        ->assertSeeText('Sampul ilustrasi bawaan')
        ->assertSeeText('Pratinjau langsung PDF')
        ->assertDontSee('id="proposal-photo-type"', false)
        ->assertSee('class="admin-proposal-cost-table"', false)
        ->assertSee('form="proposal-editor"', false)
        ->assertSeeText('Item')
        ->assertSeeText('Jumlah')
        ->assertSeeText('Harga satuan (Rp)');
});

it('embeds only the newest draft in the consultation editor', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $client = User::factory()->create(['role' => UserRole::Klien]);
    $consultation = Consultation::factory()->create(['id_klien' => $client->getKey()]);
    $service = app(PenawaranService::class);
    $olderDraft = $service->buat($consultation, [
        ['nama_item' => 'Draf lama', 'jumlah' => 1, 'satuan' => 'paket', 'harga_satuan' => null],
    ]);
    $latestDraft = $service->buat($consultation, [
        ['nama_item' => 'Draf terbaru', 'jumlah' => 1, 'satuan' => 'paket', 'harga_satuan' => null],
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.consultations.show', $consultation));

    $response->assertOk()
        ->assertSeeText('Proposal lengkap (draf) · versi '.$latestDraft->versi)
        ->assertSee(route('admin.offers.show', $olderDraft), false);
    expect(substr_count($response->getContent(), 'id="proposal-editor"'))->toBe(1);
});

it('returns 404 for another clients proposal and for a draft', function () {
    $owner = User::factory()->create(['role' => UserRole::Klien]);
    $otherClient = User::factory()->create(['role' => UserRole::Klien]);
    $consultation = Consultation::factory()->create(['id_klien' => $owner->getKey()]);
    $offer = buatProposalFlowTerkirim($consultation);
    $draft = app(PenawaranService::class)->buat($consultation, []);

    $this->actingAs($otherClient)
        ->get(route('account.offers.show', $offer))
        ->assertNotFound();

    $this->actingAs($owner)
        ->get(route('account.offers.show', $draft))
        ->assertNotFound();
});

it('renders shared proposals read-only without exposing account payment details', function () {
    Queue::fake();
    $client = User::factory()->create(['role' => UserRole::Klien]);
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $consultation = Consultation::factory()->create(['id_klien' => $client->getKey()]);
    $offer = buatProposalFlowTerkirim($consultation, $admin);
    $link = app(PenawaranService::class)->buatTautan($offer, $client, 'atasan@example.test');

    $this->get(route('proposals.shared.show', $link['token']))
        ->assertOk()
        ->assertSeeText('Persetujuan dilakukan oleh '.$client->name.' melalui akunnya.')
        ->assertDontSee(route('api.offers.respond', $offer), false)
        ->assertDontSeeText('Jadwal Pembayaran');

    $this->assertDatabaseHas('penawaran_akses', [
        'id_penawaran' => $offer->getKey(),
        'jenis' => 'buka_tautan',
        'tautan_id' => $link['link']->getKey(),
        'id_user' => null,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.offers.show', $offer))
        ->assertOk()
        ->assertSeeText('atasan@example.test')
        ->assertSeeText('Dibuka penerima');

    $this->actingAs($client)
        ->delete(route('account.offers.links.destroy', $link['link']))
        ->assertRedirect(route('account.offers.show', $offer));

    $this->get(route('proposals.shared.show', $link['token']))->assertNotFound();
});

it('returns 404 when another client attempts to create a share link', function () {
    $owner = User::factory()->create(['role' => UserRole::Klien]);
    $otherClient = User::factory()->create(['role' => UserRole::Klien]);
    $consultation = Consultation::factory()->create(['id_klien' => $owner->getKey()]);
    $offer = buatProposalFlowTerkirim($consultation);

    $this->actingAs($otherClient)
        ->post(route('account.offers.share', $offer), ['email' => 'atasan@example.test'])
        ->assertNotFound();
});

it('does not expose a newer draft or let the client respond to an older sent version', function () {
    Queue::fake();
    $client = User::factory()->create(['role' => UserRole::Klien]);
    $consultation = Consultation::factory()->create(['id_klien' => $client->getKey()]);
    $offer = buatProposalFlowTerkirim($consultation);
    $offer->refresh();
    $newerDraft = app(PenawaranService::class)->buatVersiBaru($offer);

    $this->actingAs($client)
        ->get(route('account.offers.show', $offer))
        ->assertOk()
        ->assertSeeText('Versi baru sedang disiapkan oleh Empirise.')
        ->assertDontSee(route('api.offers.respond', $offer), false)
        ->assertDontSee(route('account.offers.show', $newerDraft), false);
});

it('allows owners to upload payment proof but only admins can mark a term paid', function () {
    Queue::fake();
    Storage::fake();
    $client = User::factory()->create(['role' => UserRole::Klien]);
    $otherClient = User::factory()->create(['role' => UserRole::Klien]);
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $consultation = Consultation::factory()->create(['id_klien' => $client->getKey()]);
    $offer = buatProposalFlowTerkirim($consultation, $admin);
    $project = app(PenawaranService::class)->setujui($offer, $client);
    $term = $project->terms()->firstOrFail();
    $uploadUrl = route('api.payment-proofs.store', $term);

    $this->actingAs($client)
        ->get(route('account.offers.show', $offer))
        ->assertOk()
        ->assertSeeText('Unggah bukti');

    $this->actingAs($otherClient)
        ->post($uploadUrl, ['bukti' => UploadedFile::fake()->image('proof.png')])
        ->assertNotFound();

    $this->actingAs($client)
        ->post($uploadUrl, [
            'bukti' => UploadedFile::fake()->image('proof.png'),
            'status' => 'lunas',
        ])
        ->assertRedirect(route('account.projects.index'))
        ->assertSessionHas('status');

    $term->refresh();
    expect($term->status)->toBe('menunggu_verifikasi')
        ->and($term->tgl_bayar)->toBeNull()
        ->and($term->bukti_path)->not->toBeNull();
    Storage::assertExists($term->bukti_path);

    $this->actingAs($admin)
        ->post(route('admin.projects.payments.store', $term), ['tgl_bayar' => today()->toDateString()])
        ->assertRedirect(route('admin.projects.index'));

    expect($term->fresh()->status)->toBe('lunas')
        ->and($term->fresh()->bukti_path)->toBe($term->bukti_path);
    Storage::assertExists($term->bukti_path);

    $this->actingAs($admin)
        ->get(route('admin.projects.payments.proof', $term))
        ->assertOk();

    $this->actingAs($client)
        ->post($uploadUrl, ['bukti' => UploadedFile::fake()->image('again.png')])
        ->assertStatus(409);
});

it('queues unopened and response reminders only once per proposal reference', function () {
    Queue::fake();
    $client = User::factory()->create(['role' => UserRole::Klien]);
    $consultation = Consultation::factory()->create(['id_klien' => $client->getKey()]);
    $offer = buatProposalFlowTerkirim($consultation);
    $offer->update([
        'dikirim_at' => now()->subDays(4),
        'berlaku_sampai' => today()->addDays(10),
    ]);

    $this->artisan('app:send-proposal-reminders')->assertSuccessful();
    $this->artisan('app:send-proposal-reminders')->assertSuccessful();

    $this->assertDatabaseHas('email_log', [
        'id_penawaran' => $offer->getKey(),
        'jenis' => 'proposal_tidak_dibuka',
    ]);
    $this->assertDatabaseHas('email_log', [
        'id_penawaran' => $offer->getKey(),
        'jenis' => 'proposal_pengingat',
    ]);
    $this->assertDatabaseCount('email_log', 3);
    Queue::assertPushed(SendProposalEmail::class, 3);
});

it('cancels an unopened reminder if the client opens the proposal before delivery', function () {
    Queue::fake();
    $client = User::factory()->create(['role' => UserRole::Klien]);
    $consultation = Consultation::factory()->create(['id_klien' => $client->getKey()]);
    $offer = buatProposalFlowTerkirim($consultation);
    $offer->update(['dikirim_at' => now()->subDays(3)]);
    $this->artisan('app:send-proposal-reminders')->assertSuccessful();

    $reminder = EmailLog::query()
        ->where('id_penawaran', $offer->getKey())
        ->where('jenis', 'proposal_tidak_dibuka')
        ->firstOrFail();
    app(PenawaranService::class)->recordAccess($offer, 'buka', $client, null, '127.0.0.1');

    Mail::fake();
    (new SendProposalEmail((int) $reminder->getKey()))->handle();

    Mail::assertNothingSent();
    expect($reminder->fresh()->status)->toBe('dibatalkan');
});
