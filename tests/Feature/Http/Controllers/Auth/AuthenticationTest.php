<?php

use App\Mail\EmailVerificationOtp;
use App\Models\Consultation;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

uses(LazilyRefreshDatabase::class);

it('renders the login page in the split welcome-card layout', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('class="auth-card"', false)
        ->assertSee('data-auth-page="login"', false)
        ->assertSeeText('Pantau konsultasi dan proyekmu dalam satu tempat')
        ->assertSeeText('Masuk ke akun')
        ->assertSee('action="'.route('login.store').'"', false)
        ->assertSee('href="'.route('password.request').'"', false)
        ->assertSee('data-password-toggle="password"', false)
        ->assertSee('data-auth-transition="register"', false);
});

it('renders the registration page in the matching split card layout', function () {
    $this->get(route('register'))
        ->assertOk()
        ->assertSee('class="auth-card auth-card-register"', false)
        ->assertSee('data-auth-page="register"', false)
        ->assertSeeText('Buat akun klien')
        ->assertSee('action="'.route('register.store').'"', false)
        ->assertSee('name="name"', false)
        ->assertSee('name="email"', false)
        ->assertSee('name="phone"', false)
        ->assertSeeText('Kode OTP verifikasi akan dikirim ke email Anda.')
        ->assertSee('data-password-toggle="password_confirmation"', false)
        ->assertSee('data-auth-transition="login"', false);
});

it('registers a client and queues a hashed email verification OTP without claiming consultations', function () {
    Mail::fake();
    $consultation = Consultation::factory()->create([
        'email' => 'sari@example.test',
        'id_klien' => null,
    ]);

    $response = $this->post(route('register.store'), [
        'name' => 'Sari Puspita',
        'email' => 'SARI@EXAMPLE.TEST',
        'phone' => '081234567890',
        'password' => 'secure-pass-123',
        'password_confirmation' => 'secure-pass-123',
    ]);

    $user = User::query()->where('email', 'sari@example.test')->firstOrFail();
    $otpMail = Mail::queued(EmailVerificationOtp::class)->first();
    $otpHash = DB::table('email_verification_otps')
        ->where('user_id', $user->id)
        ->value('code_hash');

    $response->assertRedirect(route('verification.notice'));
    $this->assertAuthenticatedAs($user);
    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'phone' => '081234567890',
        'role' => 'klien',
    ]);
    $this->assertDatabaseHas('konsultasi', [
        'id_konsultasi' => $consultation->id_konsultasi,
        'id_klien' => null,
    ]);
    $this->assertDatabaseHas('email_verification_otps', ['user_id' => $user->id]);
    expect(Hash::check('secure-pass-123', $user->password))->toBeTrue();
    expect($otpMail)->toBeInstanceOf(EmailVerificationOtp::class)
        ->and($otpMail->code)->toMatch('/^\d{6}$/')
        ->and($otpMail->render())->toContain($otpMail->code);
    $otpMail->assertSeeInHtml('Empirise Jalan-Jalan')
        ->assertSeeInHtml('Kode verifikasi Anda')
        ->assertSeeInHtml('data:image/png;base64,')
        ->assertSeeInText('VERIFIKASI AKUN')
        ->assertSeeInText($otpMail->code);
    expect(Hash::check($otpMail->code, $otpHash))->toBeTrue()
        ->and($otpHash)->not->toBe($otpMail->code);
});

it('links matching guest consultations only after the client verifies the email OTP', function () {
    Mail::fake();
    $consultation = Consultation::factory()->create([
        'email' => 'sari@example.test',
        'id_klien' => null,
    ]);

    $this->post(route('register.store'), [
        'name' => 'Sari Puspita',
        'email' => 'sari@example.test',
        'phone' => '081234567890',
        'password' => 'secure-pass-123',
        'password_confirmation' => 'secure-pass-123',
    ]);

    $user = User::query()->where('email', 'sari@example.test')->firstOrFail();
    $otpMail = Mail::queued(EmailVerificationOtp::class)->first();

    $this->post(route('verification.verify'), ['otp' => $otpMail->code])
        ->assertRedirect(route('account.consultations.index'))
        ->assertSessionHas('status', 'Email berhasil diverifikasi. Konsultasi Anda sudah ditautkan ke akun.');

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $this->assertDatabaseHas('konsultasi', [
        'id_konsultasi' => $consultation->id_konsultasi,
        'id_klien' => $user->id,
    ]);
    $this->assertDatabaseMissing('email_verification_otps', ['user_id' => $user->id]);
});

