@extends('layouts.admin')

@section('title', 'Pengguna & peran — Empirise Jalan-Jalan')
@section('meta_description', 'Kelola akun pengguna, admin, dan hak akses Empirise.')

@section('content')
    @php
        $searchQuery = trim((string) ($filters['q'] ?? ''));
    @endphp

    <div class="admin-users-workspace">
        <header class="admin-users-header">
            <p class="admin-users-kicker">AKSES</p>
            <h1>Pengguna &amp; peran</h1>
            <p class="admin-users-subtitle">Perubahan akses tercatat di audit log. Peran akun sendiri tidak dapat diubah, dan akun klien tidak dapat dipromosikan ke admin.</p>
        </header>

        <details class="admin-users-card" data-smooth-accordion @if ($errors->hasAny(['name', 'email', 'password'])) open @endif>
            <summary class="admin-users-disclosure-summary">
                <span>Tambah akun admin</span>
                <svg class="admin-users-disclosure-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m6 9 6 6 6-6" />
                </svg>
            </summary>
            <div class="admin-users-disclosure-panel" data-accordion-panel>
                <div class="admin-users-disclosure-inner">
                    <form class="admin-users-create-form" action="{{ route('admin.users.store') }}" method="POST" autocomplete="off">
                        @csrf
                        <label class="admin-users-field">
                            <span>Nama</span>
                            <input name="name" type="text" maxlength="255" value="{{ old('name') }}" placeholder="Nama lengkap admin" autocomplete="off" required>
                            @error('name')
                                <p class="form-error">{{ $message }}</p>
                            @enderror
                        </label>
                        <label class="admin-users-field">
                            <span>Email</span>
                            <input name="email" type="email" maxlength="255" value="{{ old('email') }}" placeholder="admin@empirise.id" autocomplete="off" required>
                            @error('email')
                                <p class="form-error">{{ $message }}</p>
                            @enderror
                        </label>
                        <label class="admin-users-field">
                            <span>Kata sandi (min. 12 karakter)</span>
                            <input name="password" type="password" minlength="12" placeholder="Minimal 12 karakter" autocomplete="new-password" required>
                            @error('password')
                                <p class="form-error">{{ $message }}</p>
                            @enderror
                        </label>
                        <label class="admin-users-field">
                            <span>Konfirmasi kata sandi</span>
                            <input name="password_confirmation" type="password" minlength="12" placeholder="Ulangi kata sandi" autocomplete="new-password" required>
                        </label>
                        <div class="admin-users-form-actions">
                            <button class="admin-users-submit-btn" type="submit">Buat akun admin</button>
                        </div>
                    </form>
                </div>
            </div>
        </details>

        <form class="admin-users-search-form" action="{{ route('admin.users.index') }}" method="GET" role="search" aria-label="Cari pengguna">
            <div class="admin-users-search-field">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="7" />
                    <path d="m20 20-3.5-3.5" />
                </svg>
                <label class="sr-only" for="user-search">Cari nama atau email</label>
                <input
                    id="user-search"
                    name="q"
                    type="search"
                    maxlength="120"
                    value="{{ $searchQuery }}"
                    placeholder="Cari nama atau email pengguna..."
                    autocomplete="off"
                >
            </div>
            <button class="admin-users-search-btn" type="submit">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="11" cy="11" r="7" />
                    <path d="m20 20-3.5-3.5" />
                </svg>
                <span>Cari</span>
            </button>
            @if ($searchQuery !== '')
                <a class="admin-users-reset-link" href="{{ route('admin.users.index') }}">Reset</a>
            @endif
        </form>

        <div class="admin-users-table-card">
            <table class="admin-users-table">
                <thead>
                    <tr>
                        <th scope="col">Nama</th>
                        <th scope="col">Email</th>
                        <th scope="col">Peran</th>
                        <th scope="col">Akun</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td class="admin-users-name">{{ $user->name }}</td>
                            <td class="admin-users-email">{{ $user->email }}</td>
                            <td>
                                @if (auth()->id() === $user->id)
                                    <span class="admin-users-role-pill is-self">{{ $user->role === \App\Enums\UserRole::Admin ? 'Admin' : 'Klien' }} · Anda</span>
                                @elseif ($user->role === \App\Enums\UserRole::Klien)
                                    <span class="admin-users-role-pill is-client" title="Akun klien tidak dapat dipromosikan menjadi admin">Klien</span>
                                @else
                                    <form class="admin-users-inline-form" action="{{ route('admin.users.role', $user) }}" method="POST" onsubmit="return confirm('Ubah peran admin ini?')">
                                        @csrf
                                        @method('PATCH')
                                        <label class="sr-only" for="role-{{ $user->id }}">Peran {{ $user->name }}</label>
                                        <select id="role-{{ $user->id }}" name="role" data-custom-select onchange="this.form.submit()">
                                            <option value="admin" @selected($user->role === \App\Enums\UserRole::Admin)>Admin</option>
                                            <option value="klien" @selected($user->role === \App\Enums\UserRole::Klien)>Klien</option>
                                        </select>
                                    </form>
                                @endif
                            </td>
                            <td>
                                @if (auth()->id() === $user->id)
                                    <span class="admin-users-status-pill is-active">Aktif</span>
                                @else
                                    <form class="admin-users-inline-form" action="{{ route('admin.users.active', $user) }}" method="POST" onsubmit="return confirm('{{ $user->aktif ? 'Nonaktifkan' : 'Aktifkan' }} akun ini?')">
                                        @csrf
                                        @method('PATCH')
                                        <button @class(['admin-users-toggle-btn', 'is-active' => $user->aktif, 'is-inactive' => ! $user->aktif]) type="submit">
                                            {{ $user->aktif ? 'Aktif' : 'Nonaktif' }} · Ubah
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="admin-users-empty" colspan="4">Tidak ada pengguna yang cocok dengan pencarian Anda.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="admin-users-pagination">{{ $users->links() }}</div>
        @endif
    </div>
@endsection
