<?php

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('renders the logout confirmation modal in both admin and client layouts', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);
    $client = User::factory()->create([
        'role' => UserRole::Klien,
        'email_verified_at' => now(),
    ]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('data-logout-confirm-modal', false)
        ->assertSee('data-logout-confirm-form', false)
        ->assertSee('Keluar dari Akun?')
        ->assertSee('Sesi Anda akan diakhiri dan Anda perlu login kembali untuk mengakses halaman ini.')
        ->assertSee('Memproses...');

    $this->actingAs($client)
        ->get(route('account.projects.index'))
        ->assertOk()
        ->assertSee('data-logout-confirm-modal', false)
        ->assertSee('data-logout-confirm-form', false)
        ->assertSee('Keluar dari Akun?');
});

it('logs out via json request and returns login redirect url', function () {
    $user = User::factory()->create([
        'role' => UserRole::Klien,
        'email_verified_at' => now(),
    ]);

    $this->actingAs($user)
        ->postJson(route('logout'))
        ->assertOk()
        ->assertJson([
            'redirect' => route('login'),
        ]);

    $this->assertGuest();
});

it('keeps redirect to home for standard non-json logout form submission', function () {
    $user = User::factory()->create([
        'role' => UserRole::Klien,
        'email_verified_at' => now(),
    ]);

    $this->actingAs($user)
        ->post(route('logout'))
        ->assertRedirect(route('home'));

    $this->assertGuest();
});
