<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="@yield('meta_description', 'Jelajahi layanan, destinasi, dan kegiatan Empirise Jalan-Jalan.')">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', 'Empirise Jalan-Jalan')</title>
        <link rel="icon" type="image/png" href="{{ asset('images/figma/empirise-logo.png') }}">
        <link rel="apple-touch-icon" href="{{ asset('images/figma/empirise-logo.png') }}">

        @fonts
        <style>[x-cloak] { display: none !important; }</style>
        <style id="story-planner-border-fallback">
            @layer base {
                :where(#rencana-ai) :is(input, textarea, select, button):not([class~="border"]):not([class*="border-"]) { border: 0 solid; }
                :where(html:not(.dark) #rencana-ai) [class~="border"],
                :where(html:not(.dark) #rencana-ai) [class*="border-gray-"] { border-color: #e5e7eb; }
                :where(html:not(.dark) #rencana-ai) [class*="border-gray-300"] { border-color: #d1d5db; }
                :where(html.dark #rencana-ai) [class~="border"],
                :where(html.dark #rencana-ai) [class*="border-gray-"] { border-color: rgb(255 255 255 / 12%); }
                :where(#rencana-ai) [class*="border-transparent"] { border-color: transparent; }
            }
        </style>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @php $turnstileSiteKey = config('services.turnstile.site_key') ?: (app()->isLocal() ? '1x00000000000000000000AA' : null); @endphp
        @if (filled($turnstileSiteKey))
            <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
        @endif
    </head>
    <body
        @class(['font-sans antialiased public-layout', 'auth-layout' => request()->routeIs('login', 'register', 'verification.notice', 'password.request', 'password.reset')])
        @if (request()->routeIs('login', 'register', 'verification.notice', 'password.request', 'password.reset')) data-auth-page="{{ request()->routeIs('login') ? 'login' : (request()->routeIs('register') ? 'register' : (request()->routeIs('verification.notice') ? 'verification' : (request()->routeIs('password.request') ? 'forgot-password' : 'reset-password'))) }}" @endif
    >
        <x-site-header :transparent="false" :animate-scroll="! request()->routeIs('login', 'register', 'verification.notice', 'password.request', 'password.reset')" />

        <main id="konten">
            @yield('content')
        </main>

        <x-site-footer />
        <x-assistant-widget />
        <x-toast-stack />
    </body>
</html>
