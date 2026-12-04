<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\PenawaranStatus;
use App\Jobs\SendProposalEmail;
use App\Models\EmailLog;
use App\Models\Penawaran;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('app:send-proposal-reminders')]
#[Description('Kirim pengingat untuk proposal yang belum ditanggapi.')]
class SendProposalReminders extends Command
{
    public function handle(): int
    {
        Penawaran::query()
            ->with(['consultation', 'accesses'])
            ->where('status', PenawaranStatus::Dikirim)
            ->whereNotNull('dikirim_at')
            ->chunkById(100, function ($offers): void {
                foreach ($offers as $offer) {
                    if ($offer->hasNewerVersion()) {
                        continue;
                    }

                    $this->sendUnopenedNotice($offer);
                    $this->sendResponseReminder($offer);
                    $this->notifyExpiredProposal($offer);
                }
            });

        return self::SUCCESS;
    }

    private function sendUnopenedNotice(Penawaran $offer): void
    {
        $days = (int) config('empirise.proposal.reminders.unopened_after_days', 2);
        $wasOpened = $offer->accesses->contains(fn ($access): bool => $access->jenis === 'buka');
        if ($wasOpened || $offer->dikirim_at->gt(now()->subDays($days))) {
            return;
        }

        $this->queueEmail(
            $offer,
            'proposal_tidak_dibuka',
            $offer->consultation->email,
            'penawaran:'.$offer->getKey().':tidak-dibuka',
        );
    }

    private function sendResponseReminder(Penawaran $offer): void
    {
        $maximumReminders = (int) config('empirise.proposal.reminders.max_count', 2);
        $reminderCount = $offer->consultation->emailLogs()
            ->where('id_penawaran', $offer->getKey())
            ->where('jenis', 'proposal_pengingat')
            ->count();
        if ($reminderCount >= $maximumReminders) {
            return;
        }

        $lastReminder = $offer->consultation->emailLogs()
            ->where('id_penawaran', $offer->getKey())
            ->where('jenis', 'proposal_pengingat')
            ->latest('created_at')
            ->first();
        $sentAt = $lastReminder?->created_at ?? $offer->dikirim_at;
        $days = (int) config('empirise.proposal.reminders.first_after_days', 3);
        if ($sentAt->gt(now()->subDays($days))) {
            return;
        }

        $this->queueEmail(
            $offer,
            'proposal_pengingat',
            $offer->consultation->email,
            'penawaran:'.$offer->getKey().':pengingat:'.($reminderCount + 1),
        );
    }

    private function notifyExpiredProposal(Penawaran $offer): void
    {
        if ($offer->berlaku_sampai === null || ! $offer->berlaku_sampai->lt(today())) {
            return;
        }

        $this->queueEmail(
            $offer,
            'proposal_kedaluwarsa',
            (string) config('services.empirise.admin_email'),
            'penawaran:'.$offer->getKey().':kedaluwarsa',
        );
    }

    private function queueEmail(Penawaran $offer, string $type, string $recipient, string $reference): void
    {
        DB::transaction(function () use ($offer, $type, $recipient, $reference): void {
            $emailLog = EmailLog::query()->firstOrCreate(
                [
                    'id_konsultasi' => $offer->id_konsultasi,
                    'jenis' => $type,
                    'referensi' => $reference,
                    'ke_email' => $recipient,
                ],
                [
                    'id_penawaran' => $offer->getKey(),
                    'subjek' => $type,
                    'status' => 'terjadwal',
                    'jadwal_kirim' => now(),
                ],
            );

            if ($emailLog->wasRecentlyCreated) {
                SendProposalEmail::dispatch((int) $emailLog->getKey())->afterCommit();
            }
        });
    }
}
