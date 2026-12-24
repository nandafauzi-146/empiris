<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\EmailVerificationOtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EmailVerificationOtpController extends Controller
{
    public function notice(Request $request): View
    {
        $user = $request->user();
        $verification = $user instanceof User
            ? DB::table('email_verification_otps')->where('user_id', $user->getKey())->first()
            : null;
        $resendCooldownSeconds = $verification !== null && now()->isBefore($verification->resend_available_at)
            ? max(0, (int) ceil(now()->diffInSeconds($verification->resend_available_at, false)))
            : 0;

        return view('auth.verify-email', [
            'resendCooldownSeconds' => $resendCooldownSeconds,
        ]);
    }

    public function verify(Request $request, EmailVerificationOtpService $service): RedirectResponse
    {
        $request->merge([
            'otp' => (string) preg_replace('/\s+/', '', (string) $request->input('otp')),
        ]);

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

        if ($service->lastDeliveryFailed) {
            return back()->withErrors([
                'delivery' => 'Gagal mengirim email OTP. Periksa konfigurasi mail server atau log aplikasi, lalu coba kirim ulang.',
            ]);
        }

        return back()->with('status', 'Kode OTP baru telah dikirim ke email Anda.');
    }
}
