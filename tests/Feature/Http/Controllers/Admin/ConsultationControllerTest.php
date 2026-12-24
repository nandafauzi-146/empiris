<?php

use App\Jobs\SendConsultationReplyNotification;
use App\Mail\ConsultationReplyReceived;
use App\Models\Consultation;
use App\Models\ConsultationReply;
use App\Models\EmailLog;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

uses(LazilyRefreshDatabase::class);

it('redirects guests from the admin consultation inbox to login', function () {
    $this->get(route('admin.consultations.index'))
        ->assertRedirect(route('login'));
});

it('forbids clients from viewing the admin consultation inbox', function () {
    $client = User::factory()->create(['role' => 'klien']);

    $this->actingAs($client)
        ->get(route('admin.consultations.index'))
        ->assertForbidden();
});

it('lists consultations for an admin with their reply counts', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $consultation = Consultation::factory()->create();
    $sender = User::factory()->create(['role' => 'klien']);
    ConsultationReply::query()->create([
        'id_konsultasi' => $consultation->id_konsultasi,
        'id_pengirim' => $sender->id,
        'pesan' => 'Apakah tersedia tanggal tersebut?',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.consultations.index'))
        ->assertOk()
        ->assertSeeText($consultation->nomor_konsultasi)
        ->assertSeeText('1')
        ->assertSee('class="admin-consultation-inbox"', false)
        ->assertSeeText('Konsultasi masuk')
        ->assertSeeText('1 konsultasi tercatat')
        ->assertSeeText('Cari dan filter');
});

it('filters the admin consultation list and retains the selected filters', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $consultation = Consultation::factory()->create([
        'nama' => 'Dina Pratama',
        'status' => 'baru',
    ]);
    $repliedConsultation = Consultation::factory()->create([
        'nama' => 'Dina Wijaya',
        'status' => 'baru',
    ]);
    ConsultationReply::query()->create([
        'id_konsultasi' => $repliedConsultation->id_konsultasi,
        'id_pengirim' => $admin->id,
        'pesan' => 'Kami akan menindaklanjuti kebutuhan Anda.',
    ]);
    Consultation::factory()->create([
        'nama' => 'Dina Santoso',
        'status' => 'penawaran',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.consultations.index', [
            'q' => 'Dina',
            'status' => 'baru',
            'perlu_ditanggapi' => '1',
        ]))
        ->assertOk()
        ->assertSeeText('Dina Pratama')
        ->assertDontSeeText('Dina Wijaya')
        ->assertDontSeeText('Dina Santoso')
        ->assertSee('name="q" type="search" value="Dina"', false)
        ->assertSee('name="perlu_ditanggapi" value="1" checked', false);
});

it('shows consultation details and conversation to an admin', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $client = User::factory()->create(['role' => 'klien']);
    $consultation = Consultation::factory()->create([
        'nama' => 'Sari Puspita',
        'cerita_kebutuhan' => 'Kegiatan untuk 24 peserta.',
        'id_klien' => $client->id,
    ]);
    ConsultationReply::query()->create([
        'id_konsultasi' => $consultation->id_konsultasi,
        'id_pengirim' => $client->id,
        'pesan' => 'Mohon rekomendasi untuk bulan Desember.',
        'created_at' => now()->subMinute(),
    ]);
    ConsultationReply::query()->create([
        'id_konsultasi' => $consultation->id_konsultasi,
        'id_pengirim' => $admin->id,
        'pesan' => 'Tentu, kami siapkan rekomendasinya.',
        'created_at' => now(),
    ]);

    $this->actingAs($admin)
        ->get(route('admin.consultations.show', $consultation))
        ->assertOk()
        ->assertSeeText('Sari Puspita')
        ->assertSee('class="admin-consultation-detail-topline"', false)
        ->assertSeeText('DETAIL KONSULTASI')
        ->assertSeeText('NO.')
        ->assertSeeText($consultation->nomor_konsultasi)
        ->assertSeeText($consultation->layanan)
        ->assertSeeText('Kegiatan untuk 24 peserta.')
        ->assertSeeText('Mohon rekomendasi untuk bulan Desember.')
        ->assertSeeText('Tentu, kami siapkan rekomendasinya.')
        ->assertSee('class="account-chat-message is-admin"', false)
        ->assertSee('class="account-chat-message is-client"', false)
        ->assertSee('class="account-chat-bubble"', false)
        ->assertSee('class="account-chat-form"', false)
        ->assertSee('admin-consultation-summary-list', false)
        ->assertSee('class="admin-consultation-draft-disclosure"', false)
        ->assertSee('admin-consultation-draft-form', false)
        ->assertSeeText('Cakupan dan ketentuan')
        ->assertSeeText('Rencana hari kegiatan')
        ->assertSeeText('Rincian komponen biaya')
        ->assertSeeText('Belum ada penawaran.')
        ->assertSee('id="day-title-1" name="days[0][judul]" rows="2"', false)
        ->assertSee('id="day-body-1" name="days[0][isi]" rows="3"', false)
        ->assertSeeText('Hari 1: Kedatangan & Pembukaan')
        ->assertSeeText('Aktivitas terkoordinasi dan kunjungan program sesuai itinerary.')
        ->assertSee('maxlength="500"', false)
        ->assertSeeText('Ringkasan kebutuhan');
});

