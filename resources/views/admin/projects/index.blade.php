@extends('layouts.admin')

@section('title', 'Proyek & keuangan — Empirise Jalan-Jalan')
@section('meta_description', 'Kelola proyek dan pembayaran termin klien Empirise.')

@section('content')
    @php
        $selectedStatus = $filters['status'] ?? '';
        $selectedMonth = $filters['bulan'] ?? '';
        $searchTerm = $filters['q'] ?? '';
        $hasActiveFilters = $selectedStatus !== '' || $selectedMonth !== '' || $searchTerm !== '';
        $hasCreateErrors = isset($errors) && $errors->hasAny(['id_konsultasi', 'nama', 'tgl_mulai', 'tgl_selesai', 'total_nilai', 'catatan']);
        $selectedMonthLabel = 'Semua bulan';
        if ($selectedMonth !== '') {
            try {
                $selectedMonthLabel = \Carbon\Carbon::createFromFormat('Y-m', $selectedMonth)->locale('id')->translatedFormat('M Y');
            } catch (\Throwable) {
                $selectedMonthLabel = $selectedMonth;
            }
        }
    @endphp

    <div class="admin-projects-workspace">
        <div class="admin-projects-top-stack">
            <header class="admin-projects-header">
                <h1>Proyek &amp; keuangan</h1>
                <button
                    class="admin-projects-create-toggle"
                    type="button"
                    data-toggle-project-create
                    aria-expanded="{{ $hasCreateErrors ? 'true' : 'false' }}"
                    aria-controls="admin-project-create-panel"
                >
                    <span class="admin-projects-create-plus" aria-hidden="true">+</span>
                    <span>Buat proyek</span>
                </button>
            </header>

            <div
                id="admin-project-create-panel"
                class="admin-projects-create-collapse"
                data-project-create-panel
                @if (! $hasCreateErrors) hidden @endif
            >
                <div class="admin-projects-create-collapse-inner">
                    <section
                        class="admin-projects-create-panel"
                        aria-label="Buat proyek dan termin pembayaran"
                    >
            <div class="admin-projects-create-head">
                <div>
                    <h2>Buat proyek dan termin pembayaran</h2>
                    <p>Termin dibuat otomatis dengan komposisi 30% / 40% / 30%; nominal terakhir menutup sisa pembulatan.</p>
                </div>
            </div>
            <form class="admin-projects-create-form" action="{{ route('admin.projects.store') }}" method="POST" data-project-create-form>
                @csrf
                <div class="admin-projects-field">
                    <label for="project-create-consultation">Konsultasi klien</label>
                    <select id="project-create-consultation" name="id_konsultasi" data-custom-select data-required="true">
                        <option value="">Pilih konsultasi</option>
                        @foreach ($consultations as $consultation)
                            <option value="{{ $consultation->id_konsultasi }}" @selected(old('id_konsultasi') == $consultation->id_konsultasi)>
                                {{ $consultation->nomor_konsultasi }} — {{ $consultation->nama }} ({{ $consultation->layanan }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <label class="admin-projects-field">
                    <span>Nama proyek</span>
                    <input name="nama" maxlength="190" value="{{ old('nama') }}" placeholder="Contoh: Gathering Tahunan PT Logistik Maju" required>
                </label>
                <label class="admin-projects-field">
                    <span>Total nilai proyek (Rp)</span>
                    <input type="number" min="1" step="1" name="total_nilai" value="{{ old('total_nilai') }}" placeholder="118000000" required>
                </label>
                @php
                    $dateFieldDefs = [
                        ['name' => 'tgl_mulai', 'label' => 'Tanggal mulai', 'value' => old('tgl_mulai'), 'required' => true, 'placeholder' => 'Pilih tanggal mulai...'],
                        ['name' => 'tgl_selesai', 'label' => 'Tanggal selesai', 'value' => old('tgl_selesai'), 'required' => true, 'placeholder' => 'Pilih tanggal selesai...'],
                    ];
                    $dueDateLabels = ['Termin 1 · 30% · Jatuh tempo', 'Termin 2 · 40% · Jatuh tempo', 'Termin 3 · 30% · Jatuh tempo'];
                    $formatDateTrigger = static function (?string $raw): string {
                        if (! is_string($raw) || trim($raw) === '') {
                            return '';
                        }
                        try {
                            return \Carbon\Carbon::parse($raw)->locale('id')->translatedFormat('d M Y');
                        } catch (\Throwable) {
                            return $raw;
                        }
                    };
                @endphp
                @foreach ($dateFieldDefs as $field)
                    @php
                        $displayDate = $formatDateTrigger($field['value']);
                    @endphp
                    <div class="admin-projects-field">
                        <span>{{ $field['label'] }}</span>
                        <div class="admin-date-picker" data-date-picker data-required="{{ $field['required'] ? 'true' : 'false' }}" data-placeholder="{{ $field['placeholder'] }}" data-label="{{ $field['label'] }}">
                            <input type="hidden" name="{{ $field['name'] }}" value="{{ $field['value'] }}" data-date-picker-input>
                            <button class="admin-date-trigger" type="button" data-date-picker-trigger aria-haspopup="dialog">
                                <span class="admin-date-trigger-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="3" y="4" width="18" height="17" rx="2" />
                                        <path d="M8 2v4M16 2v4M3 10h18" />
                                    </svg>
                                </span>
                                <span class="admin-date-trigger-text {{ $displayDate === '' ? 'is-placeholder' : '' }}" data-date-picker-display>
                                    {{ $displayDate !== '' ? $displayDate : $field['placeholder'] }}
                                </span>
                                <span class="admin-date-trigger-right">
                                    <span class="admin-date-trigger-clear" role="button" tabindex="0" data-date-picker-clear @if ($displayDate === '' || $field['required']) hidden @endif>Hapus</span>
                                    <svg class="admin-date-trigger-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="m6 9 6 6 6-6" />
                                    </svg>
                                </span>
                            </button>
                        </div>
                    </div>
                @endforeach
                <label class="admin-projects-field">
                    <span>Catatan (opsional)</span>
                    <input name="catatan" maxlength="5000" value="{{ old('catatan') }}" placeholder="Catatan operasional proyek">
                </label>
                @foreach ($dueDateLabels as $index => $label)
                    @php
                        $rawDue = old("jatuh_tempo.$index");
                        $displayDue = $formatDateTrigger($rawDue);
                    @endphp
                    <div class="admin-projects-field">
                        <span>{{ $label }}</span>
                        <div class="admin-date-picker" data-date-picker data-required="false" data-placeholder="Pilih tanggal (opsional)..." data-label="{{ $label }}">
                            <input type="hidden" name="jatuh_tempo[{{ $index }}]" value="{{ $rawDue }}" data-date-picker-input>
                            <button class="admin-date-trigger" type="button" data-date-picker-trigger aria-haspopup="dialog">
                                <span class="admin-date-trigger-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="3" y="4" width="18" height="17" rx="2" />
                                        <path d="M8 2v4M16 2v4M3 10h18" />
                                    </svg>
                                </span>
                                <span class="admin-date-trigger-text {{ $displayDue === '' ? 'is-placeholder' : '' }}" data-date-picker-display>
                                    {{ $displayDue !== '' ? $displayDue : 'Pilih tanggal (opsional)...' }}
                                </span>
                                <span class="admin-date-trigger-right">
                                    <span class="admin-date-trigger-clear" role="button" tabindex="0" data-date-picker-clear @if ($displayDue === '') hidden @endif>Hapus</span>
                                    <svg class="admin-date-trigger-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="m6 9 6 6 6-6" />
                                    </svg>
                                </span>
                            </button>
                        </div>
                    </div>
                @endforeach
                <p class="admin-projects-create-error" data-project-create-error hidden role="alert"></p>
                <div class="admin-projects-create-actions">
                    <button class="admin-projects-submit-btn" type="submit">Buat proyek</button>
                </div>
            </form>
                    </section>
                </div>
            </div>
        </div>

        <form class="admin-projects-filters" action="{{ route('admin.projects.index') }}" method="GET" aria-label="Filter proyek dan keuangan" data-project-filter-form>
            <div class="admin-projects-filter-status">
                <label class="sr-only" for="project-filter-status">Filter status proyek</label>
                <select id="project-filter-status" name="status" data-custom-select data-auto-submit-select>
                    <option value="">Semua status</option>
                    <option value="terjadwal" @selected($selectedStatus === 'terjadwal')>Terjadwal</option>
                    <option value="berjalan" @selected($selectedStatus === 'berjalan')>Berjalan</option>
                    <option value="selesai" @selected($selectedStatus === 'selesai')>Selesai</option>
                </select>
            </div>

            <div class="admin-projects-month-picker" data-month-picker data-auto-submit-month>
                <input type="hidden" name="bulan" value="{{ $selectedMonth }}" data-month-picker-input>
                <button
                    class="admin-projects-month-trigger"
                    type="button"
                    data-month-picker-trigger
                    aria-haspopup="dialog"
                    aria-expanded="false"
                >
                    <svg class="admin-projects-month-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="17" rx="2" />
                        <path d="M8 2v4M16 2v4M3 10h18" />
                    </svg>
                    <span data-month-picker-label>{{ $selectedMonthLabel }}</span>
                    <svg class="admin-projects-month-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m6 9 6 6 6-6" />
                    </svg>
                </button>
            </div>

            <div class="admin-projects-filter-search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="7" />
                    <path d="m20 20-3.5-3.5" />
                </svg>
                <label class="sr-only" for="project-filter-search">Cari kode, proyek, atau klien</label>
                <input
                    id="project-filter-search"
                    name="q"
                    type="search"
                    maxlength="120"
                    value="{{ $searchTerm }}"
                    placeholder="Cari kode, nama proyek, atau klien..."
                >
            </div>

            <div class="admin-projects-filter-actions">
                <button class="admin-projects-filter-apply" type="submit">Terapkan</button>
                @if ($hasActiveFilters)
                    <a class="admin-projects-filter-reset" href="{{ route('admin.projects.index') }}">Reset</a>
                @endif
            </div>
        </form>

        <section class="admin-projects-list" aria-label="Daftar proyek">
            @forelse ($projects as $project)
                @php
                    $paidAmount = (int) $project->terms->where('status', 'lunas')->sum('nominal');
                    $remainingBalance = max(0, (int) $project->total_nilai - $paidAmount);
                    $projectCodeDate = $project->tgl_mulai?->locale('id')->translatedFormat('j M Y');
                @endphp
                <article class="admin-project-card" aria-labelledby="project-title-{{ $project->id_proyek }}">
                    <div class="admin-project-card-head">
                        <div class="admin-project-meta">
                            <p class="admin-project-code">
                                {{ $project->nomor_proyek }}@if ($projectCodeDate) <span aria-hidden="true">/</span> {{ $projectCodeDate }}@endif
                            </p>
                            <h2 id="project-title-{{ $project->id_proyek }}">{{ $project->nama }}</h2>
                            <p class="admin-project-client">{{ $project->client?->name ?? 'Klien belum tertaut' }}</p>
                        </div>

                        <div class="admin-project-status-wrap">
                            @if ($project->status === 'batal')
                                <span class="admin-project-cancelled-pill">Dibatalkan</span>
                            @endif
                            <form class="admin-project-segmented-form" action="{{ route('admin.projects.status', $project) }}" method="POST" aria-label="Ubah status proyek {{ $project->nomor_proyek }}">
                                @csrf
                                @method('PATCH')
                                <div class="admin-project-segmented" role="group" aria-label="Status proyek">
                                    @foreach (['terjadwal' => 'Terjadwal', 'berjalan' => 'Berjalan', 'selesai' => 'Selesai'] as $value => $label)
                                        <button
                                            type="submit"
                                            name="status"
                                            value="{{ $value }}"
                                            @class(['admin-project-segment-btn', 'is-active' => $project->status === $value])
                                            aria-pressed="{{ $project->status === $value ? 'true' : 'false' }}"
                                        >
                                            {{ $label }}
                                        </button>
                                    @endforeach
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="admin-project-terms">
                        @foreach ($project->terms as $term)
                            @php
                                $isPaid = $term->status === 'lunas';
                                $isPendingVerification = $term->status === 'menunggu_verifikasi';
                                $statusClass = $isPaid ? 'is-paid' : ($isPendingVerification ? 'is-pending' : 'is-unpaid');
                                $statusLabel = $isPaid ? 'Lunas' : ($isPendingVerification ? 'Menunggu verifikasi' : 'Belum bayar');
                                $proofFilename = $term->bukti_path ? basename($term->bukti_path) : null;
                                $paidDateText = $term->tgl_bayar?->locale('id')->translatedFormat('j M Y');
                            @endphp
                            <div class="admin-project-term-row">
                                <div class="admin-project-term-name">{{ $term->nama }}</div>
                                <div class="admin-project-term-amount">Rp {{ number_format($term->nominal, 0, ',', '.') }}</div>
                                <div class="admin-project-term-status">
                                    <span class="admin-project-term-pill {{ $statusClass }}">{{ $statusLabel }}</span>
                                </div>
                                <div class="admin-project-term-proof">
                                    @if ($isPaid)
                                        <span class="admin-project-proof-text">
                                            @if ($proofFilename)
                                                <a href="{{ route('admin.projects.payments.proof', $term) }}" title="Unduh bukti pembayaran">{{ $proofFilename }}</a>@if ($paidDateText), {{ $paidDateText }}@endif
                                            @else
                                                {{ $paidDateText ? 'Dibayar, '.$paidDateText : 'Lunas' }}
                                            @endif
                                        </span>
                                    @else
                                        <div class="admin-project-proof-actions">
                                            @if ($proofFilename)
                                                <a class="admin-project-proof-preview" href="{{ route('admin.projects.payments.proof', $term) }}" title="Unduh bukti yang diajukan">{{ $proofFilename }}</a>
                                            @endif
                                            <button
                                                class="admin-project-upload-btn"
                                                type="button"
                                                data-open-proof-modal
                                                data-action="{{ route('admin.projects.payments.store', $term) }}"
                                                data-project-code="{{ $project->nomor_proyek }}"
                                                data-project-name="{{ $project->nama }}"
                                                data-term-name="{{ $term->nama }}"
                                                data-term-amount="Rp {{ number_format($term->nominal, 0, ',', '.') }}"
                                                data-default-date="{{ $term->tgl_bayar?->format('Y-m-d') ?: today()->toDateString() }}"
                                                data-existing-proof="{{ $proofFilename ?? '' }}"
                                            >
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                                                    <polyline points="17 8 12 3 7 8" />
                                                    <line x1="12" y1="3" x2="12" y2="15" />
                                                </svg>
                                                <span>{{ $isPendingVerification ? 'Verifikasi bukti' : 'Upload bukti' }}</span>
                                            </button>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="admin-project-card-footer">
                        <p class="admin-project-balance">
                            Sisa tagihan
                            <strong class="admin-project-balance-due">Rp {{ number_format($remainingBalance, 0, ',', '.') }}</strong>
                            <span>dari Rp {{ number_format($project->total_nilai, 0, ',', '.') }}</span>
                        </p>
                    </div>
                </article>
            @empty
                <div class="admin-projects-empty">
                    <h2>Belum ada proyek yang cocok</h2>
                    <p>
                        @if ($hasActiveFilters)
                            Ubah kata kunci, status, atau bulan filter untuk melihat proyek lain.
                        @else
                            Proyek akan muncul di sini setelah dibuat dari konsultasi klien.
                        @endif
                    </p>
                </div>
            @endforelse
        </section>

        @if ($projects->hasPages())
            <div class="admin-projects-pagination">
                {{ $projects->links() }}
            </div>
        @endif
    </div>

    <!-- Payment Proof Upload Modal -->
    <div class="admin-proof-modal" data-proof-modal hidden aria-hidden="true">
        <div class="admin-proof-modal-backdrop" data-close-proof-modal></div>
        <div class="admin-proof-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="proof-modal-title">
            <div class="admin-proof-modal-head">
                <div>
                    <p class="admin-proof-modal-kicker" data-proof-modal-project></p>
                    <h2 id="proof-modal-title" data-proof-modal-term>Upload bukti pembayaran</h2>
                    <p class="admin-proof-modal-amount" data-proof-modal-amount></p>
                </div>
                <button class="admin-proof-modal-close" type="button" data-close-proof-modal aria-label="Tutup modal">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m18 6-12 12M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form class="admin-proof-modal-form" method="POST" enctype="multipart/form-data" data-proof-modal-form>
                @csrf
                <div class="admin-projects-field">
                    <span>Tanggal bayar</span>
                    <div class="admin-date-picker" data-date-picker data-required="true" data-placeholder="Pilih tanggal bayar..." data-label="Tanggal bayar">
                        <input type="hidden" name="tgl_bayar" value="" data-date-picker-input data-proof-modal-date>
                        <button class="admin-date-trigger" type="button" data-date-picker-trigger aria-haspopup="dialog">
                            <span class="admin-date-trigger-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="4" width="18" height="17" rx="2" />
                                    <path d="M8 2v4M16 2v4M3 10h18" />
                                </svg>
                            </span>
                            <span class="admin-date-trigger-text is-placeholder" data-date-picker-display>Pilih tanggal bayar...</span>
                            <span class="admin-date-trigger-right">
                                <svg class="admin-date-trigger-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="m6 9 6 6 6-6" />
                                </svg>
                            </span>
                        </button>
                    </div>
                </div>

                <div class="admin-projects-field">
                    <label for="proof-modal-file">Bukti pembayaran (JPG, PNG, atau PDF · maks. 2 MB)</label>
                    <input
                        id="proof-modal-file"
                        class="admin-proof-modal-file"
                        type="file"
                        name="bukti"
                        accept=".jpg,.jpeg,.png,.pdf"
                        data-proof-modal-file
                    >
                    <p class="admin-proof-modal-hint" data-proof-modal-existing hidden></p>
                </div>

                <div class="admin-proof-modal-actions">
                    <button class="admin-proof-modal-cancel" type="button" data-close-proof-modal>Batal</button>
                    <button class="admin-projects-submit-btn" type="submit">Simpan &amp; tandai lunas</button>
                </div>
            </form>
        </div>
    </div>
@endsection
