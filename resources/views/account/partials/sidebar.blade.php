@php
    $accountInitials = collect(preg_split('/\s+/', trim(auth()->user()->name)))
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
    $whatsappNumber = preg_replace('/\D+/', '', (string) config('empirise.whatsapp_number', '6285643062158'));
@endphp

<aside class="account-sidebar" data-account-sidebar aria-label="Navigasi akun">
    <div class="account-sidebar-identity">
        <span class="account-avatar" aria-hidden="true">{{ $accountInitials }}</span>
        <div class="account-identity-copy">
            <strong>{{ auth()->user()->name }}</strong>
            <span>{{ auth()->user()->email }}</span>
        </div>
    </div>

    <p class="account-sidebar-label">Akun Klien</p>

    <nav class="account-navigation" aria-label="Navigasi akun klien">
        <a
            @class([
                'account-navigation-link',
                'account-navigation-link-active' => request()->routeIs('account.consultations.*'),
            ])
            href="{{ route('account.consultations.index') }}"
            title="Konsultasi"
            @if (request()->routeIs('account.consultations.*')) aria-current="page" @endif
        >
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M5 5.75h14a1.25 1.25 0 0 1 1.25 1.25v9A1.25 1.25 0 0 1 19 17.25h-8l-4.75 3v-3H5A1.25 1.25 0 0 1 3.75 16V7A1.25 1.25 0 0 1 5 5.75Z" />
            </svg>
            <span>Konsultasi</span>
        </a>

        <a
            @class([
                'account-navigation-link',
                'account-navigation-link-active' => request()->routeIs('account.projects.*'),
            ])
            href="{{ route('account.projects.index') }}"
            title="Proyek & Pembayaran"
            @if (request()->routeIs('account.projects.*')) aria-current="page" @endif
        >
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <rect x="4" y="6.5" width="16" height="13" rx="1.5" />
                <path d="M8 6.5V4.75h8V6.5M8 11h3m-3 3h8" />
            </svg>
            <span>Proyek &amp; Pembayaran</span>
        </a>

        <a
            @class([
                'account-navigation-link',
                'account-navigation-link-active' => request()->routeIs('account.profile.*'),
            ])
            href="{{ route('account.profile.edit') }}"
            title="Profil"
            @if (request()->routeIs('account.profile.*')) aria-current="page" @endif
        >
            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle cx="12" cy="8" r="3.25" />
                <path d="M5.5 19.25a6.5 6.5 0 0 1 13 0" />
            </svg>
            <span>Profil</span>
        </a>
    </nav>

    <div class="account-sidebar-bottom">
        <div class="account-help-card">
            <p class="account-help-title">Butuh bantuan?</p>
            <p class="account-help-copy">Hubungi tim Empirise lewat WhatsApp untuk respons cepat.</p>
            <a
                class="account-help-link"
                href="https://wa.me/{{ $whatsappNumber }}"
                target="_blank"
                rel="noopener"
            >
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M20.5 11.7A8.5 8.5 0 0 1 8 18.9L3.5 20l1.2-4.4A8.5 8.5 0 1 1 20.5 11.7Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                    <path d="M8.8 8.2c.2-.5.5-.5.8-.5h.4c.2 0 .4.1.5.4l.7 1.7c.1.3 0 .5-.2.7l-.6.7c.5 1 1.3 1.8 2.3 2.3l.7-.6c.2-.2.5-.3.7-.2l1.7.7c.3.1.4.3.4.5v.4c0 .3-.1.6-.5.8-.5.3-1.2.5-1.9.3a7 7 0 0 1-3.2-1.8 7.2 7.2 0 0 1-1.8-3.2c-.2-.7 0-1.4.3-1.9Z" fill="currentColor" />
                </svg>
                <span>Chat WhatsApp</span>
            </a>
        </div>

        <div class="account-sidebar-footer">
            <a
                class="account-sidebar-web-link"
                href="{{ route('home') }}"
                title="Kembali ke halaman web"
            >
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle cx="12" cy="12" r="9" />
                    <path d="M3 12h18M12 3a14.5 14.5 0 0 1 0 18M12 3a14.5 14.5 0 0 0 0 18" />
                </svg>
                <span>Kembali ke Web</span>
            </a>
            <div class="account-sidebar-actions">
                <button
                    class="account-sidebar-theme-button focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand"
                    type="button"
                    data-theme-toggle
                    aria-pressed="false"
                    aria-label="Aktifkan mode gelap"
                    title="Mode gelap"
                >
                    <svg class="size-5" data-theme-icon-moon viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
                    <svg class="size-5 hidden" data-theme-icon-sun viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2m-7.07-15.07 1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2m-15.07 7.07 1.41-1.41m11.32-11.32 1.41-1.41"/></svg>
                    <span class="sr-only">Ganti tema terang atau gelap</span>
                </button>
                <button
                    class="account-sidebar-collapse-button"
                    type="button"
                    data-account-sidebar-collapse
                    aria-label="Ciutkan navigasi"
                    aria-expanded="true"
                    title="Ciutkan navigasi"
                >
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <rect x="4" y="4" width="16" height="16" rx="1.5" />
                        <path d="M10 4v16m7-12-4 4 4 4" />
                    </svg>
                </button>
                <form action="{{ route('logout') }}" method="POST" class="account-logout-form" data-logout-confirm-form>
                    @csrf
                    <button type="submit" class="account-logout-button" title="Keluar">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M10 5.5H6.75A1.25 1.25 0 0 0 5.5 6.75v10.5a1.25 1.25 0 0 0 1.25 1.25H10m4-3 4-4-4-4m4 4H9" />
                        </svg>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</aside>
