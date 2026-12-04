@extends('layouts.admin')

@section('title', 'Konsultasi masuk — Empirise Jalan-Jalan')
@section('meta_description', 'Kelola konsultasi calon klien Empirise.')

@section('content')
    <div class="admin-consultation-inbox">
        <header class="admin-consultation-header">
            <div class="admin-consultation-header-copy">
                <p class="admin-consultation-page-kicker">RUANG KERJA ADMIN <span aria-hidden="true">/</span> KONSULTASI</p>
                <h1>Konsultasi masuk</h1>
                <p class="text-copy">Tinjau kebutuhan klien dan balas melalui percakapan konsultasi.</p>
            </div>
            <div class="admin-consultation-total" aria-label="{{ $consultations->total() }} konsultasi tercatat">
                <strong>{{ $consultations->total() }}</strong>
                <span>konsultasi tercatat</span>
            </div>
        </header>

        <form class="admin-consultation-filters" action="{{ route('admin.consultations.index') }}" method="GET">
            <header class="admin-consultation-filter-heading">
                <div>
                    <h2>Cari dan filter</h2>
                    <p>Temukan konsultasi berdasarkan nama, nomor, atau status.</p>
                </div>
            </header>
            <div class="admin-consultation-search">
                <label for="consultation-search">Cari klien atau nomor konsultasi</label>
                <input id="consultation-search" name="q" type="search" value="{{ $filters['q'] ?? '' }}"
                       maxlength="120" placeholder="Nama, instansi, atau nomor konsultasi">
            </div>
            <div class="admin-consultation-status-filter">
                <label for="consultation-status">Status</label>
                <select id="consultation-status" name="status">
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

        <section aria-label="Daftar konsultasi" class="admin-consultation-list">
            @forelse ($consultations as $consultation)
                <article class="account-consultation-card admin-consultation-card">
                    <div class="admin-consultation-card-heading">
                        <div class="admin-consultation-card-title">
                            <p class="admin-consultation-card-reference">
                                <span>{{ $consultation->nomor_konsultasi }}</span>
                                <span aria-hidden="true">·</span>
                                <time datetime="{{ $consultation->created_at->toDateString() }}">
                                    {{ $consultation->created_at->locale('id')->translatedFormat('j M Y') }}
                                </time>
                            </p>
                            <h2>{{ $consultation->nama }}</h2>
                            <p class="admin-consultation-card-service">
                                <span>{{ $consultation->layanan }}</span>
                                @if ($consultation->instansi)
                                    <span aria-hidden="true">·</span> {{ $consultation->instansi }}
                                @endif
                            </p>
                        </div>
                        <x-consultation-status-badge :status="$consultation->status" />
                    </div>
                    <dl class="account-consultation-meta admin-consultation-meta">
                        <div><dt>Email</dt><dd>{{ $consultation->email }}</dd></div>
                        <div><dt>Rencana</dt><dd>{{ $consultation->durasi_hari ? $consultation->durasi_hari.' hari' : 'Durasi belum ditentukan' }} <span aria-hidden="true">·</span> {{ $consultation->tujuan ?: 'Tujuan belum ditentukan' }}</dd></div>
                        <div><dt>Percakapan</dt><dd>{{ $consultation->replies_count }} pesan</dd></div>
                        @if ($consultation->layanan === 'Rental Armada')
                            <div><dt>Kendaraan</dt><dd>{{ $consultation->jenis_kendaraan ?: 'Belum ditentukan' }}</dd></div>
                            <div><dt>Penjemputan</dt><dd>{{ $consultation->lokasi_jemput ?: 'Belum ditentukan' }}</dd></div>
                            <div><dt>Tanggal kegiatan</dt><dd>{{ $consultation->tanggal_rencana?->format('d/m/Y') ?: 'Fleksibel / belum ditentukan' }}</dd></div>
                        @endif
                    </dl>
                    <footer class="admin-consultation-card-footer">
                        <p><span aria-hidden="true">•</span> Diperbarui {{ $consultation->updated_at->format('d/m/Y H:i') }}</p>
                        <a class="admin-consultation-open-link" href="{{ route('admin.consultations.show', $consultation) }}">
                            Buka percakapan <span aria-hidden="true">→</span>
                        </a>
                    </footer>
                </article>
            @empty
                <div class="account-empty-state">
                    <h2>Belum ada konsultasi.</h2>
                    <p>Konsultasi yang masuk akan muncul di halaman ini.</p>
                </div>
            @endforelse
            {{ $consultations->links() }}
        </section>
    </div>
@endsection
