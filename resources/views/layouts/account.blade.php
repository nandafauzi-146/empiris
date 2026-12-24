<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="@yield('meta_description', 'Kelola konsultasi Anda dengan Empirise Jalan-Jalan.')">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>@yield('title', 'Akun klien — Empirise Jalan-Jalan')</title>
        <link rel="icon" type="image/png" href="{{ asset('images/figma/empirise-logo.png') }}">
        <link rel="apple-touch-icon" href="{{ asset('images/figma/empirise-logo.png') }}">

        <script>
            (() => {
                try {
                    const savedTheme = window.localStorage.getItem('empirise-admin-theme');
                    document.documentElement.classList.toggle('dark', savedTheme === 'dark');
                } catch {
                    // Ignore storage errors.
                }

                const preference = sessionStorage.getItem('empirise-account-sidebar-collapsed');
                const isTablet = window.matchMedia('(min-width: 48rem) and (max-width: 63.999rem)').matches;
                const isCollapsed = preference === 'true' || (preference === null && isTablet);

                if (isCollapsed && window.matchMedia('(min-width: 48rem)').matches) {
                    document.documentElement.dataset.accountSidebarInitiallyCollapsed = 'true';
                }

                try {
                    if (!window.sessionStorage.getItem('empirise-dashboard-intro-played')) {
                        document.documentElement.dataset.dashboardIntroPending = 'true';
                    }

                    if (
                        window.sessionStorage.getItem('empirise-dashboard-page-transition') === '1' &&
                        !window.matchMedia('(prefers-reduced-motion: reduce)').matches
                    ) {
                        document.documentElement.dataset.dashboardEntering = 'true';
                        window.setTimeout(() => {
                            if (document.documentElement.dataset.dashboardEntering === 'true') {
                                delete document.documentElement.dataset.dashboardEntering;
                            }
                        }, 1200);
                    }

                    window.addEventListener(
                        'pagereveal',
                        (event) => {
                            if (event.viewTransition) {
                                window.__empiriseViewTransition = event.viewTransition;
                            }
                        },
                        { once: true },
                    );
                } catch {
                    // Ignore storage errors.
                }
            })();
        </script>
        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="account-layout antialiased">
        <div class="dashboard-intro-splash" data-dashboard-splash aria-hidden="true">
            <div class="dashboard-intro-splash-inner">
                <img
                    class="dashboard-intro-logo"
                    src="{{ asset('images/figma/empirise-logo.png') }}"
                    alt=""
                    data-splash-logo
                >
                <p class="dashboard-intro-caption" data-splash-caption>Empirise Jalan-Jalan</p>
            </div>
        </div>
        <main id="konten" class="account-workspace">
            <div class="account-shell" data-account-shell>
                @include('account.partials.sidebar')

                <section class="account-main-panel relative overflow-x-clip shadow-none" aria-label="Area akun klien">
                    <div class="dashboard-content-frame origin-top-left" data-dashboard-content>
                        @yield('account-content')
                    </div>
                </section>
            </div>
        </main>

        <x-assistant-widget />
        <x-date-picker-modal />
        <x-logout-confirm-modal />
        <x-toast-stack />
    </body>
</html>
