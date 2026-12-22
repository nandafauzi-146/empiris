<?php

declare(strict_types=1);

namespace App\Http\Controllers\Account;

use App\Enums\PenawaranStatus;
use App\Http\Controllers\Controller;
use App\Models\Penawaran;
use App\Models\PenawaranTautan;
use App\Models\User;
use App\Services\PenawaranService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProposalController extends Controller
{
    public function show(Request $request, Penawaran $offer, PenawaranService $service): View
    {
        $client = $request->user();
        abort_unless($client instanceof User, 403);
        $offer = Penawaran::query()
            ->whereHas('consultation', fn ($query) => $query->where('id_klien', $client->getKey()))
            ->whereKey($offer->getKey())
            ->where('status', '!=', 'draft')
            ->with(['consultation.client', 'details', 'days', 'photos', 'project.terms', 'shareLinks'])
            ->firstOrFail();
        Gate::authorize('view', $offer);
        $service->recordAccess($offer, 'buka', $client, null, $request->ip());
        $newerOffer = $offer->consultation->offers()
            ->where('versi', '>', $offer->versi)
            ->where('status', '!=', PenawaranStatus::Draft)
            ->orderByDesc('versi')
            ->first();

        return view('pdf.proposal', [
            'offer' => $offer,
            'isPdf' => false,
            'mode' => 'client',
            'hasNewerVersion' => $offer->hasNewerVersion(),
            'newerOffer' => $newerOffer,
        ]);
    }

    public function share(
        Request $request,
        Penawaran $offer,
        PenawaranService $service,
    ): RedirectResponse {
        $client = $request->user();
        abort_unless($client instanceof User, 403);
        $offer = Penawaran::query()
            ->whereHas('consultation', fn ($query) => $query->where('id_klien', $client->getKey()))
            ->where('status', '!=', 'draft')
            ->findOrFail($offer->getKey());
        Gate::authorize('view', $offer);
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ], [
            'email.required' => 'Email penerima wajib diisi.',
            'email.email' => 'Masukkan alamat email penerima yang valid.',
        ]);
        $service->buatTautan($offer, $client, $validated['email']);

        return to_route('account.offers.show', $offer)
            ->with('status', 'Tautan baca-saja berhasil dikirim kepada penerima.');
    }

    public function revokeLink(Request $request, PenawaranTautan $link): RedirectResponse
    {
        $ownedLink = PenawaranTautan::query()
            ->where('id_klien', $request->user()->getKey())
            ->whereHas('offer', fn ($query) => $query
                ->where('status', '!=', 'draft')
                ->whereHas('consultation', fn ($consultation) => $consultation
                    ->where('id_klien', $request->user()->getKey())))
            ->findOrFail($link->getKey());
        $ownedLink->update(['dicabut_at' => now()]);

        return to_route('account.offers.show', $ownedLink->offer)
            ->with('status', 'Tautan proposal berhasil dicabut.');
    }
}
