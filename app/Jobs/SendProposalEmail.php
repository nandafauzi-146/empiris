<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\PenawaranStatus;
use App\Mail\ProposalNotification;
use App\Models\EmailLog;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class SendProposalEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [60, 300, 900];

    public function __construct(
        public int $emailLogId,
        public ?string $encryptedShareToken = null,
    ) {}

    public function handle(): void
    {
        $emailLog = EmailLog::query()
            ->with(['offer.consultation', 'offer.details', 'offer.days', 'offer.photos'])
            ->findOrFail($this->emailLogId);

        if ($emailLog->status === 'terkirim') {
            return;
        }

        $offer = $emailLog->offer;
        abort_if($offer === null, 404, 'Proposal untuk email tidak ditemukan.');
        if (
            in_array($emailLog->jenis, ['proposal_pengingat', 'proposal_tidak_dibuka'], true)
            && (
                $offer->status !== PenawaranStatus::Dikirim
                || $offer->hasNewerVersion()
                || (
                    $emailLog->jenis === 'proposal_tidak_dibuka'
                    && $offer->accesses()->where('jenis', 'buka')->exists()
                )
            )
        ) {
            $emailLog->update([
                'status' => 'dibatalkan',
                'error' => 'Pengingat tidak dikirim karena proposal sudah ditanggapi atau dibuka.',
            ]);

            return;
        }

        $shareToken = $this->encryptedShareToken === null
            ? null
            : Crypt::decryptString($this->encryptedShareToken);

        Mail::to($emailLog->ke_email)->send(
            new ProposalNotification($offer, $emailLog->jenis, $shareToken),
        );

        $emailLog->update([
            'status' => 'terkirim',
            'terkirim_at' => now(),
            'error' => null,
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        if ($exception === null) {
            return;
        }

        EmailLog::query()
            ->whereKey($this->emailLogId)
            ->update([
                'status' => 'gagal',
                'error' => Str::limit($exception->getMessage(), 1000),
            ]);
    }
}
