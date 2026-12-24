@props([
    'slug',
    'name',
    'tagline',
    'image',
    'alt',
    'seatLabel',
    'startingPrice',
    'rates' => [],
    'amenities' => [],
    'includes' => [],
    'excludes' => [],
    'bookingUrl' => '#',
    'busKey' => null,
    'interactiveSelect' => false,
])

@php
    $isSelectable = $interactiveSelect && is_string($busKey) && $busKey !== '';
@endphp

<article
    @class([
        'bus-rental-card group flex h-full min-w-0 flex-col rounded-2xl border border-neutral-200/80 bg-white shadow-none dark:border-white/10 dark:bg-[#18181d]',
        'cursor-pointer p-5' => $isSelectable,
        'p-5 sm:p-6' => ! $isSelectable,
    ])
    @if ($isSelectable)
        @click="selectBus('{{ $busKey }}')"
        :class="selectedBus === '{{ $busKey }}' ? 'border-rose-400 ring-1 ring-rose-200/80 dark:border-rose-400/75 dark:ring-rose-400/30' : 'border-neutral-200/80 dark:border-white/10'"
    @endif
    data-bus-card
>
    {{-- Cutout Bus Stage with Soft Rose Circular Backdrop --}}
    <div class="relative mx-auto mb-5 flex h-44 w-full items-center justify-center sm:h-48">
        <div
            class="h-36 w-36 rounded-full bg-rose-50/90 ring-1 ring-inset ring-rose-100/90 dark:bg-rose-500/12 dark:ring-rose-400/20 sm:h-40 sm:w-40"
            aria-hidden="true"
        ></div>
        <img
            class="absolute inset-0 z-10 m-auto h-full max-h-44 w-full object-contain transition-transform duration-300 ease-[cubic-bezier(0.16,1,0.3,1)] group-hover:scale-[1.03]"
            src="{{ $image }}"
            alt="{{ $alt }}"
            loading="lazy"
            decoding="async"
            data-bus-image
        >
        <div
            class="absolute inset-0 z-10 hidden flex-col items-center justify-center gap-2 text-center"
            data-bus-fallback
        >
            <svg class="size-10 text-rose-500 dark:text-rose-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M5 16V6a3 3 0 0 1 3-3h8a3 3 0 0 1 3 3v10M3 16h18M5 16v3M19 16v3M7 19h10M7 7h10v5H7z" />
            </svg>
            <span class="text-xs font-medium text-neutral-600 dark:text-zinc-400">Foto armada sedang diperbarui</span>
        </div>
    </div>

    {{-- Header, Selection Badges & Aligned Price Pill --}}
    <div class="space-y-1.5">
        <div class="flex min-h-5 items-center justify-between gap-2">
            <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-rose-600 dark:text-rose-400">{{ $tagline }}</p>
            @if ($isSelectable)
                <div class="flex shrink-0 items-center gap-1.5">
                    <span
                        x-show="result?.solusi_armada?.rekomendasi_bus === '{{ $busKey }}' || ('{{ $busKey }}' === 'executive' && result?.solusi_armada?.rekomendasi_bus === 'shd')"
                        x-cloak
                        class="inline-flex items-center rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-700 ring-1 ring-inset ring-rose-200/70 dark:bg-rose-500/15 dark:text-rose-200 dark:ring-rose-400/35"
                    >
                        Saran AI
                    </span>
                    <span
                        x-show="selectedBus === '{{ $busKey }}'"
                        x-cloak
                        class="inline-flex items-center rounded-full bg-neutral-900 px-2.5 py-0.5 text-xs font-semibold text-white dark:bg-zinc-100 dark:text-zinc-950"
                    >
                        Dipilih
                    </span>
                </div>
            @endif
        </div>

        <div class="flex flex-wrap items-baseline justify-between gap-2.5">
            <h3 class="text-lg font-semibold tracking-tight text-neutral-900 dark:text-zinc-100 sm:text-xl">{{ $name }}</h3>
            <span class="inline-flex shrink-0 items-center rounded-full bg-rose-50 px-3 py-1 text-xs font-semibold tabular-nums text-rose-700 ring-1 ring-inset ring-rose-200/70 dark:bg-rose-500/15 dark:text-rose-200 dark:ring-rose-400/35">
                Mulai {{ $startingPrice }}
            </span>
        </div>
    </div>

    {{-- Smooth Harga Sewa Accordion (0.32s, EASE_SILK) --}}
    <div class="mt-4 border-t border-neutral-200/80 pt-3 dark:border-white/10" @if ($isSelectable) @click.stop @endif>
        <button
            type="button"
            class="flex w-full cursor-pointer items-center justify-between gap-3 rounded-lg px-0 py-1.5 text-left text-sm font-semibold text-neutral-900 transition-colors duration-150 hover:text-rose-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:text-zinc-100 dark:hover:text-rose-300 dark:focus-visible:outline-rose-400"
            data-bus-accordion-toggle
            aria-expanded="false"
            aria-controls="bus-price-{{ $slug }}"
            @if ($isSelectable) @click.stop @endif
        >
            <span>Harga Sewa</span>
            <span class="flex items-center gap-2 text-xs font-medium text-neutral-600 dark:text-zinc-400">
                <span class="tabular-nums">{{ $seatLabel }}</span>
                <svg
                    class="bus-accordion-chevron size-4 text-neutral-600 dark:text-zinc-400"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <path d="m6 9 6 6 6-6" />
                </svg>
            </span>
        </button>

        <div
            id="bus-price-{{ $slug }}"
            class="overflow-hidden"
            data-bus-accordion-panel
            hidden
        >
            <div class="border-t border-neutral-100 pt-2.5 pb-1 dark:border-white/10">
                <dl class="divide-y divide-neutral-200/60 text-sm dark:divide-white/10">
                    @foreach ($rates as $rate)
                        <div class="flex items-center justify-between gap-3 py-2 first:pt-0 last:pb-0">
                            <dt class="text-neutral-600 dark:text-zinc-300">{{ $rate['label'] }}</dt>
                            <dd class="font-semibold tabular-nums text-neutral-900 dark:text-zinc-100">{{ $rate['price'] }}</dd>
                        </div>
                    @endforeach
                </dl>
                <p class="mt-2.5 text-xs leading-relaxed text-neutral-600 dark:text-zinc-400">
                    Tarif menyesuaikan rute, musim, dan titik jemput.
                </p>
            </div>
        </div>
    </div>

    {{-- 6-Item Amenity Grid (Stacked min-w-0 Cells, Zero Truncation) --}}
    <div
        @class([
            'mt-4 grid grid-cols-2 gap-x-4 gap-y-3 border-t border-neutral-200/80 pt-3.5 dark:border-white/10',
            'sm:grid-cols-3' => ! $isSelectable,
        ])
        aria-label="Fasilitas {{ $name }}"
    >
        @foreach ($amenities as $amenity)
            <div class="flex min-w-0 flex-col items-start gap-1">
                <div class="flex min-w-0 items-center gap-1.5">
                    <svg class="size-4 shrink-0 text-rose-600 dark:text-rose-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        @switch($amenity['icon'])
                            @case('seats')
                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                                <circle cx="9" cy="7" r="4" />
                                <path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
                                @break
                            @case('ac')
                                <path d="M12 2v20M2 12h20M4.93 4.93l14.14 14.14M19.07 4.93 4.93 19.07" />
                                @break
                            @case('tv')
                                <rect x="2" y="4" width="20" height="14" rx="2" />
                                <path d="M8 21h8M12 18v3" />
                                @break
                            @case('dvd')
                                <circle cx="12" cy="12" r="9" />
                                <circle cx="12" cy="12" r="2.5" />
                                @break
                            @case('karaoke')
                                <path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z" />
                                <path d="M19 10v2a7 7 0 0 1-14 0v-2M12 19v3M8 22h8" />
                                @break
                            @default
                                <path d="M13 2 3 14h9l-1 8 10-12h-9l1-8Z" />
                        @endswitch
                    </svg>
                    <span class="text-xs font-medium leading-tight text-neutral-600 dark:text-zinc-400">{{ $amenity['label'] }}</span>
                </div>
                <p @class([
                    'w-full text-xs font-semibold leading-snug text-neutral-900 dark:text-zinc-100',
                    'tabular-nums' => $amenity['icon'] === 'seats',
                ])>{{ $amenity['value'] }}</p>
            </div>
        @endforeach
    </div>

    {{-- Collapsible Include / Exclude Panels --}}
    <div class="mt-4 space-y-2.5" @if ($isSelectable) @click.stop @endif>
        <div
            id="bus-include-{{ $slug }}"
            class="overflow-hidden border-t border-neutral-200/80 dark:border-white/10"
            data-bus-info-panel="include"
            hidden
        >
            <div class="pt-3 pb-1">
                <p class="text-xs font-semibold uppercase tracking-[0.08em] text-emerald-700 dark:text-emerald-400">Sudah Termasuk (Include)</p>
                <ul class="mt-2 space-y-1.5 text-xs text-neutral-700 dark:text-zinc-300">
                    @foreach ($includes as $item)
                        <li class="flex items-start gap-2">
                            <svg class="mt-0.5 size-3.5 shrink-0 text-emerald-600 dark:text-emerald-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M16.704 5.29a1 1 0 0 1 .006 1.414l-8 8a1 1 0 0 1-1.42 0l-4-4a1 1 0 1 1 1.414-1.414L8 12.586l7.29-7.29a1 1 0 0 1 1.414-.006Z" clip-rule="evenodd" />
                            </svg>
                            <span>{{ $item }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        <div
            id="bus-exclude-{{ $slug }}"
            class="overflow-hidden border-t border-neutral-200/80 dark:border-white/10"
            data-bus-info-panel="exclude"
            hidden
        >
            <div class="pt-3 pb-1">
                <p class="text-xs font-semibold uppercase tracking-[0.08em] text-rose-700 dark:text-rose-400">Belum Termasuk (Exclude)</p>
                <ul class="mt-2 space-y-1.5 text-xs text-neutral-700 dark:text-zinc-300">
                    @foreach ($excludes as $item)
                        <li class="flex items-start gap-2">
                            <svg class="mt-0.5 size-3.5 shrink-0 text-rose-600 dark:text-rose-400" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                                <path d="M5 10h10" />
                            </svg>
                            <span>{{ $item }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>

    {{-- Bottom-Aligned Actions: Include, Exclude, Booking --}}
    <div class="mt-auto grid grid-cols-2 gap-2 pt-5" @if ($isSelectable) @click.stop @endif>
        <button
            type="button"
            class="bus-info-btn inline-flex min-h-10 w-full min-w-0 cursor-pointer items-center justify-center rounded-xl border border-neutral-200/80 bg-white px-3 py-2 text-xs font-semibold text-neutral-700 transition-colors duration-150 hover:border-rose-200 hover:bg-rose-50/60 hover:text-rose-700 active:bg-rose-100/70 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-white/14 dark:bg-[#1f1f27] dark:text-zinc-200 dark:hover:border-rose-400/45 dark:hover:bg-rose-500/15 dark:hover:text-rose-200 dark:active:bg-rose-500/25 dark:focus-visible:outline-rose-400 sm:text-sm"
            data-bus-info-toggle="include"
            aria-expanded="false"
            aria-controls="bus-include-{{ $slug }}"
            @if ($isSelectable) @click.stop @endif
        >
            Include
        </button>
        <button
            type="button"
            class="bus-info-btn inline-flex min-h-10 w-full min-w-0 cursor-pointer items-center justify-center rounded-xl border border-neutral-200/80 bg-white px-3 py-2 text-xs font-semibold text-neutral-700 transition-colors duration-150 hover:border-rose-200 hover:bg-rose-50/60 hover:text-rose-700 active:bg-rose-100/70 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:border-white/14 dark:bg-[#1f1f27] dark:text-zinc-200 dark:hover:border-rose-400/45 dark:hover:bg-rose-500/15 dark:hover:text-rose-200 dark:active:bg-rose-500/25 dark:focus-visible:outline-rose-400 sm:text-sm"
            data-bus-info-toggle="exclude"
            aria-expanded="false"
            aria-controls="bus-exclude-{{ $slug }}"
            @if ($isSelectable) @click.stop @endif
        >
            Exclude
        </button>
        @if ($isSelectable)
            <button
                type="button"
                @click.stop="bookBus('{{ $busKey }}')"
                class="col-span-2 inline-flex min-h-10 w-full min-w-0 cursor-pointer items-center justify-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white transition-colors duration-150 hover:bg-brand-hover active:bg-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:bg-red-600 dark:hover:bg-red-500 dark:active:bg-red-700 dark:focus-visible:outline-rose-400"
            >
                <span>Booking</span>
                <span aria-hidden="true">→</span>
            </button>
        @else
            <a
                href="{{ $bookingUrl }}"
                class="col-span-2 inline-flex min-h-10 w-full min-w-0 items-center justify-center gap-2 rounded-xl bg-brand px-4 py-2.5 text-sm font-semibold text-white transition-colors duration-150 hover:bg-brand-hover active:bg-brand-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:bg-red-600 dark:hover:bg-red-500 dark:active:bg-red-700 dark:focus-visible:outline-rose-400"
            >
                <span>Booking</span>
                <span aria-hidden="true">→</span>
            </a>
        @endif
    </div>
</article>
