<?php

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('renders whatsapp banner on homepage without why empirise section', function () {
    config(['empirise.whatsapp_number' => '628999888777']);

    $response = $this->get(route('home'));

    $response->assertOk()
        ->assertDontSeeText('Mengapa Memilih Empirise Jalan-Jalan')
        ->assertSeeText('Ingin berdiskusi langsung dengan tim kami?')
        ->assertSee('https://wa.me/628999888777', false);
});
