<?php

namespace App\Http\Controllers\Admin;

use App\Enums\KonsultasiStatus;
use App\Enums\PenawaranStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreConsultationReplyRequest;
use App\Jobs\SendConsultationReplyNotification;
use App\Models\Consultation;
use App\Models\Penawaran;
use App\Models\PenawaranFoto;
use App\Models\User;
use App\Services\PenawaranService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class ConsultationController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'status' => [
                'nullable',
                'string',
                Rule::in(array_column(KonsultasiStatus::cases(), 'value')),
            ],
            'q' => ['nullable', 'string', 'max:120'],
        ], [
            'status.in' => 'Status konsultasi tidak valid.',
            'q.max' => 'Pencarian maksimal 120 karakter.',
        ]);
        $query = Consultation::query()
            ->with('latestReply.sender')
            ->withCount('replies')
            ->when(
                $validated['status'] ?? null,
                fn ($query, string $status) => $query->where('status', $status),
            )
            ->when(
                $request->boolean('perlu_ditanggapi'),
                fn ($query) => $query->needsAdminResponse(),
            )
            ->when($validated['q'] ?? null, function ($query, string $term): void {
                $query->where(function ($query) use ($term): void {
                    $query->where('nomor_konsultasi', 'like', "%{$term}%")
                        ->orWhere('nama', 'like', "%{$term}%")
                        ->orWhere('instansi', 'like', "%{$term}%");
                });
            });

        $consultations = $query
            ->orderByRaw("CASE WHEN status IN ('baru', 'dibalas') THEN 0 WHEN status = 'batal' THEN 2 ELSE 1 END")
            ->latest('updated_at')
            ->latest('id_konsultasi')
            ->paginate(20)
            ->withQueryString();

        $activeConsultation = $consultations->first();
        $activeReplies = collect();
        $activeOffers = collect();
        $activeMeetings = collect();

        if ($activeConsultation instanceof Consultation) {
            $activeReplies = $activeConsultation->replies()
                ->with('sender')
                ->reorder('created_at', 'desc')
                ->orderByDesc('id_balasan')
                ->limit(20)
                ->get()
                ->reverse()
                ->values();
            $activeOffers = $activeConsultation->offers()->with(['details', 'days', 'photos'])->get();
            $activeMeetings = Schema::hasTable('pertemuan_konsultasi')
                ? $activeConsultation->meetings()->get()
                : collect();
        }

        return view('admin.consultations.index', [
            'consultations' => $consultations,
            'sidebarConsultations' => $this->sidebarThreads($activeConsultation),
            'activeSidebarConsultationId' => $activeConsultation?->getKey(),
            'activeConsultation' => $activeConsultation,
            'activeReplies' => $activeReplies,
            'activeOffers' => $activeOffers,
            'activeMeetings' => $activeMeetings,
            'activeReplyCount' => $activeConsultation instanceof Consultation ? (int) $activeConsultation->replies_count : 0,
            'activeMediaImages' => $this->collectImageMedia($activeOffers),
            'filters' => $validated,
            'needsResponseOnly' => $request->boolean('perlu_ditanggapi'),
        ]);
    }

    public function show(Consultation $consultation): View
    {
        $consultation->loadMissing('latestReply.sender')->loadCount('replies');

        $replies = $consultation->replies()
            ->with('sender')
            ->reorder('created_at', 'desc')
            ->orderByDesc('id_balasan')
            ->paginate(20);
        $replies->setCollection($replies->getCollection()->reverse()->values());
        $offers = $consultation->offers()->with(['details', 'days', 'photos'])->get();
        $meetings = Schema::hasTable('pertemuan_konsultasi')
            ? $consultation->meetings()->get()
            : collect();

        $threadConsultations = $this->sidebarThreads($consultation);

        return view('admin.consultations.show', [
            'consultation' => $consultation,
            'threadConsultations' => $threadConsultations,
            'sidebarConsultations' => $threadConsultations,
            'activeSidebarConsultationId' => $consultation->getKey(),
            'replies' => $replies,
            'offers' => $offers,
            'meetings' => $meetings,
            'mediaImages' => $this->collectImageMedia($offers),
            'activeDraft' => $offers
                ->where('status', PenawaranStatus::Draft)
                ->sortByDesc('versi')
                ->first(),
        ]);
    }

    /**
     * Collect image-only media paths from offer logos and photos; never expose documents or PDFs.
     *
     * @param  \Illuminate\Support\Collection<int, Penawaran>  $offers
     * @return \Illuminate\Support\Collection<int, array{url: string, label: string}>
     */
    private function collectImageMedia(\Illuminate\Support\Collection $offers): \Illuminate\Support\Collection
    {
        $isImagePath = static fn (?string $path): bool => is_string($path)
            && preg_match('/\.(jpe?g|png|webp|gif|avif)$/i', $path) === 1;

        return $offers
            ->flatMap(function (Penawaran $offer) use ($isImagePath): array {
                $images = [];

                if ($isImagePath($offer->logo_path)) {
                    $images[] = [
                        'url' => asset('storage/'.$offer->logo_path),
                        'label' => 'Logo proposal v'.$offer->versi,
                    ];
                }

                foreach ($offer->photos as $photo) {
                    if ($isImagePath($photo->path)) {
                        $images[] = [
                            'url' => asset('storage/'.$photo->path),
                            'label' => $photo->keterangan ?: ($photo->nama_destinasi ?: 'Foto '.$photo->jenis),
                        ];
                    }
                }

                return $images;
            })
            ->unique('url')
            ->values();
    }

    public function storeOffer(
        Request $request,
        Consultation $consultation,
        PenawaranService $service,
    ): RedirectResponse {
        $this->ensureConsultationEditable($consultation);
        $validated = $request->validate([
            'judul' => ['nullable', 'string', 'max:190'],
            'pemahaman' => ['nullable', 'string', 'max:5000'],
            'catatan_admin' => ['nullable', 'string', 'max:5000'],
            'cakupan_termasuk' => ['nullable', 'string', 'max:5000'],
            'cakupan_tidak' => ['nullable', 'string', 'max:5000'],
            'keselamatan' => ['nullable', 'string', 'max:5000'],
            'syarat' => ['nullable', 'string', 'max:5000'],
            'berlaku_hari' => ['nullable', 'integer', 'min:1', 'max:365'],
            'days' => ['nullable', 'array'],
            'days.*.judul' => ['nullable', 'string', 'max:60'],
            'days.*.isi' => ['nullable', 'string', 'max:5000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.nama_item' => ['required', 'string', 'max:190'],
            'items.*.deskripsi' => ['nullable', 'string', 'max:2000'],
            'items.*.jumlah' => ['required', 'numeric', 'min:0.01', 'max:999999'],
            'items.*.satuan' => ['required', 'string', 'max:30'],
            'items.*.harga_satuan' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
        ], [
            'items.required' => 'Minimal satu komponen penawaran wajib diisi.',
            'items.*.nama_item.required' => 'Nama komponen wajib diisi.',
            'items.*.jumlah.required' => 'Jumlah komponen wajib diisi.',
            'items.*.satuan.required' => 'Satuan komponen wajib diisi.',
        ]);

        abort_unless($consultation->id_klien !== null, 422, 'Penawaran hanya dapat dibuat untuk konsultasi yang tertaut ke klien.');

        $offer = $service->buat(
            $consultation,
            collect($validated['items'])->map(fn (array $item): array => [
                'nama_item' => $item['nama_item'],
                'deskripsi' => $item['deskripsi'] ?? null,
                'jumlah' => $item['jumlah'],
                'satuan' => $item['satuan'],
                'harga_satuan' => $item['harga_satuan'] ?? null,
                'asal' => 'manual',
            ])->all(),
            $validated['catatan_admin'] ?? null,
            [
                'judul' => $validated['judul'] ?? null,
                'pemahaman' => $validated['pemahaman'] ?? null,
                'cakupan_termasuk' => $validated['cakupan_termasuk'] ?? null,
                'cakupan_tidak' => $validated['cakupan_tidak'] ?? null,
                'keselamatan' => $validated['keselamatan'] ?? null,
                'syarat' => $validated['syarat'] ?? null,
                'berlaku_hari' => isset($validated['berlaku_hari']) ? (int) $validated['berlaku_hari'] : null,
                'days' => $validated['days'] ?? [],
            ],
        );

        return to_route('admin.consultations.show', $consultation)
            ->with('status', 'Draf penawaran versi '.$offer->versi.' berhasil dibuat.');
    }

    public function newOfferVersion(
        Consultation $consultation,
        Penawaran $offer,
        PenawaranService $service,
    ): RedirectResponse {
        $this->ensureConsultationEditable($consultation);
        abort_unless($offer->id_konsultasi === $consultation->getKey(), 404);
        $newOffer = $service->buatVersiBaru($offer);

        return to_route('admin.consultations.show', $consultation)
            ->with('status', 'Draf penawaran versi '.$newOffer->versi.' berhasil dibuat dari versi sebelumnya.');
    }

    public function sendOffer(
        Request $request,
        Consultation $consultation,
        Penawaran $offer,
        PenawaranService $service,
    ): RedirectResponse {
        $this->ensureConsultationEditable($consultation);
        abort_unless($offer->id_konsultasi === $consultation->getKey(), 404);
        $admin = $request->user();
        abort_unless($admin instanceof User, 403);
        $service->kirim($offer, $admin);

        return to_route('admin.consultations.show', $consultation)
            ->with('status', 'Penawaran berhasil dikirim kepada klien.');
    }

    public function downloadPdf(Consultation $consultation, Penawaran $offer): Response
    {
        abort_unless($offer->id_konsultasi === $consultation->getKey(), 404);
        $offer->load(['consultation', 'details', 'days', 'photos']);
        $pdf = Pdf::loadView('pdf.proposal', ['offer' => $offer, 'isPdf' => true]);
        $filename = 'Proposal-'.Str::slug($offer->judul ?: 'empirise').'-v'.$offer->versi.'.pdf';

        return $pdf->download($filename);
    }

    public function previewProposal(Consultation $consultation, Penawaran $offer): View
    {
        abort_unless($offer->id_konsultasi === $consultation->getKey(), 404);
        $offer->load(['consultation', 'details', 'days', 'photos']);

        return view('pdf.proposal', ['offer' => $offer, 'isPdf' => false]);
    }

    public function uploadLogo(Request $request, Consultation $consultation, Penawaran $offer): RedirectResponse
    {
        $this->ensureConsultationEditable($consultation);
        abort_unless($offer->id_konsultasi === $consultation->getKey(), 404);
        abort_unless($offer->status === PenawaranStatus::Draft, 404);
        $request->validate([
            'logo' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ], [
            'logo.required' => 'Pilih berkas logo untuk diunggah.',
            'logo.image' => 'Berkas harus berupa gambar.',
            'logo.max' => 'Ukuran logo maksimal 2MB.',
        ]);

        $path = $request->file('logo')->store('proposals/logos', 'public');
        $offer->update(['logo_path' => $path]);

        return to_route('admin.consultations.show', $consultation)
            ->with('status', 'Logo klien berhasil diunggah untuk proposal ini.');
    }

    public function uploadPhoto(Request $request, Consultation $consultation, Penawaran $offer): RedirectResponse
    {
        $this->ensureConsultationEditable($consultation);
        abort_unless($offer->id_konsultasi === $consultation->getKey(), 404);
        abort_unless($offer->status === PenawaranStatus::Draft, 404);
        $validated = $request->validate([
            'foto' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'jenis' => ['required', Rule::in(['sampul', 'destinasi', 'galeri'])],
            'nama_destinasi' => ['nullable', 'string', 'max:150'],
            'keterangan' => ['nullable', 'string', 'max:200'],
        ], [
            'foto.required' => 'Pilih berkas foto untuk diunggah.',
            'foto.max' => 'Ukuran foto maksimal 2MB.',
            'jenis.in' => 'Jenis foto tidak valid.',
        ]);

        $path = $request->file('foto')->store('proposals/photos', 'public');
        if (! is_string($path)) {
            throw new RuntimeException('Foto proposal gagal disimpan.');
        }

        $existingPhoto = null;
        if ($validated['jenis'] !== 'galeri') {
            $existingPhoto = $offer->photos()
                ->where('jenis', $validated['jenis'])
                ->when(
                    $validated['jenis'] === 'destinasi',
                    fn ($query) => $query->where('nama_destinasi', $validated['nama_destinasi'] ?? null),
                )
                ->first();
        }

        if ($existingPhoto !== null) {
            $previousPath = $existingPhoto->path;
            $existingPhoto->update([
                'nama_destinasi' => $validated['nama_destinasi'] ?? null,
                'keterangan' => $validated['keterangan'] ?? null,
                'path' => $path,
            ]);
            $this->deletePhotoFileIfUnreferenced($previousPath);
        } else {
            $offer->photos()->create([
                'jenis' => $validated['jenis'],
                'nama_destinasi' => $validated['nama_destinasi'] ?? null,
                'keterangan' => $validated['keterangan'] ?? null,
                'path' => $path,
                'urutan' => (int) $offer->photos()->max('urutan') + 1,
            ]);
        }

        return to_route('admin.consultations.show', $consultation)
            ->with('status', 'Foto proposal berhasil ditambahkan atau diperbarui.');
    }

    public function updatePhoto(
        Request $request,
        Consultation $consultation,
        Penawaran $offer,
        PenawaranFoto $photo,
    ): JsonResponse|RedirectResponse {
        $this->ensureConsultationEditable($consultation);
        abort_unless($offer->id_konsultasi === $consultation->getKey(), 404);
        abort_unless($offer->status === PenawaranStatus::Draft, 404);
        abort_unless($photo->id_penawaran === $offer->getKey(), 404);

        $validated = $request->validate([
            'foto' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'nama_destinasi' => ['nullable', 'string', 'max:150'],
            'keterangan' => ['nullable', 'string', 'max:200'],
        ], [
            'foto.image' => 'Berkas harus berupa gambar.',
            'foto.max' => 'Ukuran foto maksimal 2MB.',
        ]);

        $previousPath = $photo->path;
        if ($request->hasFile('foto')) {
            $path = $request->file('foto')->store('proposals/photos', 'public');
            if (! is_string($path)) {
                throw new RuntimeException('Foto proposal gagal disimpan.');
            }

            $validated['path'] = $path;
        }

        $photo->update(collect($validated)->except('foto')->all());
        if (isset($validated['path'])) {
            $this->deletePhotoFileIfUnreferenced($previousPath);
        }

        if ($request->expectsJson()) {
            return response()->json(['status' => 'Gambar proposal berhasil diperbarui.']);
        }

        return to_route('admin.consultations.show', $consultation)
            ->with('status', 'Gambar proposal berhasil diperbarui.');
    }

    public function deletePhoto(Consultation $consultation, Penawaran $offer, PenawaranFoto $photo): RedirectResponse
    {
        $this->ensureConsultationEditable($consultation);
        abort_unless($offer->id_konsultasi === $consultation->getKey(), 404);
        abort_unless($offer->status === PenawaranStatus::Draft, 404);
        abort_unless($photo->id_penawaran === $offer->getKey(), 404);

        $path = $photo->path;
        $photo->delete();
        $this->deletePhotoFileIfUnreferenced($path);

        return to_route('admin.consultations.show', $consultation)
            ->with('status', 'Foto berhasil dihapus dari proposal.');
    }

    private function deletePhotoFileIfUnreferenced(string $path): void
    {
        if (
            ! PenawaranFoto::query()->where('path', $path)->exists()
            && ! Penawaran::query()->where('logo_path', $path)->exists()
            && Storage::disk('public')->exists($path)
        ) {
            Storage::disk('public')->delete($path);
        }
    }

    public function storeReply(
        StoreConsultationReplyRequest $request,
        Consultation $consultation,
    ): JsonResponse|RedirectResponse {
        $this->ensureConsultationEditable($consultation);
        [$reply, $emailLog] = DB::transaction(function () use ($request, $consultation): array {
            $reply = $consultation->replies()->create([
                'id_pengirim' => $request->user()->getKey(),
                'pesan' => $request->validated('pesan'),
            ]);

            $consultation->update(['status' => KonsultasiStatus::Dibalas]);

            $emailLog = $consultation->emailLogs()->create([
                'jenis' => 'balasan_konsultasi',
                'ke_email' => $consultation->email,
                'subjek' => 'Balasan baru untuk konsultasi Anda',
            ]);

            return [$reply, $emailLog];
        });

        SendConsultationReplyNotification::dispatch($emailLog->getKey(), $reply->getKey());

        if ($request->expectsJson()) {
            return response()->json([
                'reply' => [
                    'message' => $reply->pesan,
                    'sent_at' => $reply->created_at->toISOString(),
                    'time' => $reply->created_at->format('H:i'),
                ],
                'message_count' => $consultation->replies()->count(),
            ], 201);
        }

        return to_route('admin.consultations.show', $consultation)
            ->with('status', 'Balasan tersimpan dan email notifikasi dijadwalkan.');
    }

    public function updateStatus(Request $request, Consultation $consultation): RedirectResponse
    {
        $validated = $request->validate([
            'status' => [
                'required',
                'string',
                Rule::in(array_column(KonsultasiStatus::cases(), 'value')),
            ],
        ], [
            'status.required' => 'Pilih status konsultasi.',
            'status.in' => 'Status konsultasi tidak valid.',
        ]);

        $consultation->update(['status' => $validated['status']]);

        return back()->with('status', 'Status konsultasi berhasil diperbarui.');
    }

    public function reopen(Consultation $consultation): RedirectResponse
    {
        if (! $consultation->status->isCancelled()) {
            return back()->with('status', 'Konsultasi sudah dalam status aktif.');
        }

        $hasSentOffer = $consultation->offers()
            ->where('status', '!=', PenawaranStatus::Draft->value)
            ->exists();
        $hasAdminReply = $consultation->replies()
            ->whereHas('sender', fn ($query) => $query->where('role', UserRole::Admin->value))
            ->exists();

        $restoredStatus = match (true) {
            $hasSentOffer => KonsultasiStatus::Penawaran,
            $hasAdminReply => KonsultasiStatus::Dibalas,
            default => KonsultasiStatus::Baru,
        };

        $consultation->update(['status' => $restoredStatus]);

        return to_route('admin.consultations.show', $consultation)
            ->with('status', 'Konsultasi dibuka kembali dengan status '.$restoredStatus->label().'.');
    }

    public function storeMeeting(Request $request, Consultation $consultation): RedirectResponse
    {
        $this->ensureConsultationEditable($consultation);
        $validated = $request->validate([
            'tanggal_pertemuan' => ['required', 'date'],
            'tempat_atau_link' => ['required', 'string', 'max:190'],
            'hasil_diskusi' => ['required', 'string', 'max:2000'],
        ], [
            'tanggal_pertemuan.required' => 'Tanggal pertemuan wajib diisi.',
            'tempat_atau_link.required' => 'Tempat atau tautan pertemuan wajib diisi.',
            'hasil_diskusi.required' => 'Hasil diskusi wajib diisi.',
        ]);

        $consultation->meetings()->create([
            'id_admin' => $request->user()?->getKey(),
            'tanggal_pertemuan' => $validated['tanggal_pertemuan'],
            'tempat_atau_link' => $validated['tempat_atau_link'],
            'hasil_diskusi' => $validated['hasil_diskusi'],
        ]);

        return back()->with('status', 'Jadwal pertemuan dan hasil diskusi berhasil dicatat.');
    }

    public function storeQuickOffer(
        Request $request,
        Consultation $consultation,
        PenawaranService $service,
    ): RedirectResponse {
        $this->ensureConsultationEditable($consultation);
        abort_unless($consultation->id_klien !== null, 422, 'Penawaran hanya dapat dibuat untuk konsultasi yang tertaut ke klien.');

        $validated = $request->validate([
            'catatan_admin' => ['nullable', 'string', 'max:5000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.nama_item' => ['required', 'string', 'max:190'],
            'items.*.jumlah' => ['required', 'numeric', 'min:0.01', 'max:999999'],
            'items.*.harga_satuan' => ['required', 'integer', 'min:1', 'max:999999999999'],
        ], [
            'items.required' => 'Minimal satu komponen penawaran wajib diisi.',
            'items.*.nama_item.required' => 'Nama komponen wajib diisi.',
            'items.*.jumlah.required' => 'Jumlah komponen wajib diisi.',
            'items.*.harga_satuan.required' => 'Harga satuan wajib lebih dari nol.',
            'items.*.harga_satuan.min' => 'Harga satuan wajib lebih dari nol.',
        ]);

        $admin = $request->user();
        abort_unless($admin instanceof User, 403);

        $durasi = max(1, min(7, (int) ($consultation->durasi_hari ?: 1)));
        $days = collect(range(1, $durasi))->map(fn (int $day): array => [
            'judul' => 'Hari '.$day.': '.($day === 1 ? 'Kedatangan & Pembukaan' : ($day === $durasi ? 'Penutupan & Kepulangan' : 'Kegiatan Utama')),
            'isi' => 'Aktivitas terkoordinasi dan kunjungan program sesuai kesepakatan dengan tim '.$consultation->nama.'.',
        ])->all();

        $draft = $consultation->offers()
            ->where('status', PenawaranStatus::Draft)
            ->first();

        if ($draft === null) {
            $draft = $service->buat(
                $consultation,
                collect($validated['items'])->map(fn (array $item): array => [
                    'nama_item' => $item['nama_item'],
                    'jumlah' => $item['jumlah'],
                    'satuan' => 'unit',
                    'harga_satuan' => (int) $item['harga_satuan'],
                    'asal' => 'manual',
                ])->all(),
                $validated['catatan_admin'] ?? null,
                [
                    'judul' => 'Penawaran '.$consultation->layanan.($consultation->instansi ? ' - '.$consultation->instansi : ''),
                    'pemahaman' => $consultation->cerita_kebutuhan ?: ('Rencana perjalanan '.$consultation->layanan.' untuk '.$consultation->nama.'.'),
                    'days' => $days,
                ],
            );
        } else {
            DB::transaction(function () use ($draft, $validated, $service): void {
                $draft->update([
                    'catatan_admin' => $validated['catatan_admin'] ?? null,
                ]);
                $draft->details()->delete();

                foreach (array_values($validated['items']) as $index => $item) {
                    $draft->details()->create([
                        'urutan' => $index + 1,
                        'nama_item' => $item['nama_item'],
                        'jumlah' => $item['jumlah'],
                        'satuan' => 'unit',
                        'harga_satuan' => (int) $item['harga_satuan'],
                        'asal' => 'manual',
                    ]);
                }

                $service->hitungTotal($draft);
            });
        }

        $service->kirim($draft->fresh(), $admin);

        return back()->with('status', 'Penawaran versi '.$draft->versi.' berhasil dikirim kepada klien.');
    }

    private function ensureConsultationEditable(Consultation $consultation): void
    {
        abort_if(
            $consultation->status->isCancelled(),
            422,
            'Konsultasi berstatus Dibatalkan (arsip). Buka kembali konsultasi jika perlu mengirim pesan atau penawaran baru.',
        );
    }

    /**
     * @return \Illuminate\Support\Collection<int, Consultation>
     */
    private function sidebarThreads(?Consultation $current = null): \Illuminate\Support\Collection
    {
        $activeThreads = Consultation::query()
            ->with('latestReply.sender')
            ->withCount('replies')
            ->where('status', '!=', KonsultasiStatus::Batal->value)
            ->orderByRaw("CASE WHEN status IN ('baru', 'dibalas') THEN 0 ELSE 1 END")
            ->latest('updated_at')
            ->latest('id_konsultasi')
            ->limit(12)
            ->get();

        $cancelledThreads = Consultation::query()
            ->with('latestReply.sender')
            ->withCount('replies')
            ->where('status', KonsultasiStatus::Batal->value)
            ->latest('updated_at')
            ->latest('id_konsultasi')
            ->limit(8)
            ->get();

        $threads = $activeThreads->concat($cancelledThreads);

        if ($current instanceof Consultation && ! $threads->contains('id_konsultasi', $current->getKey())) {
            $threads = $threads->prepend($current);
        }

        return $threads->values();
    }
}
