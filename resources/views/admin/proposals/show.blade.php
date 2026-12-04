@extends('layouts.admin')

@section('title', 'Proposal — Admin Empirise')
@section('meta_description', 'Status, pelacakan, dan riwayat versi proposal.')

@section('content')
    <main class="mx-auto max-w-6xl space-y-6 px-4 py-8 sm:px-6">
        <header class="flex flex-wrap items-start justify-between gap-4">
            <div class="space-y-2">
                <a class="text-sm font-semibold text-red-700 hover:underline" href="{{ route('admin.consultations.show', $offer->consultation) }}">← Kembali ke konsultasi</a>
                <h1 class="text-2xl font-bold text-gray-950">{{ $offer->judul }}</h1>
                <p class="text-sm text-gray-600">Versi {{ $offer->versi }} · {{ $offer->consultation->nama }} · {{ $offer->consultation->email }}</p>
            </div>
            <span class="rounded-full bg-red-50 px-3 py-1 text-sm font-semibold text-red-800">{{ $offer->status->label() }}</span>
        </header>

        @if (session('status'))
            <div class="rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-900" role="status">{{ session('status') }}</div>
        @endif

        @php
            $emailFailed = $emailLogs->contains(fn ($emailLog) => $emailLog->status === 'gagal');
        @endphp
        <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4" aria-label="Ringkasan proposal">
            <article class="rounded-2xl border border-gray-200 bg-white p-4">
                <h2 class="text-sm font-semibold text-gray-600">Tanggal dikirim</h2>
                <p class="mt-2 font-bold text-gray-950">{{ $offer->dikirim_at?->locale('id')->translatedFormat('d F Y H:i') ?? '—' }}</p>
            </article>
            <article class="rounded-2xl border border-gray-200 bg-white p-4">
                <h2 class="text-sm font-semibold text-gray-600">Total proposal</h2>
                <p class="mt-2 font-bold text-gray-950">Rp {{ number_format($offer->total, 0, ',', '.') }}</p>
            </article>
            <article class="rounded-2xl border border-gray-200 bg-white p-4">
                <h2 class="text-sm font-semibold text-gray-600">Pelacakan dibuka</h2>
                <p class="mt-2 font-bold text-gray-950">
                    @if ($lastOpenedAt)
                        Dibuka klien · {{ $lastOpenedAt->locale('id')->translatedFormat('d F Y H:i') }}
                    @else
                        Belum dibuka
                    @endif
                </p>
                <p class="mt-1 text-xs text-gray-600">{{ $openCount }} kali dibuka · {{ $pdfDownloadCount }} PDF diunduh</p>
            </article>
            <article class="rounded-2xl border border-gray-200 bg-white p-4">
                <h2 class="text-sm font-semibold text-gray-600">Masa berlaku</h2>
                <p class="mt-2 font-bold text-gray-950">{{ $offer->berlaku_sampai?->locale('id')->translatedFormat('d F Y') ?? '—' }}</p>
                @if ($offer->berlaku_sampai?->isBefore(today()))
                    <p class="mt-1 text-xs font-semibold text-amber-800">Masa berlaku telah berakhir</p>
                @elseif ($offer->berlaku_sampai?->lte(today()->addDays(3)))
                    <p class="mt-1 text-xs font-semibold text-amber-800">Segera berakhir</p>
                @endif
            </article>
        </section>

        <section class="flex flex-wrap gap-3 rounded-2xl border border-gray-200 bg-white p-5">
            <a class="button-secondary" href="{{ route('admin.offers.pdf', $offer) }}" target="_blank" rel="noopener">Unduh PDF</a>
            <form action="{{ route('admin.offers.resend', $offer) }}" method="POST">
                @csrf
                <button class="button-secondary" type="submit">Kirim ulang email</button>
            </form>
            <button class="button-secondary" type="button" data-copy-link="{{ route('account.offers.show', $offer) }}">Salin tautan klien</button>
            <p class="sr-only" id="proposal-copy-status" role="status" aria-live="polite"></p>
        </section>

        @if ($emailFailed)
            <p class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-900" role="alert">Email gagal terkirim. Gunakan tombol kirim ulang setelah batas pengiriman tersedia.</p>
        @endif

        @if ($offer->catatan_klien)
            <section class="rounded-2xl border border-amber-200 bg-amber-50 p-5">
                <h2 class="font-bold text-amber-950">Catatan tanggapan klien</h2>
                <p class="mt-2 whitespace-pre-line text-sm text-amber-900">{{ $offer->catatan_klien }}</p>
                <p class="mt-2 text-xs text-amber-900">{{ $offer->ditanggapi_at?->locale('id')->translatedFormat('d F Y H:i') }}</p>
            </section>
        @endif

        <section class="rounded-2xl border border-gray-200 bg-white p-5">
            <h2 class="font-bold text-gray-950">Riwayat versi</h2>
            <ol class="mt-4 space-y-3">
                @foreach ($versions as $version)
                    <li class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-gray-100 p-3">
                        <div>
                            <strong>Versi {{ $version->versi }}</strong>
                            <span class="ml-2 text-sm text-gray-600">{{ $version->status->label() }}</span>
                        </div>
                        <a class="text-sm font-semibold text-red-700 hover:underline" href="{{ route('admin.offers.show', $version) }}">
                            {{ $version->status === \App\Enums\PenawaranStatus::Draft ? 'Lanjutkan menyunting' : 'Buka hanya baca' }}
                        </a>
                    </li>
                @endforeach
            </ol>
        </section>

        @if ($offer->shareLinks->isNotEmpty())
            <section class="rounded-2xl border border-gray-200 bg-white p-5">
                <h2 class="font-bold text-gray-950">Tautan baca-saja untuk penerima</h2>
                <ul class="mt-4 space-y-3">
                    @foreach ($offer->shareLinks as $link)
                        @php
                            $lastLinkAccess = $link->accesses->sortByDesc('created_at')->first();
                        @endphp
                        <li class="rounded-xl border border-gray-100 p-3">
                            <p class="font-semibold">{{ $link->ke_email }}</p>
                            <p class="mt-1 text-sm text-gray-600">
                                {{ $link->isActive() ? 'Aktif' : 'Kedaluwarsa atau dicabut' }} ·
                                @if ($lastLinkAccess)
                                    Dibuka penerima {{ $lastLinkAccess->created_at->locale('id')->translatedFormat('d F Y H:i') }}
                                @else
                                    Belum dibuka penerima
                                @endif
                            </p>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($offer->status === \App\Enums\PenawaranStatus::Revisi)
            <form action="{{ route('admin.offers.new-version', $offer) }}" method="POST">
                @csrf
                <button class="button-primary" type="submit">Buat Versi {{ $offer->versi + 1 }}</button>
            </form>
        @endif

        <script>
            document.querySelector('[data-copy-link]').addEventListener('click', async (event) => {
                const button = event.currentTarget;
                const status = document.getElementById('proposal-copy-status');
                try {
                    await navigator.clipboard.writeText(button.dataset.copyLink);
                    button.textContent = 'Tautan tersalin';
                    status.textContent = 'Tautan proposal klien berhasil disalin.';
                } catch {
                    status.textContent = 'Tautan tidak dapat disalin. Salin URL proposal klien secara manual.';
                    status.setAttribute('role', 'alert');
                }
            });
        </script>
    </main>
@endsection