it('shows the latest admin conversation messages on the first page', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $client = User::factory()->create(['role' => 'klien']);
    $consultation = Consultation::factory()->create();

    foreach (range(1, 21) as $messageNumber) {
        ConsultationReply::query()->create([
            'id_konsultasi' => $consultation->id_konsultasi,
            'id_pengirim' => $client->id,
            'pesan' => $messageNumber === 1 ? 'Pesan paling lama' : 'Pesan ke-'.$messageNumber,
            'created_at' => now()->addMinutes($messageNumber),
        ]);
    }

    $this->actingAs($admin)
        ->get(route('admin.consultations.show', $consultation))
        ->assertOk()
        ->assertSeeText('Pesan ke-21')
        ->assertDontSeeText('Pesan paling lama');
});

it('shows structured rental details in the admin inbox', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Consultation::factory()->create([
        'layanan' => 'Rental Armada',
        'tujuan' => 'Bandung - Lembang',
        'jenis_kendaraan' => 'Bus',
        'lokasi_jemput' => 'Hotel Bandung',
        'jam_jemput' => '07:45:00',
        'tanggal_rencana' => '2026-12-10',
        'tanggal_kembali' => '2026-12-12',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.consultations.index'))
        ->assertOk()
        ->assertSeeText('Hotel Bandung')
        ->assertSeeText('Bandung - Lembang');
});

it('shows structured rental details and the unconfirmed status in admin consultation detail', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $consultation = Consultation::factory()->create([
        'layanan' => 'Rental Armada',
        'tujuan' => 'Bandung - Lembang',
        'jenis_kendaraan' => 'Bus',
        'lokasi_jemput' => 'Hotel Bandung',
        'jam_jemput' => '07:45:00',
        'tanggal_rencana' => '2026-12-10',
        'tanggal_kembali' => '2026-12-12',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.consultations.show', $consultation))
        ->assertOk()
        ->assertSeeText('Bus')
        ->assertSeeText('Hotel Bandung')
        ->assertSeeText('07:45')
        ->assertSeeText('12/12/2026')
        ->assertSeeText('Perlu dikonfirmasi admin; permintaan ini bukan reservasi terkonfirmasi.');
});

it('stores an admin reply and queues an email notification to the client', function () {
    Queue::fake([SendConsultationReplyNotification::class]);
    $admin = User::factory()->create(['role' => 'admin']);
    $consultation = Consultation::factory()->create([
        'email' => 'klien@example.test',
        'status' => 'baru',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.consultations.replies.store', $consultation), [
            'pesan' => 'Tim kami akan menyiapkan rekomendasi perjalanan.',
        ])
        ->assertRedirect(route('admin.consultations.show', $consultation))
        ->assertSessionHas('status');

    $reply = ConsultationReply::query()->firstOrFail();
    $emailLog = EmailLog::query()->firstOrFail();

    $this->assertDatabaseHas('balasan_konsultasi', [
        'id_balasan' => $reply->id_balasan,
        'id_konsultasi' => $consultation->id_konsultasi,
        'id_pengirim' => $admin->id,
        'pesan' => 'Tim kami akan menyiapkan rekomendasi perjalanan.',
        'terkirim_email' => false,
    ]);
    $this->assertDatabaseHas('konsultasi', [
        'id_konsultasi' => $consultation->id_konsultasi,
        'status' => 'dibalas',
    ]);
    $this->assertDatabaseHas('email_log', [
        'id_email' => $emailLog->id_email,
        'jenis' => 'balasan_konsultasi',
        'ke_email' => 'klien@example.test',
        'status' => 'terjadwal',
    ]);
    Queue::assertPushed(
        SendConsultationReplyNotification::class,
        fn (SendConsultationReplyNotification $job): bool => (
            $job->emailLogId === $emailLog->id_email && $job->replyId === $reply->id_balasan
        ),
    );
});

it('returns a JSON reply without redirecting when an admin sends a message asynchronously', function () {
    Queue::fake([SendConsultationReplyNotification::class]);
    $admin = User::factory()->create(['role' => 'admin']);
    $consultation = Consultation::factory()->create();

    $response = $this->actingAs($admin)
        ->withHeader('Accept', 'application/json')
        ->post(route('admin.consultations.replies.store', $consultation), [
            'pesan' => 'Kami akan menyiapkan rekomendasi perjalanan.',
        ]);

    $response
        ->assertCreated()
        ->assertJsonPath('reply.message', 'Kami akan menyiapkan rekomendasi perjalanan.')
        ->assertJsonPath('message_count', 1);
    $this->assertDatabaseHas('balasan_konsultasi', [
        'id_konsultasi' => $consultation->id_konsultasi,
        'id_pengirim' => $admin->id,
        'pesan' => 'Kami akan menyiapkan rekomendasi perjalanan.',
    ]);
    Queue::assertPushed(SendConsultationReplyNotification::class);
});

it('returns JSON validation errors without storing an invalid asynchronous admin reply', function () {
    Queue::fake([SendConsultationReplyNotification::class]);
    $admin = User::factory()->create(['role' => 'admin']);
    $consultation = Consultation::factory()->create();

    $this->actingAs($admin)
        ->withHeader('Accept', 'application/json')
        ->post(route('admin.consultations.replies.store', $consultation), ['pesan' => ''])
        ->assertUnprocessable()
        ->assertJsonPath('errors.pesan.0', 'Pesan balasan wajib diisi.');

    $this->assertDatabaseCount('balasan_konsultasi', 0);
    $this->assertDatabaseCount('email_log', 0);
    Queue::assertNothingPushed();
});

it('rejects empty admin replies without creating a message or email log', function () {
    Queue::fake([SendConsultationReplyNotification::class]);
    $admin = User::factory()->create(['role' => 'admin']);
    $consultation = Consultation::factory()->create();

    $this->actingAs($admin)
        ->from(route('admin.consultations.show', $consultation))
        ->post(route('admin.consultations.replies.store', $consultation), ['pesan' => ''])
        ->assertSessionHasErrors([
            'pesan' => 'Pesan balasan wajib diisi.',
        ]);

    $this->assertDatabaseCount('balasan_konsultasi', 0);
    $this->assertDatabaseCount('email_log', 0);
    Queue::assertNothingPushed();
});

it('rejects admin replies longer than 500 characters', function () {
    Queue::fake([SendConsultationReplyNotification::class]);
    $admin = User::factory()->create(['role' => 'admin']);
    $consultation = Consultation::factory()->create();

    $this->actingAs($admin)
        ->from(route('admin.consultations.show', $consultation))
        ->post(route('admin.consultations.replies.store', $consultation), [
            'pesan' => str_repeat('a', 501),
        ])
        ->assertSessionHasErrors('pesan');

    $this->assertDatabaseCount('balasan_konsultasi', 0);
    $this->assertDatabaseCount('email_log', 0);
    Queue::assertNothingPushed();
});

it('sends and records a queued reply notification', function () {
    Mail::fake();
    $admin = User::factory()->create(['role' => 'admin']);
    $consultation = Consultation::factory()->create();
    $reply = ConsultationReply::query()->create([
        'id_konsultasi' => $consultation->id_konsultasi,
        'id_pengirim' => $admin->id,
        'pesan' => 'Balasan aman untuk klien.',
    ]);
    $emailLog = $consultation->emailLogs()->create([
        'jenis' => 'balasan_konsultasi',
        'ke_email' => $consultation->email,
        'subjek' => 'Balasan baru untuk konsultasi Anda',
    ]);

    (new SendConsultationReplyNotification($emailLog->id_email, $reply->id_balasan))->handle();

    Mail::assertSent(ConsultationReplyReceived::class);
    $this->assertDatabaseHas('balasan_konsultasi', [
        'id_balasan' => $reply->id_balasan,
        'terkirim_email' => true,
    ]);
    $this->assertDatabaseHas('email_log', [
        'id_email' => $emailLog->id_email,
        'status' => 'terkirim',
    ]);
});

it('includes the consultation excerpt, link, and signature in both email formats', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $consultation = Consultation::factory()->create();
    $reply = ConsultationReply::query()->create([
        'id_konsultasi' => $consultation->id_konsultasi,
        'id_pengirim' => $admin->id,
        'pesan' => 'Kami akan mengirimkan rekomendasi besok.',
    ]);
    $consultationUrl = route('account.consultations.show', $consultation);
    $mail = new ConsultationReplyReceived($reply);

    $mail
        ->assertSeeInHtml('data:image/png;base64,')
        ->assertSeeInHtml('Ada balasan untuk Anda')
        ->assertSeeInHtml('Kami akan mengirimkan rekomendasi besok.')
        ->assertSeeInHtml($consultationUrl)
        ->assertSeeInHtml('Tim Empirise Jalan-Jalan')
        ->assertSeeInText('Ada balasan untuk Anda')
        ->assertSeeInText('Kami akan mengirimkan rekomendasi besok.')
        ->assertSeeInText($consultationUrl)
        ->assertSeeInText('Tim Empirise Jalan-Jalan');
});

it('escapes client message content in the reply notification email', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $consultation = Consultation::factory()->create();
    $reply = ConsultationReply::query()->create([
        'id_konsultasi' => $consultation->id_konsultasi,
        'id_pengirim' => $admin->id,
        'pesan' => '<script>alert("xss")</script>',
    ]);

    $rendered = (new ConsultationReplyReceived($reply))->render();

    expect($rendered)
        ->toContain('&lt;script&gt;')
        ->not->toContain('<script>alert("xss")</script>');
});

