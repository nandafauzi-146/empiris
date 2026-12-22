@extends('layouts.admin')

@section('title', 'Dashboard admin — Empirise Jalan-Jalan')
@section('meta_description', 'Ringkasan konsultasi, penawaran, proyek, dan pembayaran Empirise.')

@section('content')
    <div data-admin-dashboard-viewport class="flex min-h-0 flex-1 flex-col">
        <header class="mb-3 flex shrink-0 flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-rose-600">PANEL ADMIN</p>
                <h1 class="mt-1 text-2xl font-semibold leading-tight tracking-tight text-neutral-900">Dashboard</h1>
                <p class="mt-0.5 text-xs text-neutral-500">Ringkasan operasional konsultasi, jadwal kegiatan, dan Chatbot AI Empirise.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($needsResponseCount > 0)
                    <a
                        href="{{ route('admin.consultations.index', ['perlu_ditanggapi' => 1]) }}"
                        class="inline-flex items-center gap-2 rounded-full border border-rose-200/80 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 transition-colors duration-200 hover:bg-rose-100/80"
                    >
                        <span class="size-1.5 rounded-full bg-rose-600" aria-hidden="true"></span>
                        <span class="tabular-nums">{{ $needsResponseCount }} perlu ditanggapi</span>
                        <span aria-hidden="true">→</span>
                    </a>
                @endif
                <time
                    class="hidden rounded-full border border-neutral-200/80 bg-neutral-50/80 px-3 py-1.5 text-xs font-medium tabular-nums text-neutral-600 sm:inline-flex"
                    datetime="{{ today()->toDateString() }}"
                >
                    {{ today()->locale('id')->translatedFormat('j F Y') }}
                </time>
            </div>
        </header>

        <div class="grid grid-cols-1 gap-4 lg:min-h-0 lg:flex-1 lg:grid-cols-12 lg:grid-rows-[auto_minmax(0,1fr)]" data-bento-grid>
            {{-- Row 1 Left: Hero KPI + smooth area sparkline & 3 flat monochrome metrics --}}
            <section
                class="admin-bento-tile flex flex-col justify-between rounded-2xl border border-neutral-200/80 bg-white p-4 shadow-none sm:p-5 lg:col-span-8"
                aria-labelledby="hero-metric-title"
                data-bento-tile
            >
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <p id="hero-metric-title" class="text-[11px] font-semibold uppercase tracking-[0.12em] text-neutral-500">Total Konsultasi</p>
                            <span class="rounded-full border border-neutral-200/80 bg-neutral-50 px-2 py-0.5 text-[11px] font-medium tabular-nums text-neutral-600">
                                +{{ $weeklyConsultationCount }} / 7 hr
                            </span>
                        </div>
                        <strong class="mt-1.5 block text-3xl font-semibold leading-none tracking-tight tabular-nums text-neutral-900" data-anim-count>{{ $totalConsultationCount }}</strong>
                        <p class="mt-1.5 text-xs text-neutral-500">
                            <span class="font-medium tabular-nums text-neutral-700">{{ $activeConsultationCount }}</span> aktif
                            <span class="mx-1 text-neutral-300" aria-hidden="true">·</span>
                            <span class="font-medium tabular-nums {{ $needsResponseCount > 0 ? 'text-rose-600' : 'text-neutral-700' }}">{{ $needsResponseCount }}</span> perlu balas
                        </p>
                    </div>

                    <div class="shrink-0 text-right">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-neutral-900 px-3 py-1.5 text-xs font-semibold tabular-nums text-white">
                            @if ($activeProjectValue > 0)
                                Rp {{ number_format($activeProjectValue, 0, ',', '.') }}
                            @else
                                {{ $activeProjectCount }} proyek aktif
                            @endif
                        </span>
                        <p class="mt-1 text-[11px] text-neutral-500">
                            {{ $activeProjectValue > 0 ? 'Nilai proyek aktif' : 'Belum ada nilai aktif' }}
                        </p>
                    </div>
                </div>

                <div class="mt-3">
                    <div class="relative h-16 w-full">
                        <svg
                            viewBox="0 0 360 76"
                            class="h-full w-full overflow-visible"
                            preserveAspectRatio="none"
                            role="img"
                            aria-label="Tren konsultasi 7 hari terakhir, puncak {{ $sparklinePeakCount }} pada {{ $sparklinePeakLabel }}"
                        >
                            <defs>
                                <linearGradient id="emp-rose-area-fill" x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="0%" stop-color="#e11d48" stop-opacity="0.16" />
                                    <stop offset="100%" stop-color="#e11d48" stop-opacity="0" />
                                </linearGradient>
                            </defs>
                            <line x1="10" y1="66" x2="350" y2="66" stroke="#e5e5e5" stroke-width="1" />
                            <line
                                x1="{{ $sparklinePeakX }}"
                                y1="{{ $sparklinePeakY }}"
                                x2="{{ $sparklinePeakX }}"
                                y2="66"
                                stroke="#fb7185"
                                stroke-width="1"
                                stroke-dasharray="2.5 2.5"
                                opacity="0.7"
                            />
                            <path d="{{ $sparklineAreaPath }}" fill="url(#emp-rose-area-fill)" />
                            <path
                                d="{{ $sparklineLinePath }}"
                                fill="none"
                                stroke="#e11d48"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />
                            <circle cx="{{ $sparklinePeakX }}" cy="{{ $sparklinePeakY }}" r="5.5" fill="#e11d48" fill-opacity="0.15" />
                            <circle cx="{{ $sparklinePeakX }}" cy="{{ $sparklinePeakY }}" r="3" fill="#e11d48" stroke="#ffffff" stroke-width="1.5" />
                        </svg>
                    </div>

                    <div class="mt-1 grid grid-cols-7 gap-1 px-1 text-center text-[11px] font-medium tabular-nums text-neutral-500">
                        @foreach ($sparklineDays as $day)
                            <span title="{{ $day['dateLabel'] }}: {{ $day['count'] }} konsultasi">{{ $day['label'] }}</span>
                        @endforeach
                    </div>
                </div>

                <div class="mt-3 grid grid-cols-1 gap-2.5 border-t border-neutral-200/75 pt-3 sm:grid-cols-3">
                    <a
                        href="{{ route('admin.consultations.index', ['status' => \App\Enums\KonsultasiStatus::Baru->value]) }}"
                        class="group flex items-center justify-between gap-2 rounded-xl border border-neutral-200/80 bg-white px-3.5 py-2.5 transition-colors duration-200 hover:border-neutral-300"
                    >
                        <div class="min-w-0">
                            <p class="truncate text-[11px] font-medium text-neutral-500">Konsultasi baru</p>
                            <p class="mt-0.5 text-[11px] {{ $needsResponseCount > 0 ? 'font-medium text-rose-600' : 'text-neutral-500' }}">
                                Perlu balas: <span class="tabular-nums">{{ $needsResponseCount }}</span>
                            </p>
                        </div>
                        <strong class="shrink-0 text-2xl font-semibold leading-none tracking-tight tabular-nums text-neutral-900" data-anim-count>{{ $newConsultationCount }}</strong>
                    </a>

                    <a
                        href="{{ route('admin.consultations.index', ['status' => \App\Enums\KonsultasiStatus::Penawaran->value]) }}"
                        class="group flex items-center justify-between gap-2 rounded-xl border border-neutral-200/80 bg-white px-3.5 py-2.5 transition-colors duration-200 hover:border-neutral-300"
                    >
                        <div class="min-w-0">
                            <p class="truncate text-[11px] font-medium text-neutral-500">Penawaran menunggu</p>
                            <p class="mt-0.5 text-[11px] text-neutral-500">
                                Aktif: <span class="tabular-nums text-neutral-700">{{ $activeConsultationCount }}</span>
                            </p>
                        </div>
                        <strong class="shrink-0 text-2xl font-semibold leading-none tracking-tight tabular-nums text-neutral-900" data-anim-count>{{ $pendingOfferCount }}</strong>
                    </a>

                    <a
                        href="{{ route('admin.projects.index') }}"
                        class="group flex items-center justify-between gap-2 rounded-xl border border-neutral-200/80 bg-white px-3.5 py-2.5 transition-colors duration-200 hover:border-neutral-300"
                    >
                        <div class="min-w-0">
                            <p class="truncate text-[11px] font-medium text-neutral-500">Proyek berjalan</p>
                            <p class="mt-0.5 text-[11px] {{ $overduePaymentCount > 0 ? 'font-medium text-rose-600' : 'text-neutral-500' }}">
                                Jatuh tempo: <span class="tabular-nums">{{ $overduePaymentCount }}</span>
                            </p>
                        </div>
                        <strong class="shrink-0 text-2xl font-semibold leading-none tracking-tight tabular-nums text-neutral-900" data-anim-count>{{ $runningProjectCount }}</strong>
                    </a>
                </div>
            </section>

            {{-- Row 1 Right: Dark bg-neutral-950 Kalender Kegiatan --}}
            <section
                class="admin-bento-tile admin-bento-dark-tile relative flex flex-col justify-between rounded-2xl border border-neutral-800 bg-neutral-900 p-4 text-neutral-100 shadow-none lg:col-span-4"
                aria-labelledby="activity-calendar-title"
                x-data="adminActivityCalendar(@js($calendarToday), @js($calendarInitialMonth))"
                data-bento-tile
            >
                <script type="application/json" data-calendar-events-json>@json($calendarEvents)</script>

                <div>
                    <div class="flex items-center justify-between gap-2">
                        <h2 id="activity-calendar-title" class="text-sm font-semibold tracking-tight text-white">Kalender Kegiatan</h2>
                        <div class="flex items-center gap-1">
                            <button
                                type="button"
                                @click="prevMonth()"
                                class="admin-cal-nav-btn grid size-6 place-items-center rounded-full text-sm leading-none"
                                aria-label="Bulan sebelumnya"
                            >
                                ‹
                            </button>
                            <span class="min-w-[88px] text-center text-[11px] font-medium tabular-nums text-neutral-300" x-text="monthLabel"></span>
                            <button
                                type="button"
                                @click="nextMonth()"
                                class="admin-cal-nav-btn grid size-6 place-items-center rounded-full text-sm leading-none"
                                aria-label="Bulan berikutnya"
                            >
                                ›
                            </button>
                        </div>
                    </div>

                    <div class="mt-2 grid grid-cols-7 text-center text-[10px] font-medium text-neutral-500" aria-hidden="true">
                        <span>S</span>
                        <span>S</span>
                        <span>R</span>
                        <span>K</span>
                        <span>J</span>
                        <span>S</span>
                        <span>M</span>
                    </div>

                    <div class="mt-1 grid grid-cols-7 justify-items-center gap-y-0.5">
                        <template x-for="(cell, index) in cells" :key="cell ? cell.iso : 'empty-' + index">
                            <div class="flex h-6 w-6 items-center justify-center">
                                <button
                                    x-show="cell !== null"
                                    type="button"
                                    @click="cell && selectDate(cell.iso)"
                                    class="admin-cal-day relative grid h-6 w-6 place-items-center rounded-full text-[11px] tabular-nums"
                                    :class="{
                                        'is-selected': cell && cell.iso === selectedDate,
                                        'is-today': cell && cell.isToday && cell.iso !== selectedDate,
                                        'is-event': cell && cell.hasEvents && cell.iso !== selectedDate,
                                    }"
                                    :aria-label="cell ? cell.iso + (cell.count ? ' (' + cell.count + ' kegiatan)' : '') : ''"
                                    :aria-pressed="cell && cell.iso === selectedDate ? 'true' : 'false'"
                                >
                                    <span x-text="cell ? cell.day : ''"></span>
                                    <span
                                        x-show="cell && cell.hasEvents && cell.iso !== selectedDate"
                                        class="absolute bottom-0.5 size-1 rounded-full"
                                        :class="cell && cell.tone === 'rose' ? 'bg-rose-400' : (cell && cell.tone === 'amber' ? 'bg-amber-400' : 'bg-neutral-500')"
                                        aria-hidden="true"
                                    ></span>
                                </button>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="mt-2.5 space-y-1.5">
                    <div class="flex flex-wrap items-center gap-3 text-[10px] text-neutral-400">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="size-2 rounded-full bg-red-600" aria-hidden="true"></span>
                            Dipilih
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="size-1.5 rounded-full bg-rose-400" aria-hidden="true"></span>
                            Proyek/termin
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="size-1.5 rounded-full bg-amber-400" aria-hidden="true"></span>
                            Terjadwal
                        </span>
                    </div>

                    <div class="flex min-h-[28px] items-center justify-between gap-2 border-t border-white/10 pt-2 text-[11px]">
                        <template x-if="selectedEvents.length > 0">
                            <a
                                :href="selectedEvents[0].url"
                                class="flex min-w-0 flex-1 items-center justify-between gap-2 text-neutral-200 transition-colors duration-200 hover:text-white"
                            >
                                <span class="truncate">
                                    <span class="font-medium text-rose-400 tabular-nums" x-text="selectedDateLabel + ':'"></span>
                                    <span class="ml-1" x-text="selectedEvents[0].title"></span>
                                </span>
                                <span
                                    x-show="selectedEvents.length > 1"
                                    class="shrink-0 rounded-full bg-white/10 px-1.5 py-0.5 text-[10px] font-medium tabular-nums text-neutral-300"
                                    x-text="'+' + (selectedEvents.length - 1)"
                                ></span>
                            </a>
                        </template>
                        <template x-if="selectedEvents.length === 0">
                            <p class="truncate text-neutral-500">
                                <span class="tabular-nums text-neutral-400" x-text="selectedDateLabel + ':'"></span>
                                Tidak ada agenda pada tanggal ini
                            </p>
                        </template>
                    </div>
                </div>
            </section>

            {{-- Row 2 Left: Clean Konsultasi terbaru table --}}
            <section
                class="admin-bento-tile flex min-h-0 flex-col overflow-hidden rounded-2xl border border-neutral-200/80 bg-white p-4 shadow-none lg:col-span-8"
                aria-labelledby="recent-consultations-title"
                data-bento-tile
            >
                <div class="flex shrink-0 flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <h2 id="recent-consultations-title" class="text-base font-semibold tracking-tight text-neutral-900">Konsultasi terbaru</h2>
                        <span class="inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-neutral-100 px-1.5 text-[11px] font-semibold tabular-nums text-neutral-600">
                            {{ $recentConsultations->count() }}
                        </span>
                    </div>
                    <a
                        class="shrink-0 text-xs font-semibold text-rose-600 transition-colors duration-200 hover:text-rose-700 hover:underline"
                        href="{{ route('admin.consultations.index') }}"
                    >
                        Semua konsultasi →
                    </a>
                </div>

                <div class="admin-bento-table mt-2.5 min-h-0 flex-1 overflow-x-auto overflow-y-auto">
                    <table class="w-full min-w-[580px] border-collapse text-left">
                        <thead>
                            <tr class="text-[11px] font-semibold uppercase tracking-[0.06em] text-neutral-500">
                                <th class="pb-2 pr-4">Klien</th>
                                <th class="px-3 pb-2">Layanan</th>
                                <th class="px-3 pb-2">Status</th>
                                <th class="px-3 pb-2">Diperbarui</th>
                                <th class="pb-2 pl-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentConsultations as $consultation)
                                @php
                                    $words = preg_split('/\s+/', trim((string) $consultation->nama)) ?: [];
                                    $initials = collect($words)->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') ?: 'KL';
                                    $consultationBadgeClass = match ($consultation->status) {
                                        \App\Enums\KonsultasiStatus::Baru => 'bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-200/70',
                                        \App\Enums\KonsultasiStatus::Batal => 'bg-neutral-100 text-neutral-600',
                                        default => 'bg-white text-neutral-700 ring-1 ring-inset ring-neutral-200/80',
                                    };
                                @endphp
                                <tr class="group transition-colors duration-200 hover:bg-neutral-50/75">
                                    <td class="py-2.5 pr-4">
                                        <div class="flex items-center gap-2.5">
                                            <span class="grid size-8 shrink-0 place-items-center rounded-xl bg-neutral-900 text-[11px] font-semibold text-white" aria-hidden="true">
                                                {{ $initials }}
                                            </span>
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-medium leading-tight text-neutral-900">{{ $consultation->nama }}</p>
                                                <p class="mt-0.5 font-mono text-xs tracking-normal text-neutral-500">{{ $consultation->nomor_konsultasi }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-3 py-2.5 text-sm text-neutral-600">
                                        {{ $consultation->layanan }}
                                    </td>
                                    <td class="px-3 py-2.5">
                                        <span class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium {{ $consultationBadgeClass }}">
                                            <span class="size-1.5 rounded-full bg-current opacity-80" aria-hidden="true"></span>
                                            {{ $consultation->status->label() }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-2.5 text-xs tabular-nums text-neutral-500">
                                        {{ $consultation->updated_at?->locale('id')->translatedFormat('j M Y') }}
                                    </td>
                                    <td class="whitespace-nowrap py-2.5 pl-3 text-right">
                                        <a
                                            href="{{ route('admin.consultations.show', $consultation) }}"
                                            class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-semibold text-rose-600 transition-colors duration-200 hover:bg-rose-50 hover:text-rose-700"
                                        >
                                            Buka <span aria-hidden="true">→</span>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-8 text-center text-sm text-neutral-500">
                                        Belum ada konsultasi terbaru.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Row 2 Right: Clean light Chatbot AI card --}}
            <section
                class="admin-bento-tile flex min-h-0 flex-col justify-between self-start overflow-hidden rounded-2xl border border-neutral-200/80 bg-white p-3.5 shadow-none lg:col-span-4"
                aria-labelledby="chatbot-status-title"
                data-bento-tile
            >
                <div>
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <span class="grid size-8 shrink-0 place-items-center rounded-lg border border-neutral-200/80 bg-neutral-50 text-neutral-700" aria-hidden="true">
                                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="4" y="6" width="16" height="12" rx="3" />
                                    <path d="M9 10h.01M15 10h.01M9 14h6M12 6V3" />
                                </svg>
                            </span>
                            <div>
                                <h2 id="chatbot-status-title" class="text-sm font-semibold leading-tight tracking-tight text-neutral-900">Chatbot AI</h2>
                            </div>
                        </div>
                        <span class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-neutral-200/80 bg-neutral-50 px-2.5 py-1 text-[11px] font-medium text-neutral-700">
                            <span class="size-1.5 rounded-full {{ $chatbotReady ? 'bg-neutral-900' : 'bg-neutral-400' }}" aria-hidden="true"></span>
                            {{ $chatbotReady ? 'Aktif' : 'Belum siap' }}
                        </span>
                    </div>

                    <div class="mt-2.5 grid grid-cols-4 gap-1.5">
                        @foreach ([['Basis', $chatbotFaqCount, 'Basis pengetahuan'], ['Log', $chatbotLogCount, 'Log chatbot'], ['Rekom.', $recommendationLogCount, 'Rekomendasi AI'], ['Aktif', $activeConsultationCount, 'Konsultasi aktif']] as [$metricLabel, $metricValue, $metricTitle])
                            <div class="min-w-0 rounded-lg border border-neutral-200/80 bg-neutral-50/50 px-2 py-1.5" title="{{ $metricTitle }}">
                                <p class="truncate text-[10px] font-medium text-neutral-500">{{ $metricLabel }}</p>
                                <strong class="mt-0.5 block text-base font-semibold leading-none tabular-nums text-neutral-900" data-anim-count>{{ $metricValue }}</strong>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="mt-2.5 flex items-center gap-2 border-t border-neutral-200/75 pt-2.5">
                    <a
                        href="{{ route('admin.chatbot.index') }}"
                        class="inline-flex min-h-8 flex-1 items-center justify-center rounded-full bg-rose-600 px-3 py-1.5 text-xs font-semibold text-white transition-colors duration-200 hover:bg-rose-700"
                    >
                        Kelola Chatbot AI →
                    </a>
                    <a
                        href="{{ route('admin.reports.index') }}"
                        class="inline-flex min-h-8 items-center justify-center rounded-full border border-neutral-200/80 bg-white px-3 py-1.5 text-xs font-medium text-neutral-700 transition-colors duration-200 hover:bg-neutral-50 hover:text-neutral-900"
                    >
                        Laporan
                    </a>
                </div>
            </section>
        </div>
    </div>
@endsection
