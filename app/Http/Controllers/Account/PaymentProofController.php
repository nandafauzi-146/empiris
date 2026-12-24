<?php

declare(strict_types=1);

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\PaymentTerm;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class PaymentProofController extends Controller
{
    public function store(Request $request, PaymentTerm $term): RedirectResponse
    {
        $client = $request->user();
        abort_unless($client instanceof User, 403);

        $ownedTerm = PaymentTerm::query()
            ->whereHas('project', fn ($query) => $query->where('id_klien', $client->getKey()))
            ->findOrFail($term->getKey());
        $validated = $request->validate([
            'bukti' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ], [
            'bukti.required' => 'Berkas bukti pembayaran wajib dipilih.',
            'bukti.image' => 'Bukti harus berupa gambar (JPG atau PNG).',
            'bukti.mimes' => 'Bukti harus berupa gambar JPG atau PNG.',
            'bukti.max' => 'Ukuran bukti maksimal 2 MB.',
        ]);

        abort_if($ownedTerm->status === 'lunas', 409, 'Termin ini sudah lunas.');
        $path = $validated['bukti']->store('bukti-pembayaran');
        if (! is_string($path)) {
            throw new RuntimeException('Bukti pembayaran gagal disimpan.');
        }

        $previousPath = null;
        try {
            DB::transaction(function () use ($client, $ownedTerm, $path, &$previousPath): void {
                $lockedTerm = PaymentTerm::query()
                    ->whereHas('project', fn ($query) => $query->where('id_klien', $client->getKey()))
                    ->lockForUpdate()
                    ->findOrFail($ownedTerm->getKey());
                abort_if($lockedTerm->status === 'lunas', 409, 'Termin ini sudah lunas.');

                $previousPath = $lockedTerm->bukti_path;
                $lockedTerm->update([
                    'status' => 'menunggu_verifikasi',
                    'bukti_path' => $path,
                ]);
            });
        } catch (Throwable $exception) {
            if (! Storage::delete($path)) {
                report(new RuntimeException('Bukti pembayaran gagal dihapus setelah transaksi gagal.'));
            }

            throw $exception;
        }

        if ($previousPath !== null && ! Storage::delete($previousPath)) {
            report(new RuntimeException('Bukti pembayaran sebelumnya gagal dihapus setelah penggantian.'));
        }

        return to_route('account.projects.index')
            ->with('status', 'Bukti pembayaran berhasil diunggah dan menunggu verifikasi admin.');
    }
}
