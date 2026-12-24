@props([
    'title' => 'Keluar dari Akun?',
    'description' => 'Sesi Anda akan diakhiri dan Anda perlu login kembali untuk mengakses halaman ini.',
    'cancelLabel' => 'Batal',
    'confirmLabel' => 'Keluar',
    'processingLabel' => 'Memproses...',
    'redirectUrl' => route('login'),
])

<div
    class="logout-confirm-modal"
    data-logout-confirm-modal
    data-redirect-url="{{ $redirectUrl }}"
    hidden
    aria-hidden="true"
>
    <div class="logout-confirm-backdrop" data-close-logout-modal></div>

    <div
        class="logout-confirm-card"
        role="dialog"
        aria-modal="true"
        aria-labelledby="logout-confirm-title"
        aria-describedby="logout-confirm-description"
    >
        <div class="logout-confirm-icon-wrap" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M10 17l5-5-5-5" />
                <path d="M15 12H3" />
                <path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6" />
            </svg>
        </div>

        <div class="logout-confirm-body">
            <h2 id="logout-confirm-title" class="logout-confirm-title">{{ $title }}</h2>
            <p id="logout-confirm-description" class="logout-confirm-description">{{ $description }}</p>
        </div>

        <div class="logout-confirm-actions">
            <button
                type="button"
                class="logout-confirm-cancel"
                data-close-logout-modal
                data-logout-cancel-btn
            >
                {{ $cancelLabel }}
            </button>

            <button
                type="button"
                class="logout-confirm-submit"
                data-logout-confirm-btn
                data-default-label="{{ $confirmLabel }}"
                data-processing-label="{{ $processingLabel }}"
            >
                <svg class="logout-confirm-spinner hidden" data-logout-spinner viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                    <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path>
                </svg>
                <span data-logout-confirm-label>{{ $confirmLabel }}</span>
            </button>
        </div>
    </div>
</div>
