<?php

declare(strict_types=1);

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateProfileRequest;
use App\Services\EmailVerificationOtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('account.profile.edit', [
            'user' => $request->user(),
        ]);
    }

    public function update(
        UpdateProfileRequest $request,
        EmailVerificationOtpService $verification,
    ): RedirectResponse {
        $user = $request->user();
        $profile = $request->validated();
        $emailChanged = $user->email !== $profile['email'];

        $user->fill($profile);

        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($emailChanged) {
            $verification->send($user);

            if ($verification->lastDeliveryFailed) {
                return to_route('verification.notice')->withErrors([
                    'delivery' => 'Email profil diperbarui, namun email OTP gagal dikirim. Periksa konfigurasi pengiriman email lalu klik kirim ulang.',
                ]);
            }

            return to_route('verification.notice')
                ->with('status', 'Email profil diperbarui. Verifikasi alamat email baru Anda.');
        }

        return to_route('account.profile.edit')
            ->with('status', 'Profil berhasil diperbarui.');
    }
}