it('limits the email notification to a 400 character reply excerpt and links to the conversation', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $consultation = Consultation::factory()->create();
    $reply = ConsultationReply::query()->create([
        'id_konsultasi' => $consultation->id_konsultasi,
        'id_pengirim' => $admin->id,
        'pesan' => str_repeat('a', 401),
    ]);

    $mail = new ConsultationReplyReceived($reply);
    $rendered = $mail->render();

    expect($rendered)
        ->toContain(str_repeat('a', 400).'...')
        ->not->toContain(str_repeat('a', 401))
        ->toContain(route('account.consultations.show', $consultation))
        ->toContain('Tim Empirise Jalan-Jalan');

    $mail
        ->assertSeeInText(str_repeat('a', 400).'...')
        ->assertDontSeeInText(str_repeat('a', 401));
});

it('marks a reply notification failed after the final queue attempt', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $consultation = Consultation::factory()->create();
    $reply = ConsultationReply::query()->create([
        'id_konsultasi' => $consultation->id_konsultasi,
        'id_pengirim' => $admin->id,
        'pesan' => 'Balasan untuk klien.',
    ]);
    $emailLog = $consultation->emailLogs()->create([
        'jenis' => 'balasan_konsultasi',
        'ke_email' => $consultation->email,
        'subjek' => 'Balasan baru untuk konsultasi Anda',
    ]);

    (new SendConsultationReplyNotification($emailLog->id_email, $reply->id_balasan))->failed(
        new RuntimeException('SMTP unavailable'),
    );

    $this->assertDatabaseHas('email_log', [
        'id_email' => $emailLog->id_email,
        'status' => 'gagal',
        'error' => 'SMTP unavailable',
    ]);
});