it('does not let an unverified client claim matching guest consultations', function () {
    $user = User::factory()->unverified()->create([
        'email' => 'sari@example.test',
    ]);
    $consultation = Consultation::factory()->create([
        'email' => 'sari@example.test',
        'id_klien' => null,
    ]);

    $user->claimGuestConsultations();

    $this->assertDatabaseHas('konsultasi', [
        'id_konsultasi' => $consultation->id_konsultasi,
        'id_klien' => null,
    ]);
});

it('rejects an incorrect email verification OTP and tracks failed attempts', function () {
    $user = User::factory()->unverified()->create([
        'email' => 'sari@example.test',
    ]);
    $consultation = Consultation::factory()->create([
        'email' => 'sari@example.test',
        'id_klien' => null,
    ]);
    DB::table('email_verification_otps')->insert([
        'user_id' => $user->id,
        'code_hash' => Hash::make('123456'),
        'expires_at' => now()->addMinutes(10),
        'resend_available_at' => now()->addSeconds(60),
        'attempts' => 0,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($user)
        ->post(route('verification.verify'), ['otp' => '654321'])
        ->assertSessionHasErrors([
            'otp' => 'Kode OTP tidak valid atau kedaluwarsa. Periksa kode atau minta kode baru.',
        ]);

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
    $this->assertDatabaseHas('email_verification_otps', [
        'user_id' => $user->id,
        'attempts' => 1,
    ]);
    $this->assertDatabaseHas('konsultasi', [
        'id_konsultasi' => $consultation->id_konsultasi,
        'id_klien' => null,
    ]);
});

it('expires OTPs and rejects further attempts after five incorrect codes', function () {
    config(['empirise.rate_limits.email_verification.attempts' => 10]);
    $user = User::factory()->unverified()->create();
    DB::table('email_verification_otps')->insert([
        'user_id' => $user->id,
        'code_hash' => Hash::make('123456'),
        'expires_at' => now()->subSecond(),
        'resend_available_at' => now()->subSecond(),
        'attempts' => 0,
        'created_at' => now()->subMinutes(11),
        'updated_at' => now(),
    ]);

    $this->actingAs($user)
        ->post(route('verification.verify'), ['otp' => '123456'])
        ->assertSessionHasErrors('otp');

    DB::table('email_verification_otps')
        ->where('user_id', $user->id)
        ->update([
            'expires_at' => now()->addMinutes(10),
            'attempts' => 0,
        ]);

    foreach (range(1, 5) as $attempt) {
        $this->post(route('verification.verify'), ['otp' => '654321'])
            ->assertSessionHasErrors('otp');
    }

    $this->post(route('verification.verify'), ['otp' => '123456'])
        ->assertSessionHasErrors('otp');

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
    $this->assertDatabaseHas('email_verification_otps', [
        'user_id' => $user->id,
        'attempts' => 5,
    ]);
});

it('prevents OTP resend before cooldown and sends a new code afterwards', function () {
    Mail::fake();
    $user = User::factory()->unverified()->create();
    DB::table('email_verification_otps')->insert([
        'user_id' => $user->id,
        'code_hash' => Hash::make('123456'),
        'expires_at' => now()->addMinutes(10),
        'resend_available_at' => now()->addSeconds(60),
        'attempts' => 5,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($user)
        ->post(route('verification.send'))
        ->assertSessionHasErrors([
            'otp' => 'Tunggu 60 detik sebelum meminta kode OTP baru.',
        ]);
    Mail::assertNothingQueued();

    $this->travel(61)->seconds();
    $this->post(route('verification.send'))
        ->assertSessionHas('status', 'Kode OTP baru telah dikirim ke email Anda.');

    Mail::assertQueued(EmailVerificationOtp::class);
    $this->assertDatabaseHas('email_verification_otps', [
        'user_id' => $user->id,
        'attempts' => 0,
    ]);
});

it('does not expose a verification link on the OTP page', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->get(route('verification.notice'))
        ->assertOk()
        ->assertSee('name="otp"', false)
        ->assertSeeText('Kirim ulang kode OTP')
        ->assertDontSeeText('tautan verifikasi');

    $this->get('/email/verifikasi/'.$user->id.'/hash')->assertNotFound();
});

it('requires authentication and a six-digit OTP for verification', function () {
    $this->post(route('verification.verify'), ['otp' => '123456'])
        ->assertRedirect(route('login'));
    $this->post(route('verification.send'))
        ->assertRedirect(route('login'));

    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->post(route('verification.verify'), ['otp' => '12345'])
        ->assertSessionHasErrors([
            'otp' => 'Kode OTP harus terdiri dari 6 angka.',
        ]);

    $this->assertDatabaseMissing('email_verification_otps', ['user_id' => $user->id]);
});

it('rejects short passwords during registration with an Indonesian message', function () {
    $response = $this->from(route('register'))
        ->post(route('register.store'), [
            'name' => 'Sari Puspita',
            'email' => 'sari@example.test',
            'phone' => '081234567890',
            'password' => 'short',
            'password_confirmation' => 'short',
        ]);

    $response->assertSessionHasErrors([
        'password' => 'Kata sandi minimal 8 karakter.',
    ]);
    $this->assertDatabaseCount('users', 0);
    $this->assertGuest();
});

it('logs in with a case-insensitive email and claims matching guest consultations', function () {
    $user = User::factory()->create([
        'email' => 'sari@example.test',
    ]);
    $consultation = Consultation::factory()->create([
        'email' => 'SARI@EXAMPLE.TEST',
        'id_klien' => null,
    ]);

    $response = $this->post(route('login.store'), [
        'email' => 'SARI@EXAMPLE.TEST',
        'password' => 'password',
    ]);

    $response->assertRedirect(route('account.consultations.index'));
    $this->assertAuthenticatedAs($user);
    $this->assertDatabaseHas('konsultasi', [
        'id_konsultasi' => $consultation->id_konsultasi,
        'id_klien' => $user->id,
    ]);
});

it('redirects admins to the admin dashboard after login', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
    ]);

    $this->post(route('login.store'), [
        'email' => $admin->email,
        'password' => 'password',
    ])->assertRedirect(route('admin.dashboard'));
});

