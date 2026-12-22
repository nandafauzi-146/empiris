<?php

use App\Enums\UserRole;
use App\Jobs\SendConsultationNotification;
use App\Models\Consultation;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;

uses(LazilyRefreshDatabase::class);

it('stores a guest recommendation in the session before redirecting to login', function () {
    $payload = [
        'cerita' => 'Gathering kantor 40 orang untuk team building.',
        'layanan' => 'Event & Gathering',
        'tipe_klien' => 'korporat',
        'durasi_hari' => 2,
        'tanggal_rencana' => now()->addWeek()->toDateString(),
        'minat' => 'Preferensi armada: Big Bus',
    ];

    $this->post(route('order.gate'), $payload)
        ->assertRedirect(route('login'))
        ->assertSessionHas('pending_action.type', 'pesan')
        ->assertSessionHas('pending_action.payload.cerita', $payload['cerita'])
        ->assertSessionHas('pending_action.payload.tanggal_rencana', $payload['tanggal_rencana']);

    $this->assertDatabaseCount('konsultasi', 0);
});

it('renders the recommendation action as a protected post form without a planner WhatsApp action', function () {
    $this->get(route('consultation.legacy'))
        ->assertOk()
        ->assertSee('<form action="'.route('order.gate').'" method="POST">', false)
        ->assertSeeText('Pesan & Kunci Tanggal')
        ->assertSee('name="_token"', false);

    expect(view('components.story-planner')->render())->not->toContain('wa.me');
});

it('creates an owned consultation with an opening chat message for a verified client', function () {
    Queue::fake([SendConsultationNotification::class]);

    $client = User::factory()->create(['role' => UserRole::Klien]);
    $date = now()->addWeek()->toDateString();
    $story = 'Gathering kantor 40 orang untuk team building.';

    $response = $this->actingAs($client)->post(route('order.gate'), [
        'cerita' => $story,
        'layanan' => 'Event & Gathering',
        'tipe_klien' => 'korporat',
        'durasi_hari' => 2,
        'tanggal_rencana' => $date,
        'minat' => 'Preferensi armada: Big Bus',
        'id_klien' => 999,
        'nama' => 'Pengguna lain',
        'email' => 'other@example.com',
    ]);

    $consultation = Consultation::query()->firstOrFail();

    $response->assertRedirect(route('account.consultations.show', $consultation));
    $this->assertDatabaseHas('konsultasi', [
        'id_konsultasi' => $consultation->id_konsultasi,
        'id_klien' => $client->id,
        'nama' => $client->name,
        'email' => $client->email,
        'layanan' => 'Event & Gathering',
        'minat' => 'Preferensi armada: Big Bus',
        'cerita_kebutuhan' => $story,
    ]);
    expect($consultation->tanggal_rencana->toDateString())->toBe($date);
    $this->assertDatabaseHas('balasan_konsultasi', [
        'id_konsultasi' => $consultation->id_konsultasi,
        'id_pengirim' => $client->id,
        'pesan' => $story,
    ]);
    $this->assertDatabaseCount('email_log', 2);
    $response->assertSessionMissing('pending_action');

    Queue::assertPushed(SendConsultationNotification::class, 2);
});

it('resumes a guest recommendation after login and opens its chat', function () {
    Queue::fake([SendConsultationNotification::class]);

    $story = 'Gathering kantor untuk 30 orang selama dua hari.';
    $this->post(route('order.gate'), [
        'cerita' => $story,
        'layanan' => 'Event & Gathering',
        'durasi_hari' => 2,
    ])->assertRedirect(route('login'));

    $client = User::factory()->create([
        'role' => UserRole::Klien,
        'password' => 'password123',
    ]);

    $this->post(route('login.store'), [
        'email' => $client->email,
        'password' => 'password123',
    ])->assertRedirect(route('account.orders.resume'))
        ->assertSessionHas('pending_action.payload.cerita', $story);

    $this->get(route('account.orders.resume'))
        ->assertOk()
        ->assertViewIs('account.consultations.resume')
        ->assertSeeText('Membuka percakapan Anda');

    $response = $this->post(route('account.orders.resume.store'));
    $consultation = Consultation::query()->firstOrFail();

    $response->assertRedirect(route('account.consultations.show', $consultation))
        ->assertSessionMissing('pending_action');
    $this->assertDatabaseHas('balasan_konsultasi', [
        'id_konsultasi' => $consultation->id_konsultasi,
        'id_pengirim' => $client->id,
        'pesan' => $story,
    ]);

    Queue::assertPushed(SendConsultationNotification::class, 2);
});

it('keeps a pending recommendation through email verification before opening its chat', function () {
    Queue::fake([SendConsultationNotification::class]);

    $story = 'Kegiatan outing kantor untuk 25 orang.';
    $this->post(route('order.gate'), [
        'cerita' => $story,
        'layanan' => 'Outbound',
    ])->assertRedirect(route('login'));

    $client = User::factory()->unverified()->create([
        'role' => UserRole::Klien,
        'password' => 'password123',
    ]);

    $this->post(route('login.store'), [
        'email' => $client->email,
        'password' => 'password123',
    ])->assertRedirect(route('verification.notice'))
        ->assertSessionHas('pending_action.payload.cerita', $story);

    DB::table('email_verification_otps')->insert([
        'user_id' => $client->id,
        'code_hash' => Hash::make('123456'),
        'expires_at' => now()->addMinutes(10),
        'resend_available_at' => now()->addSeconds(60),
        'attempts' => 0,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->post(route('verification.verify'), ['otp' => '123456'])
        ->assertRedirect(route('account.orders.resume'))
        ->assertSessionHas('pending_action.payload.cerita', $story);

    $response = $this->post(route('account.orders.resume.store'));
    $consultation = Consultation::query()->firstOrFail();

    $response->assertRedirect(route('account.consultations.show', $consultation));
    $this->assertDatabaseHas('balasan_konsultasi', [
        'id_konsultasi' => $consultation->id_konsultasi,
        'id_pengirim' => $client->id,
        'pesan' => $story,
    ]);

    Queue::assertPushed(SendConsultationNotification::class, 2);
});

it('rejects unsupported services without creating consultations', function () {
    Queue::fake([SendConsultationNotification::class]);

    $client = User::factory()->create(['role' => UserRole::Klien]);

    $this->actingAs($client)
        ->from(route('home'))
        ->post(route('order.gate'), [
            'cerita' => 'Gathering kantor untuk 20 orang.',
            'layanan' => 'Layanan tidak dikenal',
        ])
        ->assertSessionHasErrors(['layanan' => 'Pilih salah satu layanan yang tersedia.']);

    $this->assertDatabaseCount('konsultasi', 0);
    Queue::assertNothingPushed();
});

it('forbids admins from starting a client recommendation order', function () {
    Queue::fake([SendConsultationNotification::class]);

    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)
        ->post(route('order.gate'), [
            'cerita' => 'Gathering kantor untuk 20 orang.',
            'layanan' => 'Event & Gathering',
        ])
        ->assertForbidden();

    $this->assertDatabaseCount('konsultasi', 0);
    Queue::assertNothingPushed();
});
