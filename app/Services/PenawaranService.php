<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\KonsultasiStatus;
use App\Enums\PenawaranStatus;
use App\Jobs\SendProposalEmail;
use App\Models\Consultation;
use App\Models\DetailPenawaran;
use App\Models\EmailLog;
use App\Models\PaymentTerm;
use App\Models\Penawaran;
use App\Models\PenawaranTautan;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PenawaranService
{
    public function __construct(private AdminAuditLogger $auditLogger) {}

    /**
     * Buat penawaran / proposal baru untuk konsultasi.
     *
     * @param  array<int, array{nama_item: string, deskripsi?: ?string, jumlah: numeric, satuan: string, harga_satuan?: ?int, asal?: string}>  $details
     * @param  array<string, mixed>  $proposalData
     */
    public function buat(
        Consultation $consultation,
        array $details,
        ?string $catatanAdmin = null,
        array $proposalData = []
    ): Penawaran {
        return DB::transaction(function () use ($consultation, $details, $catatanAdmin, $proposalData): Penawaran {
            $lockedConsultation = Consultation::query()
                ->lockForUpdate()
                ->findOrFail($consultation->getKey());
            $existingDraft = $lockedConsultation->offers()
                ->where('status', PenawaranStatus::Draft)
                ->first();

            if ($existingDraft !== null) {
                return $existingDraft->load(['details', 'days', 'photos']);
            }

            $latestVersion = (int) Penawaran::query()
                ->where('id_konsultasi', $lockedConsultation->getKey())
                ->lockForUpdate()
                ->max('versi');

            $configProposal = config('empirise.proposal', []);

            $offer = Penawaran::query()->create([
                'id_konsultasi' => $lockedConsultation->getKey(),
                'versi' => $latestVersion + 1,
                'status' => PenawaranStatus::Draft,
                'judul' => $proposalData['judul'] ?? ('Penawaran '.$consultation->layanan),
                'pemahaman' => $proposalData['pemahaman'] ?? null,
                'catatan_admin' => $catatanAdmin,
                'cakupan_termasuk' => $proposalData['cakupan_termasuk'] ?? ($configProposal['cakupan_termasuk'] ?? null),
                'cakupan_tidak' => $proposalData['cakupan_tidak'] ?? ($configProposal['cakupan_tidak'] ?? null),
                'keselamatan' => $proposalData['keselamatan'] ?? ($configProposal['keselamatan'] ?? null),
                'syarat' => $proposalData['syarat'] ?? ($configProposal['syarat'] ?? null),
                'berlaku_hari' => $proposalData['berlaku_hari'] ?? ($configProposal['berlaku_hari'] ?? 14),
                'logo_path' => $proposalData['logo_path'] ?? null,
                'total' => 0,
            ]);

            foreach (array_values($details) as $index => $detail) {
                $offer->details()->create([
                    'urutan' => $index + 1,
                    'nama_item' => $detail['nama_item'],
                    'deskripsi' => $detail['deskripsi'] ?? null,
                    'jumlah' => $detail['jumlah'],
                    'satuan' => $detail['satuan'],
                    'harga_satuan' => $detail['harga_satuan'] ?? null,
                    'asal' => $detail['asal'] ?? 'manual',
                ]);
            }

            if (! empty($proposalData['days']) && is_array($proposalData['days'])) {
                foreach (array_values($proposalData['days']) as $dIndex => $day) {
                    if (! empty($day['judul']) || ! empty($day['isi'])) {
                        $offer->days()->create([
                            'urutan' => $dIndex + 1,
                            'judul' => mb_substr((string) ($day['judul'] ?? 'Hari '.($dIndex + 1)), 0, 60),
                            'isi' => (string) ($day['isi'] ?? ''),
                        ]);
                    }
                }
            }

            $this->hitungTotal($offer);

            return $offer->fresh(['details', 'days', 'photos']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function simpanDraf(Penawaran $offer, array $data): Penawaran
    {
        return DB::transaction(function () use ($offer, $data): Penawaran {
            $lockedOffer = Penawaran::query()->lockForUpdate()->findOrFail($offer->getKey());
            abort_unless($lockedOffer->status === PenawaranStatus::Draft, 403);

            $lockedOffer->update([
                'judul' => $data['judul'],
                'pemahaman' => $data['pemahaman'],
                'cakupan_termasuk' => $data['cakupan_termasuk'] ?? null,
                'cakupan_tidak' => $data['cakupan_tidak'] ?? null,
                'keselamatan' => $data['keselamatan'] ?? null,
                'syarat' => $data['syarat'] ?? null,
                'berlaku_hari' => $data['berlaku_hari'],
            ]);

            $lockedOffer->details()->delete();
            foreach (array_values($data['items'] ?? []) as $index => $item) {
                $lockedOffer->details()->create([
                    'urutan' => $index + 1,
                    'nama_item' => $item['nama_item'],
                    'deskripsi' => $item['deskripsi'] ?? null,
                    'jumlah' => $item['jumlah'],
                    'satuan' => $item['satuan'],
                    'harga_satuan' => $item['harga_satuan'] ?? null,
                    'asal' => 'manual',
                ]);
            }

            $lockedOffer->days()->delete();
            foreach (array_values($data['days'] ?? []) as $index => $day) {
                if (filled($day['judul'] ?? null) || filled($day['isi'] ?? null)) {
                    $lockedOffer->days()->create([
                        'urutan' => $index + 1,
                        'judul' => mb_substr((string) ($day['judul'] ?? 'Hari '.($index + 1)), 0, 60),
                        'isi' => (string) ($day['isi'] ?? ''),
                    ]);
                }
            }

            $this->hitungTotal($lockedOffer);

            return $lockedOffer->fresh(['details', 'days', 'photos']);
        });
    }

    public function kirim(Penawaran $offer, User $admin): void
    {
        DB::transaction(function () use ($offer, $admin): void {
            $lockedOffer = Penawaran::query()
                ->with('consultation')
                ->lockForUpdate()
                ->findOrFail($offer->getKey());
            abort_unless($lockedOffer->status === PenawaranStatus::Draft, 409);

            $errors = [];
            if (blank($lockedOffer->judul)) {
                $errors['judul'] = 'Judul proposal wajib diisi.';
            }
            if (blank($lockedOffer->pemahaman)) {
                $errors['pemahaman'] = 'Pemahaman kebutuhan wajib diisi.';
            }
            if ($lockedOffer->details()->doesntExist()) {
                $errors['items'] = 'Minimal satu rincian biaya wajib diisi.';
            } elseif ($lockedOffer->hasEmptyPrice()) {
                $errors['items'] = 'Setiap rincian biaya harus memiliki harga lebih dari nol.';
            }
            $days = $lockedOffer->days()->get();
            if ($days->isEmpty() || $days->every(fn ($day): bool => blank($day->isi))) {
                $errors['days'] = 'Rencana kegiatan minimal satu hari wajib diisi.';
            }

            $this->hitungTotal($lockedOffer);
            if ($lockedOffer->total <= 0) {
                $errors['items'] = 'Total investasi harus lebih dari nol.';
            }
            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }

            $lockedOffer->update([
                'status' => PenawaranStatus::Dikirim,
                'dikirim_at' => now(),
                'dikirim_oleh' => $admin->getKey(),
                'berlaku_sampai' => today()->addDays($lockedOffer->berlaku_hari),
            ]);
            $lockedOffer->consultation()->update(['status' => KonsultasiStatus::Penawaran]);

            $lockedOffer->consultation->replies()->create([
                'id_pengirim' => $admin->getKey(),
                'pesan' => 'Proposal versi '.$lockedOffer->versi.' dikirim.',
                'is_system' => true,
            ]);

            $this->auditLogger->record(
                $admin,
                'kirim_proposal',
                'penawaran',
                (int) $lockedOffer->getKey(),
                ['status' => PenawaranStatus::Draft->value],
                ['status' => PenawaranStatus::Dikirim->value, 'versi' => $lockedOffer->versi],
            );

            $this->scheduleEmail(
                $lockedOffer,
                'proposal_dikirim',
                $lockedOffer->consultation->email,
                'Proposal kegiatan Anda (versi '.$lockedOffer->versi.')',
                'penawaran:'.$lockedOffer->getKey().':dikirim',
            );
        });
    }

    public function setujui(Penawaran $offer, User $client): Project
    {
        return DB::transaction(function () use ($offer, $client): Project {
            $lockedOffer = Penawaran::query()
                ->with('consultation')
                ->lockForUpdate()
                ->findOrFail($offer->getKey());

            abort_unless(
                $lockedOffer->status === PenawaranStatus::Dikirim
                && $lockedOffer->consultation->id_klien === $client->getKey(),
                409,
            );
            abort_if(
                $lockedOffer->hasNewerVersion()
                    || ($lockedOffer->berlaku_sampai !== null && $lockedOffer->berlaku_sampai->lt(today())),
                409,
                'Proposal sudah tidak dapat disetujui. Hubungi Empirise untuk pembaruan.',
            );

            $lockedOffer->update([
                'status' => PenawaranStatus::Disetujui,
                'ditanggapi_at' => now(),
                'disetujui_at' => now(),
            ]);
            $lockedOffer->consultation()->update(['status' => KonsultasiStatus::Deal]);

            $consultation = $lockedOffer->consultation;
            $start = $consultation->tanggal_rencana ?? now()->toDateString();
            $duration = max(1, (int) ($consultation->durasi_hari ?? 1));

            $project = Project::query()->create([
                'id_penawaran' => $lockedOffer->getKey(),
                'id_konsultasi' => $consultation->getKey(),
                'id_klien' => $client->getKey(),
                'nama' => $lockedOffer->judul,
                'tgl_mulai' => $start,
                'tgl_selesai' => date('Y-m-d', strtotime($start.' +'.($duration - 1).' days')),
                'status' => 'terjadwal',
                'total_nilai' => $lockedOffer->total,
            ]);
            $project->update(['nomor_proyek' => 'PR-'.str_pad((string) $project->id_proyek, 4, '0', STR_PAD_LEFT)]);

            $firstTerm = intdiv($project->total_nilai * 30, 100);
            $secondTerm = intdiv($project->total_nilai * 40, 100);
            $amounts = [$firstTerm, $secondTerm, $project->total_nilai - $firstTerm - $secondTerm];
            $names = ['Termin 1 - Uang muka 30%', 'Termin 2 - 40%', 'Termin 3 - Pelunasan 30%'];

            foreach ($amounts as $index => $amount) {
                PaymentTerm::query()->create([
                    'id_proyek' => $project->getKey(),
                    'urutan' => $index + 1,
                    'nama' => $names[$index],
                    'nominal' => $amount,
                    'jatuh_tempo' => $project->tgl_mulai,
                    'status' => 'belum_bayar',
                ]);
            }

            $consultation->replies()->create([
                'id_pengirim' => $client->getKey(),
                'pesan' => 'Proposal versi '.$lockedOffer->versi.' disetujui. Proyek '.$project->nomor_proyek.' telah dijadwalkan.',
                'is_system' => true,
            ]);

            $this->auditLogger->record(
                $client,
                'setujui_proposal',
                'penawaran',
                (int) $lockedOffer->getKey(),
                ['status' => PenawaranStatus::Dikirim->value],
                ['status' => PenawaranStatus::Disetujui->value, 'id_proyek' => $project->getKey()],
            );

            $this->scheduleEmail(
                $lockedOffer,
                'proposal_disetujui',
                $consultation->email,
                'Penawaran disetujui, kegiatan Anda terjadwal',
                'penawaran:'.$lockedOffer->getKey().':deal:klien',
            );
            $this->scheduleEmail(
                $lockedOffer,
                'proposal_deal_admin',
                (string) config('services.empirise.admin_email'),
                'Proposal disetujui oleh '.$consultation->nama,
                'penawaran:'.$lockedOffer->getKey().':deal:admin',
            );

            return $project;
        });
    }

    public function mintaRevisi(Penawaran $offer, User $client, string $catatan): void
    {
        DB::transaction(function () use ($offer, $client, $catatan): void {
            $lockedOffer = Penawaran::query()->with('consultation')->lockForUpdate()->findOrFail($offer->getKey());
            abort_unless(
                $lockedOffer->status === PenawaranStatus::Dikirim
                && $lockedOffer->consultation->id_klien === $client->getKey(),
                409,
            );
            $lockedOffer->update([
                'status' => PenawaranStatus::Revisi,
                'catatan_klien' => $catatan,
                'ditanggapi_at' => now(),
            ]);
            $lockedOffer->consultation()->update(['status' => KonsultasiStatus::Dibalas]);
            $lockedOffer->consultation->replies()->create([
                'id_pengirim' => $client->getKey(),
                'pesan' => $catatan,
            ]);
            $this->scheduleEmail(
                $lockedOffer,
                'proposal_revisi',
                (string) config('services.empirise.admin_email'),
                'Permintaan revisi dari '.$lockedOffer->consultation->nama.' (versi '.$lockedOffer->versi.')',
                'penawaran:'.$lockedOffer->getKey().':revisi',
            );
        });
    }

    public function tolak(Penawaran $offer, User $client, ?string $catatan = null): void
    {
        DB::transaction(function () use ($offer, $client, $catatan): void {
            $lockedOffer = Penawaran::query()->with('consultation')->lockForUpdate()->findOrFail($offer->getKey());
            abort_unless(
                $lockedOffer->status === PenawaranStatus::Dikirim
                && $lockedOffer->consultation->id_klien === $client->getKey(),
                409,
            );
            $lockedOffer->update([
                'status' => PenawaranStatus::Ditolak,
                'catatan_klien' => $catatan,
                'ditanggapi_at' => now(),
            ]);
            $lockedOffer->consultation()->update(['status' => KonsultasiStatus::Batal]);
            $lockedOffer->consultation->replies()->create([
                'id_pengirim' => $client->getKey(),
                'pesan' => $catatan ?: 'Proposal versi '.$lockedOffer->versi.' ditolak.',
            ]);
            $this->scheduleEmail(
                $lockedOffer,
                'proposal_ditolak',
                (string) config('services.empirise.admin_email'),
                'Proposal ditolak oleh '.$lockedOffer->consultation->nama,
                'penawaran:'.$lockedOffer->getKey().':ditolak',
            );
        });
    }

    /**
     * Buat versi baru proposal dari proposal sebelumnya yang direvisi/dikirim.
     * Menyalin seluruh isi proposal, rincian biaya, hari kegiatan, dan foto (R12, CHG-06).
     */
    public function buatVersiBaru(Penawaran $lama): Penawaran
    {
        return DB::transaction(function () use ($lama): Penawaran {
            abort_unless(
                in_array($lama->status, [PenawaranStatus::Revisi, PenawaranStatus::Dikirim], true),
                409,
            );

            $lockedConsultation = Consultation::query()
                ->lockForUpdate()
                ->findOrFail($lama->id_konsultasi);
            $existingDraft = $lockedConsultation->offers()
                ->where('status', PenawaranStatus::Draft)
                ->first();
            if ($existingDraft !== null) {
                return $existingDraft->load(['details', 'days', 'photos']);
            }

            $latestVersion = (int) Penawaran::query()
                ->where('id_konsultasi', $lama->id_konsultasi)
                ->lockForUpdate()
                ->max('versi');

            $baru = Penawaran::query()->create([
                'id_konsultasi' => $lama->id_konsultasi,
                'versi' => $latestVersion + 1,
                'versi_induk_id' => $lama->getKey(),
                'status' => PenawaranStatus::Draft,
                'judul' => $lama->judul,
                'pemahaman' => $lama->pemahaman,
                'catatan_admin' => $lama->catatan_admin,
                'cakupan_termasuk' => $lama->cakupan_termasuk,
                'cakupan_tidak' => $lama->cakupan_tidak,
                'keselamatan' => $lama->keselamatan,
                'syarat' => $lama->syarat,
                'berlaku_hari' => $lama->berlaku_hari,
                'logo_path' => $lama->logo_path,
                'total' => 0,
            ]);

            foreach ($lama->details as $detail) {
                $baru->details()->create([
                    'urutan' => $detail->urutan,
                    'nama_item' => $detail->nama_item,
                    'deskripsi' => $detail->deskripsi,
                    'jumlah' => $detail->jumlah,
                    'satuan' => $detail->satuan,
                    'harga_satuan' => $detail->harga_satuan,
                    'asal' => $detail->asal,
                ]);
            }

            foreach ($lama->days as $day) {
                $baru->days()->create([
                    'urutan' => $day->urutan,
                    'judul' => $day->judul,
                    'isi' => $day->isi,
                ]);
            }

            foreach ($lama->photos as $photo) {
                $baru->photos()->create([
                    'jenis' => $photo->jenis,
                    'nama_destinasi' => $photo->nama_destinasi,
                    'path' => $photo->path,
                    'keterangan' => $photo->keterangan,
                    'urutan' => $photo->urutan,
                ]);
            }

            $this->hitungTotal($baru);

            return $baru->fresh(['details', 'days', 'photos']);
        });
    }

    private function hitungTotal(Penawaran $offer): void
    {
        $total = $offer->details()
            ->get(['jumlah', 'harga_satuan'])
            ->sum(fn (DetailPenawaran $detail): int => (int) round((float) $detail->jumlah * (int) $detail->harga_satuan));

        $offer->update(['total' => $total]);
    }

    public function recordAccess(
        Penawaran $offer,
        string $type,
        ?User $user,
        ?int $linkId,
        ?string $ip,
    ): void {
        if (
            $type === 'buka'
            && $user !== null
            && $offer->accesses()
                ->where('jenis', 'buka')
                ->where('id_user', $user->getKey())
                ->where('created_at', '>=', now()->subMinutes(5))
                ->exists()
        ) {
            return;
        }

        $offer->accesses()->create([
            'jenis' => $type,
            'id_user' => $user?->getKey(),
            'tautan_id' => $linkId,
            'ip_hash' => hash('sha256', (string) $ip),
            'created_at' => now(),
        ]);
    }

    /**
     * @return array{link: PenawaranTautan, token: string}
     */
    public function buatTautan(Penawaran $offer, User $client, string $email): array
    {
        return DB::transaction(function () use ($offer, $client, $email): array {
            $lockedOffer = Penawaran::query()
                ->with('consultation')
                ->lockForUpdate()
                ->findOrFail($offer->getKey());
            abort_unless(
                $lockedOffer->status !== PenawaranStatus::Draft
                && $lockedOffer->consultation->id_klien === $client->getKey()
                && ! $lockedOffer->hasNewerVersion(),
                404,
            );

            $shareCount = $lockedOffer->shareLinks()
                ->where('created_at', '>=', now()->subDay())
                ->count();
            abort_if(
                $shareCount >= (int) config('empirise.proposal.limits.share_per_day', 10),
                429,
                'Batas pembuatan tautan harian tercapai.',
            );

            $token = Str::random(40);
            $link = $lockedOffer->shareLinks()->create([
                'id_klien' => $client->getKey(),
                'ke_email' => $email,
                'token_hash' => hash('sha256', $token),
                'kedaluwarsa_at' => now()->addDays(
                    (int) config('empirise.proposal.shared_link_expiry_days', 7),
                ),
            ]);

            $emailLog = $this->createEmailLog(
                $lockedOffer,
                'proposal_diteruskan',
                $email,
                'Penawaran kegiatan dari '.$client->name,
                'penawaran:'.$lockedOffer->getKey().':tautan:'.$link->getKey(),
            );
            if ($emailLog->wasRecentlyCreated) {
                SendProposalEmail::dispatch(
                    (int) $emailLog->getKey(),
                    Crypt::encryptString($token),
                )->afterCommit();
            }

            return ['link' => $link, 'token' => $token];
        });
    }

    public function kirimUlangEmail(Penawaran $offer): void
    {
        abort_unless($offer->status === PenawaranStatus::Dikirim, 409);
        $recentEmail = $offer->consultation->emailLogs()
            ->where('id_penawaran', $offer->getKey())
            ->whereIn('jenis', ['proposal_dikirim', 'proposal_kirim_ulang'])
            ->where('created_at', '>=', now()->subHour())
            ->exists();
        abort_if($recentEmail, 429, 'Email proposal hanya dapat dikirim ulang satu kali per jam.');

        $reference = 'penawaran:'.$offer->getKey().':kirim-ulang:'.now()->startOfHour()->timestamp;
        $emailLog = $this->createEmailLog(
            $offer,
            'proposal_kirim_ulang',
            $offer->consultation->email,
            'Proposal kegiatan Anda (versi '.$offer->versi.')',
            $reference,
        );
        if ($emailLog->wasRecentlyCreated) {
            SendProposalEmail::dispatch((int) $emailLog->getKey())->afterCommit();
        }
    }

    private function scheduleEmail(
        Penawaran $offer,
        string $type,
        string $recipient,
        string $subject,
        string $reference,
    ): void {
        if ($recipient === '') {
            report(new \RuntimeException('Email penerima proposal belum dikonfigurasi.'));

            return;
        }

        $emailLog = $this->createEmailLog($offer, $type, $recipient, $subject, $reference);
        if ($emailLog->wasRecentlyCreated) {
            SendProposalEmail::dispatch((int) $emailLog->getKey())->afterCommit();
        }
    }

    private function createEmailLog(
        Penawaran $offer,
        string $type,
        string $recipient,
        string $subject,
        string $reference,
    ): EmailLog {
        return EmailLog::query()->firstOrCreate(
            [
                'id_konsultasi' => $offer->id_konsultasi,
                'jenis' => $type,
                'referensi' => $reference,
                'ke_email' => $recipient,
            ],
            [
                'id_penawaran' => $offer->getKey(),
                'subjek' => $subject,
                'status' => 'terjadwal',
                'jadwal_kirim' => now(),
            ],
        );
    }
}
