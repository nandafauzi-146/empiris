<?php

use App\Enums\UserRole;
use App\Models\ChatbotFaq;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('redirects guests and forbids clients from accessing admin chatbot module', function () {
    $this->get(route('admin.chatbot.index'))
        ->assertRedirect(route('login'));

    $client = User::factory()->create(['role' => UserRole::Klien]);
    $this->actingAs($client)
        ->get(route('admin.chatbot.index'))
        ->assertForbidden();
});

it('renders chatbot AI workspace and allows adding and deleting knowledge base entries', function () {
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    $this->actingAs($admin)
        ->get(route('admin.chatbot.index'))
        ->assertOk()
        ->assertSeeText('Chatbot AI')
        ->assertSeeText('Basis pengetahuan')
        ->assertSeeText('Kata kunci (spasi)')
        ->assertSeeText('Log percakapan chatbot')
        ->assertSeeText('Log rekomendasi destinasi')
        ->assertSeeText('Belum ada basis pengetahuan')
        ->assertSeeText('Belum ada log percakapan chatbot')
        ->assertSeeText('Belum ada log rekomendasi destinasi');

    $this->actingAs($admin)
        ->post(route('admin.chatbot.faq.store'), [
            'kata_kunci' => 'jadwal operasional kantor',
            'jawaban' => 'Kantor beroperasi Senin sampai Sabtu pukul 08.00–17.00 WIB.',
        ])
        ->assertRedirect(route('admin.chatbot.index'))
        ->assertSessionHas('status', 'Basis pengetahuan chatbot berhasil ditambahkan.');

    $faq = ChatbotFaq::query()->firstOrFail();
    expect($faq->kata_kunci)->toBe(['jadwal', 'operasional', 'kantor']);

    $this->actingAs($admin)
        ->get(route('admin.chatbot.index'))
        ->assertOk()
        ->assertSeeText('jadwal')
        ->assertSeeText('Kantor beroperasi Senin sampai Sabtu pukul 08.00–17.00 WIB.');

    $this->actingAs($admin)
        ->delete(route('admin.chatbot.faq.destroy', $faq))
        ->assertRedirect(route('admin.chatbot.index'))
        ->assertSessionHas('status', 'Entri basis pengetahuan berhasil dihapus.');

    $this->assertDatabaseCount('faq_chatbot', 0);
});
