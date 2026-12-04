<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\PenawaranStatus;
use App\Http\Controllers\Controller;
use App\Models\DetailPenawaran;
use App\Models\Penawaran;
use App\Models\PenawaranFoto;
use App\Models\PenawaranHari;
use App\Models\User;
use App\Services\PenawaranService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class ProposalController extends Controller
{
    public function show(Penawaran $offer): View
    {
        $offer->load([
            'consultation.client',
            'details',
            'days',
            'photos',
            'accesses.user',
            'versions',
            'shareLinks.accesses',
        ]);
        Gate::authorize($offer->status === PenawaranStatus::Draft ? 'update' : 'view', $offer);

        if ($offer->status === PenawaranStatus::Draft) {
            return view('admin.proposals.edit', [
                'offer' => $offer,
                'conflictVersion' => $offer->updated_at?->toISOString(),
            ]);
        }

        return view('admin.proposals.show', [
            'offer' => $offer,
            'versions' => $offer->consultation->offers()->reorder('versi')->get(),
            'openCount' => $offer->accesses->where('jenis', 'buka')->count(),
            'lastOpenedAt' => $offer->accesses
                ->where('jenis', 'buka')
                ->sortByDesc('created_at')
                ->first()?->created_at,
            'pdfDownloadCount' => $offer->accesses->where('jenis', 'unduh_pdf')->count(),
            'emailLogs' => $offer->consultation->emailLogs()
                ->where('id_penawaran', $offer->getKey())
                ->latest('created_at')
                ->get(),
        ]);
    }

    public function update(Request $request, Penawaran $offer, PenawaranService $service): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $offer);
        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:190'],
            'pemahaman' => ['nullable', 'string', 'max:5000'],
            'cakupan_termasuk' => ['nullable', 'string', 'max:5000'],
            'cakupan_tidak' => ['nullable', 'string', 'max:5000'],
            'keselamatan' => ['nullable', 'string', 'max:5000'],
            'syarat' => ['nullable', 'string', 'max:5000'],
            'berlaku_hari' => ['required', 'integer', 'min:1', 'max:365'],
            'updated_at' => ['nullable', 'date'],
            'days' => ['nullable', 'array', 'max:30'],
            'days.*.judul' => ['nullable', 'string', 'max:60'],
            'days.*.isi' => ['nullable', 'string', 'max:5000'],
            'items' => ['nullable', 'array', 'max:50'],
            'items.*.nama_item' => ['required', 'string', 'max:190'],
            'items.*.deskripsi' => ['nullable', 'string', 'max:2000'],
            'items.*.jumlah' => ['required', 'numeric', 'min:0.01', 'max:999999'],
            'items.*.satuan' => ['required', 'string', 'max:30'],
            'items.*.harga_satuan' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
        ], [
            'judul.required' => 'Judul proposal wajib diisi.',
            'berlaku_hari.required' => 'Masa berlaku proposal wajib diisi.',
            'items.*.nama_item.required' => 'Nama komponen biaya wajib diisi.',
            'items.*.jumlah.required' => 'Jumlah komponen biaya wajib diisi.',
            'items.*.satuan.required' => 'Satuan komponen biaya wajib diisi.',
        ]);

        $conflictWarning = isset($validated['updated_at'])
            && $offer->updated_at?->toISOString() !== $validated['updated_at'];
        $savedOffer = $service->simpanDraf($offer, $validated);

        if ($request->expectsJson()) {
            return response()->json([
                'updated_at' => $savedOffer->updated_at?->toISOString(),
                'conflict_warning' => $conflictWarning
                    ? 'Draf juga diubah admin lain. Perubahan terakhir telah disimpan.'
                    : null,
            ]);
        }

        return to_route('admin.offers.show', $savedOffer)
            ->with('status', 'Draf proposal berhasil disimpan.');
    }

    public function preview(Request $request, Penawaran $offer): View
    {
        Gate::authorize('view', $offer);
        $validated = $request->validate([
            'judul' => ['nullable', 'string', 'max:190'],
            'pemahaman' => ['nullable', 'string', 'max:5000'],
            'cakupan_termasuk' => ['nullable', 'string', 'max:5000'],
            'cakupan_tidak' => ['nullable', 'string', 'max:5000'],
            'keselamatan' => ['nullable', 'string', 'max:5000'],
            'syarat' => ['nullable', 'string', 'max:5000'],
            'berlaku_hari' => ['nullable', 'integer', 'min:1', 'max:365'],
            'days' => ['nullable', 'array', 'max:30'],
            'days.*.judul' => ['nullable', 'string', 'max:60'],
            'days.*.isi' => ['nullable', 'string', 'max:5000'],
            'items' => ['nullable', 'array', 'max:50'],
            'items.*.nama_item' => ['nullable', 'string', 'max:190'],
            'items.*.deskripsi' => ['nullable', 'string', 'max:2000'],
            'items.*.jumlah' => ['nullable', 'numeric', 'min:0.01', 'max:999999'],
            'items.*.satuan' => ['nullable', 'string', 'max:30'],
            'items.*.harga_satuan' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
        ]);

        $offer->load(['consultation', 'photos']);
        $previewOffer = clone $offer;
        $previewOffer->fill(collect($validated)->only([
            'judul', 'pemahaman', 'cakupan_termasuk', 'cakupan_tidak', 'keselamatan', 'syarat', 'berlaku_hari',
        ])->all());
        $items = collect($validated['items'] ?? [])
            ->filter(fn (array $item): bool => filled($item['nama_item'] ?? null))
            ->map(fn (array $item): DetailPenawaran => new DetailPenawaran($item))
            ->values();
        $days = collect($validated['days'] ?? [])
            ->filter(fn (array $day): bool => filled($day['judul'] ?? null) || filled($day['isi'] ?? null))
            ->map(fn (array $day): PenawaranHari => new PenawaranHari($day))
            ->values();
        $previewOffer->setRelation('details', $items);
        $previewOffer->setRelation('days', $days);
        $previewOffer->setAttribute('total', (int) $items->sum(
            fn (DetailPenawaran $item): int => (int) round((float) $item->jumlah * (int) $item->harga_satuan),
        ));

        return view('pdf.proposal', [
            'offer' => $previewOffer,
            'isPdf' => false,
            'mode' => 'preview',
        ]);
    }

    public function uploadPhoto(Request $request, Penawaran $offer): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $offer);
        $validated = $request->validate([
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'jenis' => ['required', Rule::in(['logo', 'sampul', 'destinasi', 'galeri'])],
            'nama_destinasi' => ['nullable', 'string', 'max:150'],
            'keterangan' => ['nullable', 'string', 'max:200'],
        ], [
            'foto.required' => 'Pilih gambar untuk diunggah.',
            'foto.image' => 'Berkas harus berupa gambar.',
            'foto.max' => 'Ukuran gambar maksimal 2 MB.',
            'jenis.in' => 'Jenis gambar tidak valid.',
        ]);

        $path = $request->file('foto')->store('proposals/photos', 'public');
        if (! is_string($path)) {
            throw new RuntimeException('Gambar proposal gagal disimpan.');
        }

        if ($validated['jenis'] === 'logo') {
            $previousPath = $offer->logo_path;
            $offer->update(['logo_path' => $path]);
            $this->deleteIfUnreferenced($previousPath);
        } else {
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
                    'path' => $path,
                    'nama_destinasi' => $validated['nama_destinasi'] ?? null,
                    'keterangan' => $validated['keterangan'] ?? null,
                ]);
                $this->deleteIfUnreferenced($previousPath);
            } else {
                $offer->photos()->create([
                    'jenis' => $validated['jenis'],
                    'nama_destinasi' => $validated['nama_destinasi'] ?? null,
                    'keterangan' => $validated['keterangan'] ?? null,
                    'path' => $path,
                    'urutan' => (int) $offer->photos()->max('urutan') + 1,
                ]);
            }
        }

        if ($request->expectsJson()) {
            return response()->json(['status' => 'Gambar proposal berhasil diperbarui.']);
        }

        return to_route('admin.offers.show', $offer)
            ->with('status', 'Gambar proposal berhasil diperbarui.');
    }

    public function deleteLogo(Request $request, Penawaran $offer): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $offer);
        $path = $offer->logo_path;
        $offer->update(['logo_path' => null]);
        $this->deleteIfUnreferenced($path);

        if ($request->expectsJson()) {
            return response()->json(['status' => 'Logo berhasil dihapus dari proposal.']);
        }

        return to_route('admin.offers.show', $offer)
            ->with('status', 'Logo berhasil dihapus dari proposal.');
    }

    public function deletePhoto(Request $request, Penawaran $offer, PenawaranFoto $photo): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $offer);
        abort_unless($photo->id_penawaran === $offer->getKey(), 404);
        $path = $photo->path;
        $photo->delete();
        $this->deleteIfUnreferenced($path);

        if ($request->expectsJson()) {
            return response()->json(['status' => 'Gambar proposal berhasil dihapus.']);
        }

        return to_route('admin.offers.show', $offer)
            ->with('status', 'Gambar proposal berhasil dihapus.');
    }

    public function send(Request $request, Penawaran $offer, PenawaranService $service): RedirectResponse
    {
        Gate::authorize('send', $offer);
        $admin = $request->user();
        abort_unless($admin instanceof User, 403);
        $service->kirim($offer, $admin);

        return to_route('admin.offers.show', $offer)
            ->with('status', 'Proposal berhasil dikirim kepada klien.');
    }

    public function resend(Penawaran $offer, PenawaranService $service): RedirectResponse
    {
        Gate::authorize('view', $offer);
        $service->kirimUlangEmail($offer);

        return to_route('admin.offers.show', $offer)
            ->with('status', 'Email proposal masuk antrean pengiriman ulang.');
    }

    public function newVersion(Penawaran $offer, PenawaranService $service): RedirectResponse
    {
        Gate::authorize('view', $offer);
        $newOffer = $service->buatVersiBaru($offer);

        return to_route('admin.offers.show', $newOffer)
            ->with('status', 'Draf proposal versi '.$newOffer->versi.' berhasil dibuat.');
    }

    public function downloadPdf(Request $request, Penawaran $offer): Response
    {
        Gate::authorize('view', $offer);
        $offer->load(['consultation', 'details', 'days', 'photos']);
        $pdf = Pdf::loadView('pdf.proposal', ['offer' => $offer, 'isPdf' => true, 'mode' => 'pdf']);
        $filename = 'Proposal-'.Str::slug($offer->consultation->nomor_konsultasi).'-V'.$offer->versi.'.pdf';

        return $request->boolean('inline')
            ? $pdf->stream($filename)
            : $pdf->download($filename);
    }

    private function deleteIfUnreferenced(?string $path): void
    {
        if (
            $path !== null
            && ! PenawaranFoto::query()->where('path', $path)->exists()
            && ! Penawaran::query()->where('logo_path', $path)->exists()
            && Storage::disk('public')->exists($path)
        ) {
            Storage::disk('public')->delete($path);
        }
    }
}
