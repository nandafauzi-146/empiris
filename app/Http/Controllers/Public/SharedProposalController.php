<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\PenawaranTautan;
use App\Services\PenawaranService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SharedProposalController extends Controller
{
    public function show(Request $request, string $token, PenawaranService $service): View
    {
        $link = PenawaranTautan::query()
            ->where('token_hash', hash('sha256', $token))
            ->with(['client', 'offer.consultation', 'offer.details', 'offer.days', 'offer.photos'])
            ->firstOrFail();
        abort_unless($link->isActive() && $link->offer->status->value !== 'draft', 404);

        $service->recordAccess(
            $link->offer,
            'buka_tautan',
            null,
            (int) $link->getKey(),
            $request->ip(),
        );

        return view('pdf.proposal', [
            'offer' => $link->offer,
            'isPdf' => false,
            'mode' => 'shared',
            'sharedClientName' => $link->client->name,
        ]);
    }
}
