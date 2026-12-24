@extends('layouts.account')

@section('title', 'Proyek & Pembayaran — Empirise Jalan-Jalan')
@section('meta_description', 'Lihat informasi proyek dan pembayaran akun Empirise Anda.')

@section('account-content')
    <header class="account-panel-header">
        <div>
            <p class="account-page-eyebrow">Proyek &amp; Pembayaran</p>
            <h1>Proyek &amp; Pembayaran</h1>
        </div>
        <a class="account-primary-action" href="{{ route('account.consultations.create') }}">Konsultasi baru</a>
    </header>

    @if (session('status'))
        <p class="mb-5 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-900 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-200" role="status">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-900 dark:border-red-400/30 dark:bg-red-500/15 dark:text-red-200" role="alert">
            <p class="font-semibold">Bukti pembayaran belum dapat diunggah.</p>
            <ul class="mt-2 list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @forelse ($projects as $project)
        @php
            $statusSteps = ['terjadwal' => 1, 'berjalan' => 2, 'selesai' => 3];
            $completedSteps = $statusSteps[$project->status] ?? 0;
            $paidAmount = (int) $project->terms->where('status', 'lunas')->sum('nominal');
            $remainingBalance = max(0, (int) $project->total_nilai - $paidAmount);
        @endphp

        <section class="account-project-card mb-6" aria-labelledby="project-{{ $project->id_proyek }}">
            <div class="account-consultation-card-header">
                <div>
                    <p class="section-eyebrow">{{ $project->nomor_proyek }}</p>
                    <h2 id="project-{{ $project->id_proyek }}">{{ $project->nama }}</h2>
                    <p class="mt-1 text-sm text-neutral-500 dark:text-zinc-400">
                        {{ $project->tgl_mulai->locale('id')->translatedFormat('j M Y') }} – {{ $project->tgl_selesai->locale('id')->translatedFormat('j M Y') }}
                    </p>
                </div>
                <span class="shrink-0 whitespace-nowrap rounded-full bg-brand-soft px-3.5 py-1 text-xs font-semibold text-brand dark:bg-rose-500/15 dark:text-rose-300">
                    {{ ucfirst($project->status) }}
                </span>
            </div>

            <!-- 3-Segment Red Progress Bar -->
            <div class="mt-5" aria-label="Tahap pelaksanaan proyek">
                <div class="account-progress-labels">
                    <span @class(['is-reached' => $completedSteps >= 1])>1. Terjadwal</span>
                    <span @class(['is-reached' => $completedSteps >= 2])>2. Berjalan</span>
                    <span @class(['is-reached' => $completedSteps >= 3])>3. Selesai</span>
                </div>
                <div class="account-progress-segments" role="progressbar" aria-valuemin="0" aria-valuemax="3" aria-valuenow="{{ $completedSteps }}">
                    <span @class(['account-progress-segment', 'is-filled' => $completedSteps >= 1])></span>
                    <span @class(['account-progress-segment', 'is-filled' => $completedSteps >= 2])></span>
                    <span @class(['account-progress-segment', 'is-filled' => $completedSteps >= 3])></span>
                </div>
            </div>

            <!-- Ringkasan Nilai & Sisa Tagihan -->
            <div class="account-project-summary mt-5">
                <div class="account-project-metric">
                    <span>Total nilai proyek</span>
                    <strong>Rp {{ number_format($project->total_nilai, 0, ',', '.') }}</strong>
                </div>
                <div class="account-project-metric">
                    <span>Sudah dibayar</span>
                    <strong>Rp {{ number_format($paidAmount, 0, ',', '.') }}</strong>
                </div>
                <div class="account-project-metric account-project-metric-highlight">
                    <span>Sisa tagihan</span>
                    <strong>Rp {{ number_format($remainingBalance, 0, ',', '.') }}</strong>
                </div>
            </div>

            <!-- Termin Pembayaran -->
            <div class="mt-5 grid grid-cols-1 items-stretch gap-4 md:grid-cols-3">
                @foreach ($project->terms as $term)
                    <article class="account-term-card flex h-full flex-col">
                        <div class="space-y-1">
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="min-w-0 font-semibold leading-snug text-neutral-900 dark:text-zinc-100">{{ $term->nama }}</h3>
                                <span class="shrink-0 whitespace-nowrap rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $term->status === 'lunas' ? 'bg-green-50 text-green-700 dark:bg-emerald-500/15 dark:text-emerald-300' : ($term->status === 'menunggu_verifikasi' ? 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300' : 'bg-red-50 text-red-700 dark:bg-rose-500/15 dark:text-rose-300') }}">
                                    {{ $term->status === 'lunas' ? 'Lunas' : ($term->status === 'menunggu_verifikasi' ? 'Menunggu verifikasi' : 'Belum bayar') }}
                                </span>
                            </div>
                            <p class="pt-1.5 text-base font-bold tabular-nums text-neutral-900 dark:text-zinc-100">Rp {{ number_format($term->nominal, 0, ',', '.') }}</p>
                            <p class="text-xs text-neutral-500 dark:text-zinc-400">Jatuh tempo {{ $term->jatuh_tempo->locale('id')->translatedFormat('j M Y') }}</p>
                            @if ($term->status === 'lunas' && $term->tgl_bayar)
                                <p class="text-xs text-green-700 dark:text-emerald-300">Dibayar {{ $term->tgl_bayar->locale('id')->translatedFormat('j M Y') }}</p>
                            @endif
                            @if ($term->status === 'menunggu_verifikasi')
                                <p class="pt-1 text-xs text-amber-700 dark:text-amber-300">Bukti Anda sedang menunggu verifikasi admin.</p>
                            @endif
                        </div>
                        @if ($term->status !== 'lunas')
                            <form class="mt-auto flex flex-col gap-3 pt-4" action="{{ route('api.payment-proofs.store', $term) }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                <label class="block text-xs font-semibold text-neutral-700 dark:text-zinc-300" for="payment-proof-{{ $term->id_termin }}">
                                    Unggah bukti (JPG, PNG, maks. 2 MB)
                                </label>
                                <input class="account-term-file-input block w-full text-xs text-neutral-600 dark:text-zinc-300" id="payment-proof-{{ $term->id_termin }}" type="file" name="bukti" accept="image/jpeg,image/png,.jpg,.jpeg,.png" required>
                                <button class="account-primary-action w-full justify-center" type="submit">Kirim bukti</button>
                            </form>
                        @endif
                    </article>
                @endforeach
            </div>

            <!-- Kotak Testimoni Bintang untuk Proyek Selesai -->
            @if ($project->status === 'selesai')
                <div
                    class="account-testimonial-box mt-6"
                    x-data="{
                        rating: 5,
                        review: '',
                        submitted: false,
                        error: '',
                        submitReview() {
                            if (this.review.trim().length < 5) {
                                this.error = 'Tulis ulasan singkat minimal 5 karakter.';
                                return;
                            }
                            this.error = '';
                            this.submitted = true;
                        }
                    }"
                >
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="account-page-eyebrow">Ulasan kegiatan</p>
                            <h3 class="text-base font-semibold text-neutral-900 dark:text-zinc-100">Bagikan pengalaman perjalanan Anda</h3>
                        </div>
                        <div class="account-star-picker" role="group" aria-label="Pilih penilaian bintang">
                            @foreach (range(1, 5) as $star)
                                <button
                                    type="button"
                                    @click="rating = {{ $star }}; submitted = false"
                                    :class="rating >= {{ $star }} ? 'is-active' : ''"
                                    class="account-star-button"
                                    aria-label="{{ $star }} bintang"
                                >
                                    ★
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <form class="mt-3 space-y-3" @submit.prevent="submitReview()">
                        <label class="sr-only" for="testimonial-{{ $project->id_proyek }}">Ulasan kegiatan</label>
                        <textarea
                            id="testimonial-{{ $project->id_proyek }}"
                            x-model="review"
                            rows="2"
                            placeholder="Ceritakan kesan Anda terhadap koordinasi tim, armada, dan kegiatan..."
                            class="w-full rounded-xl border border-neutral-200 bg-white px-3.5 py-2.5 text-sm text-neutral-900 focus:border-brand focus:outline-hidden dark:border-white/15 dark:bg-[#1c1c23] dark:text-zinc-100 dark:placeholder:text-zinc-400"
                        ></textarea>
                        <p class="text-xs text-red-600 dark:text-rose-400" x-show="error" x-text="error" x-cloak></p>
                        <p class="text-xs font-medium text-green-700 dark:text-emerald-300" x-show="submitted" x-cloak role="status">
                            Terima kasih atas ulasan bintang <span x-text="rating"></span> Anda untuk kegiatan {{ $project->nama }}!
                        </p>
                        <button class="account-primary-action" type="submit">Kirim ulasan</button>
                    </form>
                </div>
            @endif
        </section>
    @empty
        <div class="account-empty-state">
            <h2>Belum ada proyek atau pembayaran.</h2>
            <p>Belum ada data proyek dan pembayaran yang tercatat untuk akun Anda.</p>
            <a class="account-primary-action" href="{{ route('contact') }}">Hubungi Empirise</a>
        </div>
    @endforelse
@endsection
