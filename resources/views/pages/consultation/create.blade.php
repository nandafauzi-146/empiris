@extends('layouts.public')

@section('title', 'Mulai Konsultasi — Empirise Jalan-Jalan')
@section('meta_description', 'Ceritakan rencana Anda, AI kami memahami dulu kebutuhannya sebelum Anda mengirim konsultasi resmi ke tim Empirise.')

@section('content')
    <div class="public-page">
        @if (session('consultation_number'))
            <section class="bg-white pt-8 pb-4 dark:bg-[#0d0d11]">
                <div class="page-shell max-w-4xl mx-auto px-4 sm:px-6">
                    <div class="consultation-success" role="status" aria-live="polite">
                        <div class="consultation-success-icon" aria-hidden="true">✓</div>
                        <h2>Konsultasi Anda sudah tercatat.</h2>
                        <p>Nomor konsultasi: <strong>{{ session('consultation_number') }}</strong></p>
                        <p>Konfirmasi akan dikirim ke email yang Anda cantumkan. Untuk rental armada, admin akan mengonfirmasi ketersediaan sebelum mengirim penawaran.</p>
                        @if (session('consultation_id'))
                            <a class="account-detail-link" href="{{ route('account.consultations.show', session('consultation_id')) }}">Lihat konsultasi dan percakapan <span aria-hidden="true">→</span></a>
                        @elseif (auth()->check() && auth()->user()->role === \App\Enums\UserRole::Klien && ! auth()->user()->hasVerifiedEmail())
                            <p>Verifikasi email Anda untuk membuka konsultasi dan membalas pesan tim kami.</p>
                            <a class="account-detail-link" href="{{ route('verification.notice') }}">Verifikasi email <span aria-hidden="true">→</span></a>
                        @elseif (! auth()->check())
                            <p>Untuk melihat riwayat dan membalas pesan, daftar menggunakan email yang sama lalu verifikasi alamat email Anda.</p>
                            <a class="account-detail-link" href="{{ route('register') }}">Buat akun klien <span aria-hidden="true">→</span></a>
                        @endif
                    </div>
                </div>
            </section>
        @endif

        <x-story-planner />
    </div>
@endsection
