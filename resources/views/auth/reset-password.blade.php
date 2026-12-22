@extends('layouts.public')

@section('title', 'Kata sandi baru — Empirise Jalan-Jalan')
@section('meta_description', 'Masukkan kode OTP dan atur kata sandi baru untuk akun Empirise Anda.')

@section('content')
    <div class="auth-main">
        <section class="auth-stage page-shell" aria-label="Buat kata sandi baru">
            <div class="auth-card auth-card-verification">
                <aside class="auth-visual auth-visual-verification">
                    <span class="auth-visual-star" aria-hidden="true">*</span>
                    <div class="auth-visual-copy">
                        <p>Langkah terakhir pemulihan akun</p>
                        <h1>Masukkan kode OTP dari email dan buat kata sandi baru</h1>
                    </div>
                    <p class="auth-verification-caption">
                        <span aria-hidden="true">02</span>
                        <span>Reset kata sandi · OTP berlaku {{ config('empirise.email_verification_otp.expiry_minutes', 10) }} menit</span>
                    </p>
                </aside>

                <div class="auth-panel">
                    <span class="auth-panel-mark" aria-hidden="true">*</span>
                    <p class="auth-verification-eyebrow">KEAMANAN AKUN</p>
                    <h2>Buat kata sandi baru</h2>
                    <p class="auth-description">
                        @if (filled(old('email', $email)))
                            Kode OTP 6 angka telah dikirim ke <strong>{{ old('email', $email) }}</strong>.
                        @else
                            Masukkan email, kode OTP 6 angka dari email Anda, dan kata sandi baru.
                        @endif
                    </p>
                    @if (session('status'))
                        <p class="account-status" role="status">{{ session('status') }}</p>
                    @endif
                    <form class="auth-form" action="{{ route('password.update') }}" method="POST">
                        @csrf
                        <div class="form-field">
                            <label for="email">Email</label>
                            <input id="email" name="email" type="email" autocomplete="email"
                                   autocorrect="off" autocapitalize="none" spellcheck="false"
                                   placeholder="nama@email.com" value="{{ old('email', $email) }}" required
                                   aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                                   @error('email') aria-describedby="email-error" @enderror>
                            @error('email')
                                <p id="email-error" class="form-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-field">
                            <label for="otp">Kode OTP</label>
                            <p class="auth-verification-note" id="otp-help">
                                6 angka dari email Anda. Berlaku {{ config('empirise.email_verification_otp.expiry_minutes', 10) }} menit, maksimal {{ config('empirise.email_verification_otp.max_attempts', 5) }} kali percobaan.
                            </p>
                            <input class="auth-otp-input" id="otp" name="otp" type="text" inputmode="numeric" autocomplete="one-time-code"
                                   autocorrect="off" autocapitalize="none" spellcheck="false"
                                   data-otp-input
                                   pattern="[0-9]{6}" maxlength="6" minlength="6" required autofocus
                                   placeholder="••••••" aria-invalid="{{ $errors->has('otp') ? 'true' : 'false' }}"
                                   aria-describedby="{{ $errors->has('otp') ? 'otp-help otp-error' : 'otp-help' }}">
                            @error('otp')
                                <p id="otp-error" class="form-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-field">
                            <label for="password">Kata sandi baru</label>
                            <div class="auth-password-field">
                                <input id="password" name="password" type="password" autocomplete="new-password"
                                       placeholder="Minimal 8 karakter" minlength="8" required
                                       aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                                       @error('password') aria-describedby="password-error" @enderror>
                                <button class="auth-password-toggle" type="button" aria-label="Tampilkan kata sandi" aria-pressed="false" data-password-toggle="password">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>
                                </button>
                            </div>
                            @error('password')
                                <p id="password-error" class="form-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-field">
                            <label for="password_confirmation">Ulangi kata sandi</label>
                            <div class="auth-password-field">
                                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password"
                                       placeholder="Ulangi kata sandi baru" minlength="8" required>
                                <button class="auth-password-toggle" type="button" aria-label="Tampilkan kata sandi" aria-pressed="false" data-password-toggle="password_confirmation">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>
                                </button>
                            </div>
                        </div>
                        <button class="button-primary auth-submit" type="submit" data-submit-loading="Menyimpan...">Simpan kata sandi baru</button>
                    </form>

                    <div class="auth-verification-actions">
                        @if (filled(old('email', $email)))
                            <form action="{{ route('password.email') }}" method="POST">
                                @csrf
                                <input type="hidden" name="email" value="{{ old('email', $email) }}">
                                <button class="auth-text-button" type="submit">Kirim ulang kode OTP</button>
                            </form>
                            <span aria-hidden="true">·</span>
                        @endif
                        <a class="auth-text-button auth-text-button-muted" href="{{ route('password.request') }}">Ganti email</a>
                        <span aria-hidden="true">·</span>
                        <a class="auth-text-button auth-text-button-muted" href="{{ route('login') }}">Masuk</a>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection
