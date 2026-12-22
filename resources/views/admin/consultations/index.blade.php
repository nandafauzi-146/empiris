@extends('layouts.admin')

@section('title', 'Konsultasi masuk — Empirise Jalan-Jalan')
@section('meta_description', 'Kelola konsultasi calon klien Empirise.')

@section('content')
    <div class="admin-consultation-inbox">
        <header class="admin-consultation-compact-header admin-consultation-header">
            <div class="admin-consultation-header-copy">
                <p class="admin-consultation-page-kicker">RUANG KERJA ADMIN <span aria-hidden="true">/</span> KONSULTASI</p>
                <div class="admin-consultation-header-title-row">
                    <h1>Konsultasi masuk</h1>
                    <span class="admin-consultation-total-pill" aria-label="{{ $consultations->total() }} konsultasi tercatat">
                        <strong>{{ $consultations->total() }}</strong> konsultasi tercatat
                    </span>
                </div>
            </div>
            <form class="admin-consultation-filters admin-consultation-filters-inline" action="{{ route('admin.consultations.index') }}" method="GET" aria-label="Cari dan filter">
                <span class="sr-only">Cari dan filter</span>
                <div class="admin-consultation-search">
                    <label class="sr-only" for="consultation-search">Cari klien atau nomor konsultasi</label>
                    <input id="consultation-search" name="q" type="search" value="{{ $filters['q'] ?? '' }}"
                           maxlength="120" placeholder="Cari nama, instansi, atau nomor...">
                </div>
                <div class="admin-consultation-status-filter">
                    <label class="sr-only" for="consultation-status">Status</label>
                    <select id="consultation-status" name="status" data-custom-select>
                        <option value="">Semua status</option>
                        @foreach (\App\Enums\KonsultasiStatus::cases() as $status)
                            <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>
                                {{ $status->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <label class="admin-consultation-needs-response">
                    <input type="checkbox" name="perlu_ditanggapi" value="1" @checked($needsResponseOnly)>
                    <span>Perlu ditanggapi</span>
                </label>
                <div class="admin-consultation-filter-actions">
                    <button class="button-primary" type="submit">Terapkan</button>
                    <a class="button-secondary" href="{{ route('admin.consultations.index') }}">Reset</a>
                </div>
            </form>
        </header>

        @if ($activeConsultation instanceof \App\Models\Consultation)
            @include('admin.consultations.partials.chat-workspace', [
                'activeConsultation' => $activeConsultation,
                'replies' => $activeReplies,
                'replyCount' => $activeReplyCount,
                'offers' => $activeOffers,
                'meetings' => $activeMeetings,
                'activeDraft' => $activeOffers->where('status', \App\Enums\PenawaranStatus::Draft)->sortByDesc('versi')->first(),
                'showReplyPagination' => false,
                'contextMode' => 'index',
            ])
            {{ $consultations->links() }}
        @else
            <section aria-label="Daftar konsultasi" class="admin-consultation-list">
                <div class="account-empty-state">
                    <h2>Belum ada konsultasi.</h2>
                    <p>Konsultasi yang masuk akan muncul di halaman ini.</p>
                </div>
            </section>
        @endif
    </div>
@endsection
