<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    config([
        'services.turnstile.site_key' => 'test-site-key',
        'services.turnstile.secret_key' => 'test-secret-key',
    ]);
});

it('renders the cloudflare turnstile widget on login and register pages when configured', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('class="cf-turnstile"', false)
        ->assertSee('data-sitekey="test-site-key"', false);

    $this->get(route('register'))
        ->assertOk()
        ->assertSee('class="cf-turnstile"', false)
        ->assertSee('data-sitekey="test-site-key"', false);
});

it('rejects login and register when turnstile token is missing or fails verification', function () {
    Http::fake([
        'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(['success' => false], 200),
    ]);

    $user = User::factory()->create([
        'password' => 'secret-pass-123',
    ]);

    $this->from(route('login'))
        ->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'secret-pass-123',
        ])
        ->assertSessionHasErrors('cf-turnstile-response');

    $this->assertGuest();

    $this->from(route('register'))
        ->post(route('register.store'), [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.test',
            'phone' => '08123456789',
            'password' => 'secret-pass-123',
            'password_confirmation' => 'secret-pass-123',
            'cf-turnstile-response' => 'invalid-token',
        ])
        ->assertSessionHasErrors('cf-turnstile-response');

    $this->assertDatabaseMissing('users', ['email' => 'budi@example.test']);
});

it('allows login and register when cloudflare turnstile verification succeeds', function () {
    Mail::fake();
    Http::fake([
        'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(['success' => true], 200),
    ]);

    $user = User::factory()->create([
        'password' => 'secret-pass-123',
    ]);

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'secret-pass-123',
        'cf-turnstile-response' => 'valid-token',
    ])->assertRedirect();

    $this->assertAuthenticatedAs($user);
    auth()->logout();

    $this->post(route('register.store'), [
        'name' => 'Budi Santoso',
        'email' => 'budi@example.test',
        'phone' => '08123456789',
        'password' => 'secret-pass-123',
        'password_confirmation' => 'secret-pass-123',
        'cf-turnstile-response' => 'valid-token',
    ])->assertRedirect(route('verification.notice'));

    $this->assertDatabaseHas('users', ['email' => 'budi@example.test']);
});
