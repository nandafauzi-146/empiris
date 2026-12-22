@extends('layouts.public')

@section('title', 'Verifikasi email — Empirise Jalan-Jalan')
@section('meta_description', 'Verifikasi alamat email untuk mengamankan akun Empirise Anda.')

@section('content')
    <div class="auth-main">
        <section class="auth-stage page-shell" aria-label="Verifikasi email">
            <div class="auth-card auth-card-verification">
                <aside class="auth-visual auth-visual-verification">
                    <span class="auth-visual-star" aria-hidden="true">*</span>
                    <div class="auth-visual-copy">
                        <p>Langkah terakhir sebelum mulai</p>
                        <h1>Pastikan akunmu aman dan siap untuk perjalanan berikutnya</h1>
                    </div>
                    <p class="auth-verification-caption">
                        <span aria-hidden="true">01</span>
                        <span>Verifikasi email · Keamanan akun</span>
                    </p>
                </aside>

                <div class="auth-panel">
                    <span class="auth-panel-mark" aria-hidden="true">*</span>
                    <p class="auth-verification-eyebrow">KEAMANAN AKUN</p>
                    <h2>Verifikasi email</h2>
                    <p class="auth-description">
                        Kode 6 angka telah dikirim ke <strong>{{ auth()->user()->email }}</strong>.
                        Masukkan kode untuk melanjutkan. Kode berlaku {{ config('empirise.email_verification_otp.expiry_minutes') }} menit.
                    </p>
                    @if (session('status'))
                        <p class="account-status" role="status">{{ session('status') }}</p>
                    @endif
                    @error('delivery')
                        <p class="form-error" role="alert">{{ $message }}</p>
                    @enderror
                    <form class="auth-form" action="{{ route('verification.verify') }}" method="POST">
                        @csrf
                        <div class="form-field">
                            <label for="otp">Kode verifikasi</label>
                            <input class="auth-otp-input" id="otp" name="otp" type="text" inputmode="numeric" autocomplete="one-time-code"
                                   autocorrect="off" autocapitalize="none" spellcheck="false"
                                   pattern="[0-9]{6}" maxlength="6" minlength="6" required autofocus
                                   data-otp-input
                                   aria-invalid="{{ $errors->has('otp') ? 'true' : 'false' }}"
                                   placeholder="••••••" aria-describedby="otp-help">
                            @error('otp')
                                <p class="form-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                        <p class="auth-verification-note" id="otp-help">
                            Periksa juga folder spam. Kode hanya bisa digunakan sekali, dengan maksimal
                            {{ config('empirise.email_verification_otp.max_attempts') }} kali percobaan.
                        </p>
                        <button class="button-primary auth-submit" type="submit" data-submit-loading="Memverifikasi...">Verifikasi dan lanjutkan</button>
                    </form>
                    <div class="auth-verification-actions">
                        <form action="{{ route('verification.send') }}" method="POST">
                            @csrf
                            <button
                                class="auth-text-button"
                                type="submit"
                                data-otp-resend-button
                                data-cooldown="{{ $resendCooldownSeconds ?? 0 }}"
                                data-submit-loading="Mengirim ulang..."
                            >
                                Kirim ulang kode OTP
                            </button>
                        </form>
                        <span aria-hidden="true">·</span>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button class="auth-text-button auth-text-button-muted" type="submit">Keluar</button>
                        </form>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
