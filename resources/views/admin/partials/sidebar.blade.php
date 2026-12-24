<div class="admin-sidebar-content flex h-full min-h-0 w-full flex-col gap-3 overflow-hidden">
    <div class="admin-sidebar-identity flex min-w-0 shrink-0 items-center gap-3 px-1">
        <span class="admin-avatar grid size-12 shrink-0 place-items-center rounded-full bg-ink text-sm font-bold text-white" aria-hidden="true">{{ collect(explode(' ', auth()->user()->name))->map(fn ($part) => mb_substr($part, 0, 1))->take(2)->join('') }}</span>
        <div class="admin-sidebar-identity-copy min-w-0 grid gap-0.5">
            <p class="truncate text-[15px] font-semibold">{{ auth()->user()->name }}</p>
            <p class="truncate text-[13px] text-copy-muted">{{ auth()->user()->email }}</p>
        </div>
    </div>
    <div class="admin-sidebar-scroll flex min-h-0 flex-1 flex-col gap-3 overflow-y-auto overscroll-contain">
    <p class="admin-sidebar-label">Panel Admin</p>
    <nav class="admin-sidebar-navigation relative flex flex-col gap-1" aria-label="Navigasi panel admin">
        @unless (request()->routeIs('admin.dashboard'))
            <span class="admin-sidebar-pill" data-sidebar-pill aria-hidden="true"></span>
        @endunless
        <a
            href="{{ route('admin.dashboard') }}"
            @class([
                'admin-nav-link flex min-h-12 items-center gap-3 rounded-full px-4 py-3 text-[15px] font-medium focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--admin-red)]',
                'admin-nav-link-active text-ink font-semibold' => request()->routeIs('admin.dashboard'),
                'text-neutral-600 hover:bg-white/70' => ! request()->routeIs('admin.dashboard'),
            ])
            title="Dashboard"
            @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif
        >
            <svg class="size-5 shrink-0 {{ request()->routeIs('admin.dashboard') ? 'text-[var(--admin-red)]' : '' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
            <span class="admin-nav-label">Dashboard</span>
        </a>
        <a
            href="{{ route('admin.consultations.index') }}"
            @class([
                'admin-nav-link flex min-h-12 items-center gap-3 rounded-full px-4 py-3 text-[15px] font-medium focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--admin-red)]',
                'admin-nav-link-active text-ink font-semibold' => request()->routeIs('admin.consultations.*'),
                'text-neutral-600 hover:bg-white/70' => ! request()->routeIs('admin.consultations.*'),
            ])
            title="Konsultasi"
            @if (request()->routeIs('admin.consultations.*')) aria-current="page" @endif
        >
            <svg class="size-5 shrink-0 {{ request()->routeIs('admin.consultations.*') ? 'text-[var(--admin-red)]' : '' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a4 4 0 0 1-4 4H8l-5 3V7a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4Z"/><path d="M8 9h8M8 13h5"/></svg>
            <span class="admin-nav-label">Konsultasi</span>
        </a>
        @foreach ([
            ['admin.projects.*', 'admin.projects.index', 'Proyek & Keuangan', 'wallet'],
            ['admin.content.*', 'admin.content.index', 'Konten Web', 'file'],
            ['admin.reports.*', 'admin.reports.index', 'Laporan', 'chart'],
            ['admin.chatbot.*', 'admin.chatbot.index', 'Chatbot AI', 'bot'],
            ['admin.users.*', 'admin.users.index', 'Pengguna', 'users'],
        ] as [$pattern, $route, $label, $icon])
            <a href="{{ route($route) }}" @class([
                'admin-nav-link flex min-h-12 items-center gap-3 rounded-full px-4 py-3 text-[15px] font-medium focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--admin-red)]',
                'admin-nav-link-active text-ink font-semibold' => request()->routeIs($pattern),
                'text-neutral-600 hover:bg-white/70' => ! request()->routeIs($pattern),
            ]) title="{{ $label }}" @if (request()->routeIs($pattern)) aria-current="page" @endif>
                <svg class="size-5 shrink-0 {{ $icon === 'bot' ? 'text-[var(--admin-red)]' : (request()->routeIs($pattern) ? 'text-[var(--admin-red)]' : '') }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    @if ($icon === 'wallet') <path d="M20 7H5a3 3 0 0 0 0 6h15v6H5a3 3 0 0 1-3-3V7a4 4 0 0 1 4-4h14Z"/><path d="M16 13v3"/>
                    @elseif ($icon === 'calendar') <rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>
                    @elseif ($icon === 'file') <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6M8 13h8M8 17h6"/>
                    @elseif ($icon === 'chart') <path d="M3 3v18h18"/><path d="M7 16v-5M12 16V7M17 16v-3"/>
                    @elseif ($icon === 'users') <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
                    @else <rect x="4" y="6" width="16" height="12" rx="3"/><path d="M9 10h.01M15 10h.01M9 14h6M12 6V3"/>
                    @endif
                </svg>
                <span class="admin-nav-label">{{ $label }}</span>
            </a>
        @endforeach
    </nav>
    @unless (request()->routeIs('admin.dashboard'))
    <script>
        (() => {
            const nav = document.currentScript?.previousElementSibling;
            const pill = nav?.querySelector('[data-sidebar-pill]');
            const active = nav?.querySelector('a[aria-current="page"]');
            if (!nav || !pill || !active) {
                return;
            }
            const navRect = nav.getBoundingClientRect();
            const activeRect = active.getBoundingClientRect();
            if (activeRect.height === 0) {
                return;
            }
            const targetY = activeRect.top - navRect.top;
            const pillX = activeRect.left - navRect.left;
            const pillW = activeRect.width;
            const pillH = activeRect.height;

            const sidebar = nav.closest('[data-admin-sidebar]');
            const isStaticSidebar = sidebar?.dataset.adminSidebarStatic === 'true';
            const isCollapsed =
                document.documentElement.dataset.adminSidebarInitiallyCollapsed === 'true' ||
                Boolean(sidebar?.classList.contains('admin-sidebar-collapsed'));

            let prevY = null;
            try {
                const raw = window.sessionStorage.getItem('sidebarPrevY');
                window.sessionStorage.removeItem('sidebarPrevY');
                if (!isStaticSidebar && raw !== null) {
                    const parsed = JSON.parse(raw);
                    const rawY = typeof parsed === 'number' ? parsed : parsed?.y;
                    const sameCollapse = typeof parsed === 'number' || Boolean(parsed?.collapsed) === isCollapsed;
                    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                    if (!reduced && typeof rawY === 'number' && Number.isFinite(rawY) && sameCollapse && Math.abs(rawY - targetY) > 1) {
                        prevY = rawY;
                    }
                }
            } catch {
                prevY = null;
            }

            pill.dataset.pillInstant = 'true';
            pill.style.setProperty('--pill-x', `${pillX.toFixed(2)}px`);
            pill.style.setProperty('--pill-w', `${pillW.toFixed(2)}px`);
            pill.style.setProperty('--pill-h', `${pillH.toFixed(2)}px`);
            pill.style.setProperty('--active-y', `${(prevY !== null ? prevY : targetY).toFixed(2)}px`);
            nav.dataset.sidebarPillReady = 'true';
            if (prevY !== null) {
                window.__empiriseSidebarPillPending = prevY;
            }
        })();
    </script>
    @else
    <script>
        (() => {
            window.__empiriseSidebarPillPending = null;
            try {
                window.sessionStorage.removeItem('sidebarPrevY');
            } catch {
                // Ignore storage errors.
            }
        })();
    </script>
    @endunless

    @php
        $sidebarCollection = isset($sidebarConsultations)
            ? ($sidebarConsultations instanceof \Illuminate\Contracts\Pagination\Paginator
                ? $sidebarConsultations->getCollection()
                : collect($sidebarConsultations))
            : collect();
        [$cancelledSidebarConsultations, $activeSidebarConsultations] = $sidebarCollection
            ->partition(fn ($thread): bool => $thread->status->isCancelled());
        $currentSidebarConsultationId = isset($activeSidebarConsultationId)
            ? (int) $activeSidebarConsultationId
            : optional(request()->route('consultation'))->getKey();
        $hasActiveCancelledThread = $currentSidebarConsultationId !== null
            && $cancelledSidebarConsultations->contains(
                fn ($thread): bool => $thread->getKey() === $currentSidebarConsultationId,
            );
    @endphp

    @if ($sidebarCollection->isNotEmpty())
        <section class="admin-sidebar-messages" aria-label="Pesan dan konsultasi klien">
            <div class="admin-sidebar-messages-header">
                <p class="admin-sidebar-label admin-sidebar-messages-title">PESAN / KONSULTASI</p>
                <span class="admin-sidebar-messages-count admin-nav-label">{{ $activeSidebarConsultations->count() }}</span>
            </div>
            @if ($activeSidebarConsultations->isNotEmpty())
                <ul class="admin-sidebar-thread-list" role="list">
                    @foreach ($activeSidebarConsultations as $sidebarThread)
                        @php
                            $threadInitials = collect(preg_split('/\s+/', trim($sidebarThread->nama)))
                                ->filter()
                                ->take(2)
                                ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                                ->implode('') ?: 'KL';
                            $isActiveThread = $currentSidebarConsultationId === $sidebarThread->getKey();
                            $needsReply = $sidebarThread->needsReplyFromAdmin();
                            $statusDotClass = $needsReply
                                ? 'is-needs-reply'
                                : match ($sidebarThread->status) {
                                    \App\Enums\KonsultasiStatus::Deal => 'is-deal',
                                    \App\Enums\KonsultasiStatus::Penawaran => 'is-offer',
                                    default => 'is-replied',
                                };
                            $threadTooltip = $sidebarThread->nama.' · '.$sidebarThread->nomor_konsultasi.' ('.$sidebarThread->status->label().')';
                        @endphp
                        <li>
                            <a
                                href="{{ route('admin.consultations.show', $sidebarThread) }}"
                                @class(['admin-sidebar-thread', 'is-active' => $isActiveThread])
                                title="{{ $threadTooltip }}"
                                @if ($isActiveThread) aria-current="true" @endif
                            >
                                <span class="admin-sidebar-thread-avatar-wrap" aria-hidden="true">
                                    <span class="admin-sidebar-thread-avatar">{{ $threadInitials }}</span>
                                    <span class="admin-sidebar-thread-dot {{ $statusDotClass }}"></span>
                                </span>
                                <span class="admin-sidebar-thread-copy">
                                    <strong>{{ $sidebarThread->nama }}</strong>
                                    <span>{{ $sidebarThread->nomor_konsultasi }} · {{ $sidebarThread->status->label() }}</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($cancelledSidebarConsultations->isNotEmpty())
                <details class="admin-sidebar-cancelled-group" @if ($hasActiveCancelledThread) open @endif>
                    <summary
                        class="admin-sidebar-cancelled-toggle"
                        title="Riwayat dibatalkan ({{ $cancelledSidebarConsultations->count() }})"
                    >
                        <span class="admin-sidebar-cancelled-dot" aria-hidden="true"></span>
                        <span class="admin-nav-label">Riwayat dibatalkan</span>
                        <span class="admin-sidebar-cancelled-count admin-nav-label">{{ $cancelledSidebarConsultations->count() }}</span>
                        <svg class="admin-sidebar-cancelled-chevron admin-nav-label" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m6 9 6 6 6-6" />
                        </svg>
                    </summary>
                    <ul class="admin-sidebar-thread-list admin-sidebar-thread-list-cancelled" role="list">
                        @foreach ($cancelledSidebarConsultations as $sidebarThread)
                            @php
                                $threadInitials = collect(preg_split('/\s+/', trim($sidebarThread->nama)))
                                    ->filter()
                                    ->take(2)
                                    ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                                    ->implode('') ?: 'KL';
                                $isActiveThread = $currentSidebarConsultationId === $sidebarThread->getKey();
                                $threadTooltip = $sidebarThread->nama.' · '.$sidebarThread->nomor_konsultasi.' ('.$sidebarThread->status->label().')';
                            @endphp
                            <li>
                                <a
                                    href="{{ route('admin.consultations.show', $sidebarThread) }}"
                                    @class(['admin-sidebar-thread', 'is-cancelled', 'is-active' => $isActiveThread])
                                    title="{{ $threadTooltip }}"
                                    @if ($isActiveThread) aria-current="true" @endif
                                >
                                    <span class="admin-sidebar-thread-avatar-wrap" aria-hidden="true">
                                        <span class="admin-sidebar-thread-avatar">{{ $threadInitials }}</span>
                                        <span class="admin-sidebar-thread-dot is-cancelled"></span>
                                    </span>
                                    <span class="admin-sidebar-thread-copy">
                                        <strong>{{ $sidebarThread->nama }}</strong>
                                        <span>{{ $sidebarThread->nomor_konsultasi }} · {{ $sidebarThread->status->label() }}</span>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </details>
            @endif
        </section>
    @endif
    </div>
    <div class="admin-sidebar-footer grid shrink-0 gap-2 border-t border-line pt-4">
        <a
            class="admin-sidebar-web-link flex min-h-11 w-full items-center justify-center gap-2.5 rounded-2xl px-4 py-2.5 text-sm font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--admin-red)]"
            href="{{ route('home') }}"
            title="Kembali ke halaman web"
        >
            <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="9" />
                <path d="M3 12h18M12 3a14.5 14.5 0 0 1 0 18M12 3a14.5 14.5 0 0 0 0 18" />
            </svg>
            <span class="admin-sidebar-footer-label">Kembali ke Web</span>
        </a>
        <div class="admin-sidebar-actions flex items-center gap-2">
            <button
                class="admin-sidebar-theme-button grid size-11 shrink-0 place-items-center rounded-2xl focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--admin-red)]"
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
                class="admin-sidebar-collapse-button grid size-11 shrink-0 place-items-center rounded-2xl focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--admin-red)]"
                type="button"
                data-admin-sidebar-collapse
                aria-label="Ciutkan sidebar"
                aria-expanded="true"
                title="Ciutkan sidebar"
            >
                <svg class="size-5" data-collapse-icon viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16M15 12h3"/></svg>
                <svg class="size-5 hidden" data-expand-icon viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16M12 12h6M15 9l3 3-3 3"/></svg>
                <span class="sr-only">Ciutkan atau perluas sidebar</span>
            </button>
            <form class="admin-sidebar-logout-form min-w-0 flex-1" action="{{ route('logout') }}" method="POST" data-logout-confirm-form>
                @csrf
                <button class="admin-sidebar-logout flex min-h-11 w-full items-center justify-center gap-2.5 rounded-2xl px-4 py-3 text-base font-medium focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--admin-red)]" type="submit" title="Keluar">
                    <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg>
                    <span class="admin-sidebar-footer-label">Keluar</span>
                </button>
            </form>
        </div>
    </div>
</div>
