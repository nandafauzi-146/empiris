@extends('layouts.public')

@section('title', 'Lupa kata sandi — Empirise Jalan-Jalan')
@section('meta_description', 'Minta kode OTP untuk mengatur ulang kata sandi akun Empirise.')

@section('content')
    <div class="auth-main">
        <section class="auth-stage page-shell" aria-label="Lupa kata sandi">
            <div class="auth-card auth-card-verification">
                <aside class="auth-visual auth-visual-verification">
                    <span class="auth-visual-star" aria-hidden="true">*</span>
                    <div class="auth-visual-copy">
                        <p>Pemulihan akses akun</p>
                        <h1>Kembalikan akses akunmu dengan kode OTP sekali pakai</h1>
                    </div>
                    <p class="auth-verification-caption">
                        <span aria-hidden="true">01</span>
                        <span>Kirim OTP · Verifikasi identitas via email</span>
                    </p>
                </aside>

                <div class="auth-panel">
                    <span class="auth-panel-mark" aria-hidden="true">*</span>
                    <p class="auth-verification-eyebrow">KEAMANAN AKUN</p>
                    <h2>Atur ulang kata sandi</h2>
                    <p class="auth-description">
                        Masukkan email akun Anda. Jika terdaftar, kami akan mengirim kode OTP 6 angka ke email Anda.
                    </p>
                    @if (session('status'))
                        <p class="account-status" role="status">{{ session('status') }}</p>
                    @endif
                    <form class="auth-form" action="{{ route('password.email') }}" method="POST">
                        @csrf
                        <div class="form-field">
                            <label for="email">Email</label>
                            <input id="email" name="email" type="email" autocomplete="email"
                                   autocorrect="off" autocapitalize="none" spellcheck="false"
                                   placeholder="nama@email.com" value="{{ old('email') }}" required autofocus
                                   aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                                   @error('email') aria-describedby="email-error" @enderror>
                            @error('email')
                                <p id="email-error" class="form-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                        <button class="button-primary auth-submit" type="submit" data-submit-loading="Mengirim OTP...">Kirim kode OTP</button>
                        <p class="auth-switch">
                            Sudah punya kode OTP? <a href="{{ route('password.reset') }}">Masukkan kode</a>
                        </p>
                        <p class="auth-switch">
                            Ingat kata sandi? <a href="{{ route('login') }}">Masuk ke akun</a>
                        </p>
                    </form>
                </div>
            </div>
        </section>
    </div>
@endsection
