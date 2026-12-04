<?php

use App\Mail\PasswordResetOtp;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

uses(LazilyRefreshDatabase::class);

it('sends a reset OTP without revealing whether an email is registered', function () {
    Mail::fake();
    $user = User::factory()->create([
        'email' => 'sari@example.test',
    ]);

    $knownEmailResponse = $this->post(route('password.email'), [
        'email' => 'Sari@Example.Test',
    ]);
    $unknownEmailResponse = $this->post(route('password.email'), [
        'email' => 'unknown@example.test',
    ]);

    $knownEmailResponse
        ->assertRedirect(route('password.reset'))
        ->assertSessionHas('status', 'Jika alamat email terdaftar, kode OTP reset kata sandi telah dikirim.');
    $unknownEmailResponse
        ->assertRedirect(route('password.reset'))
        ->assertSessionHas('status', 'Jika alamat email terdaftar, kode OTP reset kata sandi telah dikirim.');

    Mail::assertQueued(PasswordResetOtp::class, 1);
    Mail::assertQueued(PasswordResetOtp::class, fn (PasswordResetOtp $mail): bool => $mail->hasTo($user->email));
    $this->assertDatabaseHas('password_reset_tokens', [
        'email' => 'sari@example.test',
        'attempts' => 0,
    ]);
    $this->assertDatabaseMissing('password_reset_tokens', [
        'email' => 'unknown@example.test',
    ]);
});

it('resets a password with a valid OTP and rejects reuse of that OTP', function () {
    Mail::fake();
    $user = User::factory()->create([
        'email' => 'sari@example.test',
    ]);

    $this->post(route('password.email'), ['email' => $user->email])
        ->assertRedirect(route('password.reset'));

    $sentCode = null;
    Mail::assertQueued(PasswordResetOtp::class, function (PasswordResetOtp $mail) use (&$sentCode): bool {
        $sentCode = $mail->code;

        return strlen($mail->code) === 6;
    });

    $resetPayload = [
        'email' => $user->email,
        'otp' => $sentCode,
        'password' => 'new-secure-pass-456',
        'password_confirmation' => 'new-secure-pass-456',
    ];

    $this->post(route('password.update'), $resetPayload)
        ->assertRedirect(route('login'))
        ->assertSessionHas('status', 'Kata sandi berhasil diubah. Silakan masuk.');
    expect(Hash::check('new-secure-pass-456', $user->fresh()->password))->toBeTrue();
    $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'sari@example.test']);

    $this->from(route('password.reset'))
        ->post(route('password.update'), $resetPayload)
        ->assertSessionHasErrors('otp');
});

it('expires password reset OTPs and locks out after five incorrect codes', function () {
    $user = User::factory()->create([
        'email' => 'sari@example.test',
    ]);
    DB::table('password_reset_tokens')->insert([
        'email' => $user->email,
        'token' => Hash::make('123456'),
        'expires_at' => now()->subSecond(),
        'resend_available_at' => now()->subSecond(),
        'attempts' => 0,
        'created_at' => now()->subMinutes(11),
    ]);

    $this->from(route('password.reset'))
        ->post(route('password.update'), [
            'email' => $user->email,
            'otp' => '123456',
            'password' => 'new-secure-pass-456',
            'password_confirmation' => 'new-secure-pass-456',
        ])
        ->assertSessionHasErrors('otp');

    DB::table('password_reset_tokens')
        ->where('email', $user->email)
        ->update([
            'expires_at' => now()->addMinutes(10),
            'attempts' => 0,
        ]);

    foreach (range(1, 5) as $attempt) {
        $this->from(route('password.reset'))
            ->post(route('password.update'), [
                'email' => $user->email,
                'otp' => '654321',
                'password' => 'new-secure-pass-456',
                'password_confirmation' => 'new-secure-pass-456',
            ])
            ->assertSessionHasErrors('otp');
    }

    $this->from(route('password.reset'))
        ->post(route('password.update'), [
            'email' => $user->email,
            'otp' => '123456',
            'password' => 'new-secure-pass-456',
            'password_confirmation' => 'new-secure-pass-456',
        ])
        ->assertSessionHasErrors('otp');

    $this->assertDatabaseHas('password_reset_tokens', [
        'email' => $user->email,
        'attempts' => 5,
    ]);
});

it('respects resend cooldown for password reset OTPs', function () {
    Mail::fake();
    $user = User::factory()->create([
        'email' => 'sari@example.test',
    ]);

    $this->post(route('password.email'), ['email' => $user->email]);
    Mail::assertQueued(PasswordResetOtp::class, 1);

    $this->post(route('password.email'), ['email' => $user->email]);
    Mail::assertQueued(PasswordResetOtp::class, 1);

    $this->travel(61)->seconds();
    $this->post(route('password.email'), ['email' => $user->email]);
    Mail::assertQueued(PasswordResetOtp::class, 2);
});

it('validates six-digit OTP and password length on reset', function () {
    $this->get('/reset-password/some-token')->assertNotFound();

    $this->get(route('password.request'))
        ->assertOk()
        ->assertSee('auth-layout', false)
        ->assertSee('auth-card', false)
        ->assertSee('name="email"', false);

    $this->get(route('password.reset'))
        ->assertOk()
        ->assertSee('auth-layout', false)
        ->assertSee('auth-card', false)
        ->assertSee('data-password-toggle="password"', false)
        ->assertSee('name="otp"', false);

    $this->from(route('password.reset'))
        ->post(route('password.update'), [
            'email' => 'sari@example.test',
            'otp' => '12345',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])
        ->assertSessionHasErrors([
            'otp' => 'Kode OTP harus terdiri dari 6 angka.',
            'password' => 'Kata sandi minimal 8 karakter.',
        ]);
});
