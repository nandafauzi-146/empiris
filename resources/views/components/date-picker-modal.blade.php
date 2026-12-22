<div class="admin-date-modal" data-date-picker-modal hidden aria-hidden="true">
    <div class="admin-date-modal-backdrop" data-close-date-modal></div>
    <div class="admin-date-modal-stack" role="dialog" aria-modal="true" aria-labelledby="admin-date-modal-title">
        <div class="admin-date-modal-card">
            <div class="admin-date-modal-header">
                <h3 id="admin-date-modal-title" data-date-modal-month-title></h3>
                <div class="admin-date-modal-nav">
                    <button type="button" class="admin-date-nav-btn" data-date-modal-prev aria-label="Bulan sebelumnya">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M15 18l-6-6 6-6" />
                        </svg>
                    </button>
                    <button type="button" class="admin-date-nav-btn" data-date-modal-next aria-label="Bulan berikutnya">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9 18l6-6-6-6" />
                        </svg>
                    </button>
                    <button type="button" class="admin-date-close-btn" data-close-date-modal aria-label="Tutup kalender">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M18 6 6 18M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            <div class="admin-date-weekdays" aria-hidden="true">
                <div>Sen</div>
                <div>Sel</div>
                <div>Rab</div>
                <div>Kam</div>
                <div>Jum</div>
                <div>Sab</div>
                <div>Min</div>
            </div>

            <div class="admin-date-grid" data-date-modal-grid></div>
        </div>

        <div class="admin-date-confirm-card">
            <p class="admin-date-confirm-preview" data-date-modal-preview>Pilih tanggal di kalender</p>
            <button type="button" class="admin-date-confirm-btn" data-date-modal-confirm>Pilih tanggal ini</button>
        </div>
    </div>
</div>
