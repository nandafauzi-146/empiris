<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\EmailVerificationOtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailVerificationOtpController extends Controller
{
    public function notice(): View
    {
        return view('auth.verify-email');
    }

    public function verify(Request $request, EmailVerificationOtpService $service): RedirectResponse
    {
        $validated = $request->validate([
            'otp' => ['required', 'string', 'regex:/^\d{6}$/'],
        ], [
            'otp.required' => 'Kode OTP wajib diisi.',
            'otp.regex' => 'Kode OTP harus terdiri dari 6 angka.',
        ]);

        $user = $request->user();
        abort_unless($user instanceof User, 403);

        if (! $service->verify($user, $validated['otp'])) {
            return back()->withErrors([
                'otp' => 'Kode OTP tidak valid atau kedaluwarsa. Periksa kode atau minta kode baru.',
            ]);
        }

        $user->refresh();
        $pending = $request->session()->get('pending_action');

        if (is_array($pending) && ($pending['type'] ?? null) === 'pesan') {
            return to_route('account.orders.resume')
                ->with('status', 'Email berhasil diverifikasi. Rencana konsultasi Anda dilanjutkan.');
        }

        if ($pending = $request->session()->pull('pending_action')) {
            $targetUrl = $pending['redirect_url'] ?? route('account.consultations.index');

            return redirect()->to($targetUrl)
                ->with('status', 'Email berhasil diverifikasi. Konsultasi dan tindakan pemesanan Anda sudah dilanjutkan.');
        }

        return to_route('account.consultations.index')
            ->with('status', 'Email berhasil diverifikasi. Konsultasi Anda sudah ditautkan ke akun.');
    }

    public function resend(Request $request, EmailVerificationOtpService $service): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        if ($user->hasVerifiedEmail()) {
            return to_route('account.consultations.index');
        }

        if (! $service->send($user, isResend: true)) {
            return back()->withErrors([
                'otp' => 'Tunggu '.config('empirise.email_verification_otp.resend_seconds').' detik sebelum meminta kode OTP baru.',
            ]);
        }

        return back()->with('status', 'Kode OTP baru telah dikirim ke email Anda.');
    }
}
