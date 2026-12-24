<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->safe()->only(['email', 'password']);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi tidak cocok.',
            ]);
        }

        $request->session()->regenerate();

        if ($request->user()->role === UserRole::Admin) {
            return to_route('admin.dashboard');
        }

        if (! $request->user()->hasVerifiedEmail()) {
            return to_route('verification.notice');
        }

        $request->user()->claimGuestConsultations();

        $pendingAction = $request->session()->get('pending_action');

        if (is_array($pendingAction) && ($pendingAction['type'] ?? null) === 'pesan') {
            return to_route('account.orders.resume')
                ->with('status', 'Selamat datang! Rencana konsultasi Anda dilanjutkan.');
        }

        if ($pending = $request->session()->pull('pending_action')) {
            $targetUrl = $pending['redirect_url'] ?? route('account.consultations.index');

            return redirect()->to($targetUrl)->with('status', 'Selamat datang! Tindakan pemesanan Anda dilanjutkan.');
        }

        return redirect()->intended(route('account.consultations.index'));
    }

    public function destroy(Request $request): RedirectResponse|JsonResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json([
                'redirect' => route('login'),
            ]);
        }

        return to_route('home');
    }
}
