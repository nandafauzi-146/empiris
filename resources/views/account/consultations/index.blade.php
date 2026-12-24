@extends('layouts.account')

@section('title', 'Konsultasi saya — Empirise Jalan-Jalan')
@section('meta_description', 'Lihat status dan riwayat konsultasi Anda dengan Empirise.')

@section('account-content')
    @php
        $calendarEventsData = $calendarEvents ?? [];
        $calendarTodayDate = $calendarToday ?? today()->toDateString();
        $calendarInitial = $calendarInitialMonth ?? today()->format('Y-m');
    @endphp

    <div data-account-dashboard-viewport class="account-bento-viewport flex min-h-0 flex-1 flex-col">
        <header class="mb-2.5 flex shrink-0 flex-wrap items-center justify-between gap-3">
            <div>
                <p class="account-page-eyebrow">Dashboard klien</p>
                <h1 class="mt-0.5 text-xl font-semibold leading-tight tracking-tight text-neutral-900 sm:text-2xl">Ringkasan akun Anda</h1>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <time
                    class="account-bento-date-pill hidden h-8 items-center rounded-lg border border-neutral-200/80 bg-neutral-50/80 px-3 text-xs font-medium tabular-nums text-neutral-700 sm:inline-flex"
                    datetime="{{ today()->toDateString() }}"
                >
                    {{ today()->locale('id')->translatedFormat('j F Y') }}
                </time>
                <a class="account-primary-action" href="{{ route('account.consultations.create') }}">Konsultasi baru</a>
            </div>
        </header>

        @if (session('status'))
            <p class="account-status mb-2.5 shrink-0" role="status">{{ session('status') }}</p>
        @endif

        <div class="grid grid-cols-1 gap-3 lg:min-h-0 lg:flex-1 lg:grid-cols-12 lg:grid-rows-[auto_minmax(0,1fr)]" data-bento-grid>
            {{-- Baris 1 Kiri: Ringkasan Aktivitas & 3 KPI --}}
            <section
                class="account-bento-tile flex flex-col justify-between rounded-2xl border border-neutral-200/80 bg-white p-4 shadow-none lg:col-span-8"
                aria-label="Ringkasan akun"
                data-bento-tile
            >
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-neutral-600">Aktivitas klien</p>
                            <span class="account-bento-meta-pill rounded-full border border-neutral-200/80 bg-neutral-50 px-2.5 py-0.5 text-xs font-medium tabular-nums text-neutral-700">
                                {{ $consultations->total() }} total tercatat
                            </span>
                        </div>
                        <div class="mt-1.5 flex items-baseline gap-2.5">
                            <strong class="block text-3xl font-semibold leading-none tracking-tight tabular-nums text-neutral-900" data-anim-count>{{ $activeConsultationCount }}</strong>
                            <span class="text-xs font-medium text-neutral-600">konsultasi sedang berjalan</span>
                        </div>
                    </div>

                    <div class="shrink-0 text-left sm:text-right">
                        <span class="account-bento-status-pill inline-flex items-center gap-1.5 rounded-full bg-neutral-900 px-3 py-1 text-xs font-semibold tabular-nums text-white">
                            <span class="size-1.5 rounded-full {{ $outstandingPaymentCount > 0 ? 'bg-[var(--color-brand)]' : 'bg-white/70' }}" aria-hidden="true"></span>
                            {{ $outstandingPaymentCount > 0 ? $outstandingPaymentCount.' termin belum bayar' : 'Tidak ada tunggakan' }}
                        </span>
                        <p class="mt-1 text-xs text-neutral-600">
                            <span class="tabular-nums font-medium">{{ $activeProjectCount }}</span> proyek aktif saat ini
                        </p>
                    </div>
                </div>

                <div class="account-bento-kpi-grid mt-3 grid grid-cols-1 gap-2.5 border-t border-neutral-200/75 pt-3 sm:grid-cols-3">
                    <article class="account-bento-subtile group flex flex-col justify-between gap-2 rounded-xl border border-neutral-200/80 bg-neutral-50/60 p-3 transition-colors duration-150">
                        <div class="flex items-start justify-between gap-2">
                            <p class="text-xs font-medium text-neutral-600">Konsultasi aktif</p>
                            <strong class="text-2xl font-semibold leading-none tracking-tight tabular-nums text-neutral-900" data-anim-count>{{ $activeConsultationCount }}</strong>
                        </div>
                        <a class="account-bento-sublink inline-flex items-center gap-1 text-xs font-semibold" href="#daftar-konsultasi">
                            Lihat konsultasi <span aria-hidden="true">→</span>
                        </a>
                    </article>

                    <article class="account-bento-subtile group flex flex-col justify-between gap-2 rounded-xl border border-neutral-200/80 bg-neutral-50/60 p-3 transition-colors duration-150">
                        <div class="flex items-start justify-between gap-2">
                            <p class="text-xs font-medium text-neutral-600">Proyek aktif</p>
                            <strong class="text-2xl font-semibold leading-none tracking-tight tabular-nums text-neutral-900" data-anim-count>{{ $activeProjectCount }}</strong>
                        </div>
                        <a class="account-bento-sublink inline-flex items-center gap-1 text-xs font-semibold" href="{{ route('account.projects.index') }}">
                            Buka proyek <span aria-hidden="true">→</span>
                        </a>
                    </article>

                    <article class="account-bento-subtile group flex flex-col justify-between gap-2 rounded-xl border border-neutral-200/80 bg-neutral-50/60 p-3 transition-colors duration-150">
                        <div class="flex items-start justify-between gap-2">
                            <p class="text-xs font-medium text-neutral-600">Termin belum bayar</p>
                            <strong class="text-2xl font-semibold leading-none tracking-tight tabular-nums text-neutral-900" data-anim-count>{{ $outstandingPaymentCount }}</strong>
                        </div>
                        <a class="account-bento-sublink inline-flex items-center gap-1 text-xs font-semibold" href="{{ route('account.projects.index') }}">
                            Lihat pembayaran <span aria-hidden="true">→</span>
                        </a>
                    </article>
                </div>
            </section>

            {{-- Baris 1 Kanan: Kalender Kegiatan Klien --}}
            <section
                class="account-bento-tile account-bento-dark-tile relative flex flex-col justify-between overflow-hidden rounded-2xl border p-3.5 shadow-none lg:col-span-4"
                aria-labelledby="client-activity-calendar-title"
                x-data="adminActivityCalendar(@js($calendarTodayDate), @js($calendarInitial))"
                data-bento-tile
                data-calendar-card
            >
                <span class="admin-cal-spread-layer" data-calendar-spread aria-hidden="true"></span>
                <script type="application/json" data-calendar-events-json>@json($calendarEventsData)</script>

                <div class="admin-cal-content relative z-10 flex h-full flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <h2 id="client-activity-calendar-title" class="admin-cal-title text-sm font-semibold tracking-tight sm:text-base">Kalender Kegiatan</h2>
                            <div class="flex items-center gap-1">
                                <button
                                    type="button"
                                    @click="prevMonth()"
                                    class="admin-cal-nav-btn grid size-6 place-items-center rounded-md"
                                    aria-label="Bulan sebelumnya"
                                >
                                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="m15 18-6-6 6-6" />
                                    </svg>
                                </button>
                                <span class="admin-cal-month min-w-[96px] text-center text-xs font-medium tabular-nums sm:text-sm" x-text="monthLabel"></span>
                                <button
                                    type="button"
                                    @click="nextMonth()"
                                    class="admin-cal-nav-btn grid size-6 place-items-center rounded-md"
                                    aria-label="Bulan berikutnya"
                                >
                                    <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="m9 18 6-6-6-6" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div class="admin-cal-weekdays mt-1.5 grid grid-cols-7 text-center text-[11px] font-medium" aria-hidden="true">
                            <span>S</span>
                            <span>S</span>
                            <span>R</span>
                            <span>K</span>
                            <span>J</span>
                            <span>S</span>
                            <span>M</span>
                        </div>

                        <div class="mt-0.5 grid grid-cols-7 justify-items-center gap-y-0">
                            <template x-for="(cell, index) in cells" :key="cell ? cell.iso : 'empty-' + index">
                                <div class="flex h-6 w-6 items-center justify-center sm:h-[26px] sm:w-[26px]">
                                    <button
                                        x-show="cell !== null"
                                        type="button"
                                        @click="cell && selectDate(cell.iso)"
                                        class="admin-cal-day relative grid h-6 w-6 place-items-center rounded-full text-xs font-medium tabular-nums sm:h-[26px] sm:w-[26px] sm:text-[13px]"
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
                                            class="admin-cal-cell-dot absolute bottom-0.5 size-1 rounded-full"
                                            :class="cell && cell.tone === 'rose' ? 'is-rose' : (cell && cell.tone === 'amber' ? 'is-amber' : 'is-neutral')"
                                            aria-hidden="true"
                                        ></span>
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="mt-1.5 space-y-1">
                        <div class="admin-cal-legend flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px]">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="admin-cal-legend-dot is-selected size-1.5 rounded-full" aria-hidden="true"></span>
                                Dipilih
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="admin-cal-legend-dot is-rose size-1.5 rounded-full" aria-hidden="true"></span>
                                Proyek/termin
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="admin-cal-legend-dot is-amber size-1.5 rounded-full" aria-hidden="true"></span>
                                Terjadwal
                            </span>
                        </div>

                        <div class="admin-cal-footer flex min-h-[24px] items-center justify-between gap-2 pt-1.5 text-xs leading-snug">
                            <template x-if="selectedEvents.length > 0">
                                <a
                                    :href="selectedEvents[0].url"
                                    class="admin-cal-footer-link flex min-w-0 flex-1 items-center justify-between gap-2 transition-colors duration-150"
                                >
                                    <span class="truncate">
                                        <span class="admin-cal-footer-accent font-medium tabular-nums" x-text="selectedDateLabel + ':'"></span>
                                        <span class="ml-1" x-text="selectedEvents[0].title"></span>
                                    </span>
                                    <span
                                        x-show="selectedEvents.length > 1"
                                        class="admin-cal-footer-count shrink-0 rounded-md px-1.5 py-0.5 text-[11px] font-medium tabular-nums"
                                        x-text="'+' + (selectedEvents.length - 1)"
                                    ></span>
                                </a>
                            </template>
                            <template x-if="selectedEvents.length === 0">
                                <p class="admin-cal-footer-empty truncate">
                                    <span class="admin-cal-footer-date font-medium tabular-nums" x-text="selectedDateLabel + ':'"></span>
                                    Tidak ada agenda pada tanggal ini
                                </p>
                            </template>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Baris 2 Kiri: Daftar Konsultasi Saya --}}
            <section
                id="daftar-konsultasi"
                class="account-bento-tile flex min-h-0 flex-col overflow-hidden rounded-2xl border border-neutral-200/80 bg-white p-4 shadow-none lg:col-span-8"
                aria-labelledby="consultation-list-title"
                data-bento-tile
            >
                <div class="account-bento-list-header flex shrink-0 flex-wrap items-center justify-between gap-3 border-b border-neutral-200/75 pb-2.5">
                    <div class="flex items-center gap-2.5">
                        <h2 id="consultation-list-title" class="text-base font-semibold tracking-tight text-neutral-900">Konsultasi saya</h2>
                        <span class="account-bento-meta-pill inline-flex h-6 min-w-6 items-center justify-center rounded-full border border-neutral-200/80 bg-neutral-50 px-2 text-xs font-semibold tabular-nums text-neutral-700">
                            {{ $consultations->total() }}
                        </span>
                    </div>

                    @if ($consultations->isNotEmpty())
                        <span class="text-xs tabular-nums text-neutral-600">
                            Menampilkan {{ $consultations->count() }} dari {{ $consultations->total() }}
                        </span>
                    @endif
                </div>

                @if ($consultations->isEmpty())
                    <div class="account-empty-state">
                        <h2>Belum ada konsultasi.</h2>
                        <p>Mulai dengan menceritakan rencana kegiatan Anda kepada tim Empirise.</p>
                        <a class="account-primary-action" href="{{ route('account.consultations.create') }}">Mulai konsultasi</a>
                    </div>
                @else
                    <div class="account-bento-scroll-body account-bento-consultation-list min-h-0 flex-1 overflow-y-auto divide-y divide-neutral-200/75">
                        @foreach ($consultations as $consultation)
                            @php
                                $isCancelled = $consultation->status->isCancelled();
                            @endphp
                            <article @class(['account-bento-consultation-row group relative flex flex-col gap-3 py-2.5 transition-colors duration-150 sm:flex-row sm:items-center sm:justify-between', 'is-cancelled' => $isCancelled])>
                                <a class="account-consultation-card-link" href="{{ route('account.consultations.show', $consultation) }}">
                                    <div class="account-consultation-card-copy">
                                        <p class="account-consultation-reference font-mono tabular-nums">
                                            {{ $consultation->nomor_konsultasi }}
                                            <span aria-hidden="true">/</span>
                                            <time datetime="{{ $consultation->created_at->toDateString() }}">
                                                {{ $consultation->created_at->locale('id')->translatedFormat('j M Y') }}
                                            </time>
                                        </p>
                                        <h3 class="account-bento-row-title">{{ $consultation->layanan }}</h3>
                                        <p class="account-consultation-summary">
                                            @if ($consultation->durasi_hari)
                                                {{ $consultation->durasi_hari }} hari
                                            @else
                                                Durasi belum ditentukan
                                            @endif
                                            <span aria-hidden="true">,</span>
                                            {{ $consultation->tujuan ?: 'Tujuan belum ditentukan' }}
                                        </p>
                                        @if ($consultation->layanan === 'Rental Armada')
                                            <p class="account-consultation-summary">
                                                {{ $consultation->jenis_kendaraan ?: 'Jenis kendaraan belum ditentukan' }}
                                                <span aria-hidden="true">·</span>
                                                Penjemputan: {{ $consultation->lokasi_jemput ?: 'Belum ditentukan' }}
                                            </p>
                                        @endif
                                    </div>
                                </a>

                                <div class="account-consultation-card-actions shrink-0">
                                    <x-consultation-status-badge :status="$consultation->status" />
                                    @if ($isCancelled)
                                        <a
                                            class="account-reconsult-btn"
                                            href="{{ route('account.consultations.create', ['ulangi' => $consultation->getKey()]) }}"
                                        >
                                            Konsultasi ulang
                                        </a>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>

                    @if ($consultations->hasPages())
                        <div class="account-bento-pagination mt-2 shrink-0 border-t border-neutral-200/75 pt-2">
                            {{ $consultations->links() }}
                        </div>
                    @endif
                @endif
            </section>

            {{-- Baris 2 Kanan: Panduan Alur & Akses Proyek --}}
            <section
                class="account-bento-tile flex min-h-0 flex-col justify-between overflow-hidden rounded-2xl border border-neutral-200/80 bg-white p-3.5 shadow-none lg:col-span-4"
                aria-labelledby="account-workflow-title"
                data-bento-tile
            >
                <div class="min-h-0">
                    <div class="flex items-center justify-between gap-2">
                        <h2 id="account-workflow-title" class="text-sm font-semibold tracking-tight text-neutral-900">Alur layanan Anda</h2>
                        <span class="account-bento-meta-pill rounded-full border border-neutral-200/80 bg-neutral-50 px-2 py-0.5 text-xs font-medium tabular-nums text-neutral-600">
                            3 tahap
                        </span>
                    </div>

                    <ol class="mt-2 space-y-1.5">
                        <li class="account-bento-step-row flex items-center gap-2.5 rounded-xl border border-neutral-200/80 bg-neutral-50/50 px-2.5 py-2">
                            <span class="account-bento-step-num grid size-5 shrink-0 place-items-center rounded-md bg-neutral-900 text-[11px] font-semibold tabular-nums text-white">01</span>
                            <p class="truncate text-xs font-medium text-neutral-900">Diskusi kebutuhan &amp; rute</p>
                        </li>
                        <li class="account-bento-step-row flex items-center gap-2.5 rounded-xl border border-neutral-200/80 bg-neutral-50/50 px-2.5 py-2">
                            <span class="account-bento-step-num grid size-5 shrink-0 place-items-center rounded-md bg-neutral-900 text-[11px] font-semibold tabular-nums text-white">02</span>
                            <p class="truncate text-xs font-medium text-neutral-900">Penawaran &amp; jadwal chat</p>
                        </li>
                        <li class="account-bento-step-row flex items-center gap-2.5 rounded-xl border border-neutral-200/80 bg-neutral-50/50 px-2.5 py-2">
                            <span class="account-bento-step-num grid size-5 shrink-0 place-items-center rounded-md bg-neutral-900 text-[11px] font-semibold tabular-nums text-white">03</span>
                            <p class="truncate text-xs font-medium text-neutral-900">Proyek berjalan &amp; termin</p>
                        </li>
                    </ol>
                </div>

                <div class="account-bento-workflow-footer mt-2.5 flex shrink-0 items-center gap-2 border-t border-neutral-200/75 pt-2.5">
                    <a
                        href="{{ route('account.projects.index') }}"
                        class="account-bento-secondary-btn inline-flex min-h-8 flex-1 items-center justify-center rounded-xl border border-neutral-200/80 bg-white px-3 py-1.5 text-xs font-semibold text-neutral-900 transition-colors duration-150 hover:bg-neutral-50"
                    >
                        Proyek &amp; Pembayaran
                    </a>
                    <a
                        href="{{ route('account.profile.edit') }}"
                        class="account-bento-secondary-btn inline-flex min-h-8 items-center justify-center rounded-xl border border-neutral-200/80 bg-white px-3 py-1.5 text-xs font-medium text-neutral-700 transition-colors duration-150 hover:bg-neutral-50"
                    >
                        Profil
                    </a>
                </div>
            </section>
        </div>
    </div>
@endsection
