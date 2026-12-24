<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterUserRequest;
use App\Models\User;
use App\Services\EmailVerificationOtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(
        RegisterUserRequest $request,
        EmailVerificationOtpService $verification,
    ): RedirectResponse {
        $user = User::create([
            ...$request->safe()->only(['name', 'email', 'phone', 'password']),
            'role' => 'klien',
        ]);

        $verification->send($user);
        Auth::login($user);
        $request->session()->regenerate();

        if ($verification->lastDeliveryFailed) {
            return to_route('verification.notice')->withErrors([
                'delivery' => 'Akun dibuat, namun email OTP gagal dikirim. Periksa konfigurasi pengiriman email lalu klik kirim ulang.',
            ]);
        }

        return to_route('verification.notice')
            ->with('status', 'Pendaftaran berhasil. Kode OTP telah dikirim ke email Anda.');
    }
}