it('requires email verification before a client can access their account', function () {
    $user = User::factory()->unverified()->create([
        'email' => 'sari@example.test',
    ]);

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertRedirect(route('verification.notice'));
    $this->assertAuthenticatedAs($user);
});

it('rejects incorrect credentials with a generic message', function () {
    User::factory()->create([
        'email' => 'sari@example.test',
    ]);

    $response = $this->from(route('login'))
        ->post(route('login.store'), [
            'email' => 'sari@example.test',
            'password' => 'incorrect-password',
        ]);

    $response->assertSessionHasErrors([
        'email' => 'Email atau kata sandi tidak cocok.',
    ]);
    $this->assertGuest();
});

it('limits repeated login attempts', function () {
    User::factory()->create([
        'email' => 'sari@example.test',
    ]);

    foreach (range(1, 5) as $attempt) {
        $this->post(route('login.store'), [
            'email' => 'sari@example.test',
            'password' => 'incorrect-password',
        ])->assertSessionHasErrors('email');
    }

    $this->post(route('login.store'), [
        'email' => 'sari@example.test',
        'password' => 'incorrect-password',
    ])->assertTooManyRequests();

    $this->assertGuest();
});

it('logs out and clears the authenticated session', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect(route('home'));
    $this->assertGuest();
});
