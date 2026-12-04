<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\SendPasswordResetLinkRequest;
use App\Services\PasswordResetOtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(
        SendPasswordResetLinkRequest $request,
        PasswordResetOtpService $service,
    ): RedirectResponse {
        $email = (string) $request->validated('email');
        $service->send($email);
        $request->session()->put('password_reset_email', $email);

        return to_route('password.reset')->with(
            'status',
            'Jika alamat email terdaftar, kode OTP reset kata sandi telah dikirim.',
        );
    }
}
