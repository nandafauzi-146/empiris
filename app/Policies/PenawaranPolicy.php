<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\KonsultasiStatus;
use App\Enums\PenawaranStatus;
use App\Enums\UserRole;
use App\Models\Penawaran;
use App\Models\User;

class PenawaranPolicy
{
    public function view(User $user, Penawaran $offer): bool
    {
        if ($user->role === UserRole::Admin) {
            return true;
        }

        return $user->role === UserRole::Klien
            && $offer->status !== PenawaranStatus::Draft
            && $offer->consultation->id_klien === $user->getKey();
    }

    public function update(User $user, Penawaran $offer): bool
    {
        return $user->role === UserRole::Admin
            && $offer->status === PenawaranStatus::Draft
            && ! $offer->consultation->status->isCancelled();
    }

    public function send(User $user, Penawaran $offer): bool
    {
        return $this->update($user, $offer);
    }

    public function tanggapi(User $user, Penawaran $offer): bool
    {
        return $user->role === UserRole::Klien
            && $offer->consultation->id_klien === $user->getKey()
            && ! $offer->consultation->status->isCancelled()
            && $offer->status === PenawaranStatus::Dikirim
            && ! $offer->hasNewerVersion();
    }
}
