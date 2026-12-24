@extends('layouts.admin')

@section('title', 'Chatbot AI — Empirise Jalan-Jalan')
@section('meta_description', 'Kelola basis pengetahuan chatbot serta pantau log percakapan dan rekomendasi destinasi.')

@section('content')
    <div class="admin-chatbot-workspace">
        <header class="admin-chatbot-header">
            <div>
                <p class="admin-chatbot-kicker">AI &amp; OTOMASI</p>
                <h1>Chatbot AI</h1>
                <p class="admin-chatbot-subtitle">Kelola basis pengetahuan serta pantau log percakapan chatbot dan rekomendasi destinasi.</p>
            </div>
        </header>

        @if (! ($tablesReady ?? true))
            <div class="admin-chatbot-notice" role="status">
                Tabel <code>faq_chatbot</code> atau <code>chatbot_log</code> belum tersedia di database. Jalankan <code>php artisan migrate</code> untuk mengaktifkan penyimpanan.
            </div>
        @endif

        <!-- 1. Basis Pengetahuan -->
        <section class="admin-chatbot-card" aria-labelledby="chatbot-faq-title">
            <div class="admin-chatbot-card-head">
                <div>
                    <h2 id="chatbot-faq-title">Basis pengetahuan</h2>
                    <p>Pasangan kata kunci dan jawaban rujukan untuk membantu respons asisten.</p>
                </div>
                <span class="admin-figma-count-pill">{{ $faqs->count() }} entri</span>
            </div>

            <div class="admin-chatbot-faq-list">
                @forelse ($faqs as $faq)
                    @php
                        $keywords = is_array($faq->kata_kunci) ? $faq->kata_kunci : [];
                    @endphp
                    <article class="admin-chatbot-faq-item">
                        <div class="admin-chatbot-faq-copy">
                            @if (count($keywords) > 0)
                                <div class="admin-chatbot-keywords">
                                    @foreach ($keywords as $keyword)
                                        <span class="admin-chatbot-keyword-pill">{{ $keyword }}</span>
                                    @endforeach
                                </div>
                            @endif
                            <p class="admin-chatbot-faq-answer">{{ $faq->jawaban }}</p>
                        </div>
                        <form class="admin-chatbot-delete-form" action="{{ route('admin.chatbot.faq.destroy', $faq) }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button class="admin-chatbot-delete-btn" type="submit" aria-label="Hapus entri basis pengetahuan">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v6M14 11v6" />
                                </svg>
                                <span>Hapus</span>
                            </button>
                        </form>
                    </article>
                @empty
                    <div class="admin-chatbot-empty">
                        <p class="admin-chatbot-empty-title">Belum ada basis pengetahuan</p>
                        <p class="admin-chatbot-empty-copy">Tambahkan kata kunci dan jawaban menggunakan formulir di bawah ini.</p>
                    </div>
                @endforelse
            </div>

            <form class="admin-chatbot-add-form" action="{{ route('admin.chatbot.faq.store') }}" method="POST">
                @csrf
                <div class="admin-chatbot-field">
                    <label for="chatbot-keywords">Kata kunci (spasi)</label>
                    <input
                        id="chatbot-keywords"
                        name="kata_kunci"
                        type="text"
                        maxlength="255"
                        value="{{ old('kata_kunci') }}"
                        placeholder="contoh: jadwal operasional kantor"
                        required
                    >
                    @error('kata_kunci')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="admin-chatbot-field">
                    <label for="chatbot-answer">Jawaban</label>
                    <textarea
                        id="chatbot-answer"
                        name="jawaban"
                        rows="3"
                        maxlength="2000"
                        placeholder="Tulis jawaban standar untuk kata kunci tersebut..."
                        required
                    >{{ old('jawaban') }}</textarea>
                    @error('jawaban')
                        <p class="form-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="admin-chatbot-form-actions">
                    <button class="admin-chatbot-submit-btn" type="submit">Tambah</button>
                </div>
            </form>
        </section>

        <!-- 2. Log Percakapan Chatbot -->
        <section class="admin-chatbot-card" aria-labelledby="chatbot-log-title">
            <div class="admin-chatbot-card-head">
                <div>
                    <h2 id="chatbot-log-title">Log percakapan chatbot</h2>
                    <p>Ringkasan interaksi terbaru tanpa menyimpan data pribadi sensitif.</p>
                </div>
                <span class="admin-figma-count-pill">{{ $chatLogs->total() }} percakapan</span>
            </div>

            @if ($chatLogs->isEmpty())
                <div class="admin-chatbot-empty">
                    <p class="admin-chatbot-empty-title">Belum ada log percakapan chatbot</p>
                    <p class="admin-chatbot-empty-copy">Percakapan pengunjung dengan asisten AI akan muncul di sini.</p>
                </div>
            @else
                <div class="admin-chatbot-table-wrap">
                    <table class="admin-chatbot-table">
                        <thead>
                            <tr>
                                <th scope="col">Waktu</th>
                                <th scope="col">Mode</th>
                                <th scope="col">Ringkasan pertanyaan</th>
                                <th scope="col">Status</th>
                                <th scope="col">Latensi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($chatLogs as $log)
                                <tr>
                                    <td class="whitespace-nowrap text-neutral-500">
                                        {{ $log->created_at?->locale('id')->translatedFormat('j M Y · H:i') ?? '—' }}
                                    </td>
                                    <td>
                                        <span class="admin-chatbot-mode-pill">{{ ucfirst($log->mode) }}</span>
                                    </td>
                                    <td>{{ $log->ringkasan_pertanyaan }}</td>
                                    <td>
                                        <span @class(['admin-chatbot-status-pill', 'is-answered' => $log->terjawab, 'is-fallback' => ! $log->terjawab])>
                                            {{ $log->terjawab ? 'Terjawab' : 'Perlu tinjauan' }}
                                        </span>
                                    </td>
                                    <td class="whitespace-nowrap tabular-nums text-neutral-500">
                                        {{ $log->latensi_ms !== null ? $log->latensi_ms.' ms' : '—' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($chatLogs->hasPages())
                    <div class="admin-chatbot-pagination">
                        {{ $chatLogs->links() }}
                    </div>
                @endif
            @endif
        </section>

        <!-- 3. Log Rekomendasi Destinasi -->
        <section class="admin-chatbot-card" aria-labelledby="chatbot-rec-title">
            <div class="admin-chatbot-card-head">
                <div>
                    <h2 id="chatbot-rec-title">Log rekomendasi destinasi</h2>
                    <p>Riwayat pemrosesan rencana perjalanan dan saran destinasi otomatis.</p>
                </div>
                <span class="admin-figma-count-pill">{{ $recommendationLogs->total() }} rekomendasi</span>
            </div>

            @if ($recommendationLogs->isEmpty())
                <div class="admin-chatbot-empty">
                    <p class="admin-chatbot-empty-title">Belum ada log rekomendasi destinasi</p>
                    <p class="admin-chatbot-empty-copy">Rekomendasi destinasi yang dibuat lewat halaman konsultasi AI akan tercatat di sini.</p>
                </div>
            @else
                <div class="admin-chatbot-table-wrap">
                    <table class="admin-chatbot-table">
                        <thead>
                            <tr>
                                <th scope="col">Waktu</th>
                                <th scope="col">Preferensi</th>
                                <th scope="col">Hasil rekomendasi</th>
                                <th scope="col">Latensi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recommendationLogs as $rec)
                                @php
                                    $prefs = is_array($rec->preferensi_json) ? $rec->preferensi_json : [];
                                    $results = is_array($rec->hasil_json) ? $rec->hasil_json : [];
                                    $prefSummary = collect([
                                        $prefs['layanan'] ?? null,
                                        $prefs['tujuan'] ?? null,
                                        isset($prefs['durasi_hari']) && $prefs['durasi_hari'] ? $prefs['durasi_hari'].' hari' : null,
                                    ])->filter()->implode(' · ') ?: 'Preferensi kustom';

                                    $destList = [];
                                    if (isset($results['destinasi']) && is_array($results['destinasi'])) {
                                        foreach ($results['destinasi'] as $dest) {
                                            $destName = is_array($dest) ? ($dest['nama'] ?? ($dest['kota'] ?? null)) : (is_string($dest) ? $dest : null);
                                            if (is_string($destName) && $destName !== '') {
                                                $destList[] = $destName;
                                            }
                                        }
                                    }
                                    $resultSummary = count($destList) > 0
                                        ? implode(', ', array_slice($destList, 0, 3))
                                        : ($results['kota_utama'] ?? ($results['judul'] ?? 'Rekomendasi dibuat'));
                                @endphp
                                <tr>
                                    <td class="whitespace-nowrap text-neutral-500">
                                        {{ $rec->created_at?->locale('id')->translatedFormat('j M Y · H:i') ?? '—' }}
                                    </td>
                                    <td>{{ $prefSummary }}</td>
                                    <td>{{ $resultSummary }}</td>
                                    <td class="whitespace-nowrap tabular-nums text-neutral-500">
                                        {{ $rec->latensi_ms !== null ? $rec->latensi_ms.' ms' : '—' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($recommendationLogs->hasPages())
                    <div class="admin-chatbot-pagination">
                        {{ $recommendationLogs->links() }}
                    </div>
                @endif
            @endif
        </section>
    </div>
@endsection
