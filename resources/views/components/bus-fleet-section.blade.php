@php
    $busFleet = \App\Support\BusFleetCatalog::all();
    $capacityFilters = \App\Support\BusFleetCatalog::capacityFilters();
@endphp

<section
    class="content-section page-shell"
    aria-labelledby="bus-fleet-heading"
    x-data="{ capacityFilter: 'all' }"
>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-rose-600 dark:text-rose-400">PILIHAN ARMADA</p>
            <h2 id="bus-fleet-heading" class="mt-2 text-2xl font-semibold tracking-tight text-neutral-900 dark:text-zinc-100 sm:text-3xl">
                Custom Bus Pariwisata
            </h2>
            <p class="mt-2 max-w-2xl text-sm leading-relaxed text-neutral-600 dark:text-zinc-400">
                Bandingkan kapasitas, estimasi harga sewa, fasilitas kabin, serta rincian Include dan Exclude sebelum menjadwalkan armada Anda.
            </p>
        </div>

        <div class="flex flex-wrap gap-2" role="group" aria-label="Filter kapasitas armada">
            @foreach ($capacityFilters as $filter)
                <button
                    type="button"
                    @click="capacityFilter = '{{ $filter['key'] }}'"
                    :class="capacityFilter === '{{ $filter['key'] }}'
                        ? 'border-brand bg-brand text-white dark:border-red-500 dark:bg-red-600 dark:text-white'
                        : 'border-neutral-200/80 bg-white text-neutral-700 hover:border-rose-200 hover:bg-rose-50/50 hover:text-rose-700 active:bg-rose-100/70 dark:border-white/14 dark:bg-[#1c1c23] dark:text-zinc-200 dark:hover:border-rose-400/45 dark:hover:bg-rose-500/15 dark:hover:text-rose-200 dark:active:bg-rose-500/25'"
                    class="inline-flex min-h-9 cursor-pointer items-center rounded-full border px-3.5 py-1.5 text-xs font-semibold tabular-nums shadow-none transition-colors duration-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand dark:focus-visible:outline-rose-400"
                >
                    {{ $filter['label'] }}
                </button>
            @endforeach
        </div>
    </div>

    <div class="grid grid-cols-1 items-stretch gap-6 lg:grid-cols-2">
        @foreach ($busFleet as $bus)
            <div
                class="h-full"
                x-show="capacityFilter === 'all' || capacityFilter === '{{ $bus['category'] }}'"
                x-transition:enter="transition duration-250 ease-[cubic-bezier(0.16,1,0.3,1)]"
                x-transition:enter-start="opacity-0 scale-[0.98]"
                x-transition:enter-end="opacity-100 scale-100"
            >
                <x-bus-rental-card
                    :slug="$bus['slug']"
                    :name="$bus['name']"
                    :tagline="$bus['tagline']"
                    :image="$bus['image']"
                    :alt="$bus['alt']"
                    :seat-label="$bus['seatLabel']"
                    :starting-price="$bus['startingPrice']"
                    :rates="$bus['rates']"
                    :amenities="$bus['amenities']"
                    :includes="$bus['includes']"
                    :excludes="$bus['excludes']"
                    :booking-url="$bus['bookingUrl']"
                />
            </div>
        @endforeach
    </div>
</section>
