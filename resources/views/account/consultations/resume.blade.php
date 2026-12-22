@extends('layouts.account')

@section('title', 'Melanjutkan konsultasi — Empirise Jalan-Jalan')
@section('meta_description', 'Membuka ruang percakapan konsultasi Anda bersama Empirise.')

@section('account-content')
    <header class="account-panel-header">
        <div>
            <p class="account-page-eyebrow">Konsultasi</p>
            <h1>Membuka percakapan Anda</h1>
        </div>
    </header>

    @if (session('status'))
        <p class="account-status" role="status">{{ session('status') }}</p>
    @endif

    <form action="{{ route('account.orders.resume.store') }}" method="POST"
          x-data x-init="$nextTick(() => $el.submit())">
        @csrf
        <p role="status">Mohon tunggu, kami sedang menyiapkan ruang percakapan Anda.</p>
        <button class="button-primary mt-4" type="submit">Lanjutkan ke percakapan</button>
    </form>
@endsection
