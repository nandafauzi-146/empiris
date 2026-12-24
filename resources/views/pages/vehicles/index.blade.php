@extends('layouts.public')

@section('title', 'Armada — Empirise Jalan-Jalan')
@section('meta_description', 'Pilihan layanan sewa armada Medium Bus dan Big Bus pariwisata untuk perjalanan kelompok.')

@section('content')
    <div class="public-page">
        <section class="page-intro page-shell">
            <p class="section-eyebrow">ARMADA</p>
            <h1>Perjalanan kelompok, lebih nyaman bersama.</h1>
            <p>Ajukan kebutuhan kendaraan, rute, dan jumlah peserta. Tim kami akan mengonfirmasi ketersediaan sebelum mengirim penawaran.</p>
        </section>

        <x-bus-fleet-section />

        <section class="content-section page-shell pt-0">
            <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-neutral-200/80 bg-neutral-50/70 p-6 shadow-none dark:border-white/10 dark:bg-[#18181d]">
                <div class="max-w-xl">
                    <h2 class="text-lg font-semibold tracking-tight text-neutral-900 dark:text-zinc-100">Butuh minibus atau kendaraan pendukung?</h2>
                    <p class="mt-1 text-sm text-neutral-600 dark:text-zinc-400">Diskusikan kebutuhan Hiace, Elf, atau armada pendukung lainnya untuk menyesuaikan skala rombongan Anda.</p>
                </div>
                <x-consultation-button :href="route('consultation.create', ['layanan' => 'Rental Armada'])" label="Konsultasikan armada" :show-arrow="false" />
            </div>
        </section>
    </div>
@endsection