it('groups cancelled consultations in the sidebar archive toggle and renders read-only workspace with reopen action', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $client = User::factory()->create(['role' => 'klien']);
    $activeConsultation = Consultation::factory()->create([
        'id_klien' => $client->id,
        'nama' => 'Budi Santoso',
        'status' => 'baru',
    ]);
    $cancelledConsultation = Consultation::factory()->create([
        'id_klien' => $client->id,
        'nama' => 'Dewi Arsip',
        'status' => 'batal',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.consultations.show', $cancelledConsultation))
        ->assertOk()
        ->assertSeeText('Budi Santoso')
        ->assertSeeText('Riwayat dibatalkan')
        ->assertSee('admin-sidebar-thread-dot is-cancelled', false)
        ->assertSeeText('Dibatalkan')
        ->assertSeeText('Buka kembali')
        ->assertDontSee('data-admin-reply-form', false);

    $this->actingAs($admin)
        ->postJson(route('admin.consultations.replies.store', $cancelledConsultation), [
            'pesan' => 'Coba balas arsip.',
        ])
        ->assertStatus(422);

    $this->actingAs($admin)
        ->post(route('admin.consultations.quick-offer', $cancelledConsultation), [
            'items' => [
                ['nama_item' => 'Paket', 'jumlah' => 1, 'harga_satuan' => 100000],
            ],
        ])
        ->assertStatus(422);

    $this->actingAs($admin)
        ->post(route('admin.consultations.reopen', $cancelledConsultation))
        ->assertRedirect(route('admin.consultations.show', $cancelledConsultation));

    $this->assertDatabaseHas('konsultasi', [
        'id_konsultasi' => $cancelledConsultation->id_konsultasi,
        'status' => 'baru',
    ]);
    expect($activeConsultation->fresh()->status->value)->toBe('baru');
});
