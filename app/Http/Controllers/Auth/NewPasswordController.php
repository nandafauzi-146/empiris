<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Services\PasswordResetOtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NewPasswordController extends Controller
{
    public function create(Request $request): View
    {
        return view('auth.reset-password', [
            'email' => (string) $request->session()->get('password_reset_email', ''),
        ]);
    }

    public function store(
        ResetPasswordRequest $request,
        PasswordResetOtpService $service,
    ): RedirectResponse {
        $validated = $request->validated();

        if (! $service->reset($validated['email'], $validated['otp'], $validated['password'])) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'otp' => 'Kode OTP tidak valid atau sudah kedaluwarsa. Periksa kode atau minta kode baru.',
                ]);
        }

        $request->session()->forget('password_reset_email');

        return to_route('login')->with('status', 'Kata sandi berhasil diubah. Silakan masuk.');
    }
}
