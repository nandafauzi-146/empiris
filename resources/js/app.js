import Alpine from 'alpinejs';
import { initDashboardAnimations } from './animations';
import { EASE_SILK_CSS, MOTION_DURATIONS_MS } from './lib/motion';

window.Alpine = Alpine;
if (document.getElementById('story-planner-border-fallback')) {
    document.addEventListener(
        'alpine:initialized',
        () => document.getElementById('story-planner-border-fallback')?.remove(),
        { once: true },
    );
}
Alpine.data('adminActivityCalendar', (todayIso, initialMonth) => {
    const months = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];
    const shortMonths = [
        'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
    ];
    const [initYear, initMonth] = String(initialMonth || todayIso || '').split('-').map(Number);

    return {
        year: Number.isFinite(initYear) ? initYear : new Date().getFullYear(),
        month: Number.isFinite(initMonth) ? initMonth - 1 : new Date().getMonth(),
        selectedDate: todayIso,
        todayIso,
        eventsMap: {},
        init() {
            const raw = this.$el.querySelector('[data-calendar-events-json]')?.textContent || '{}';
            try {
                this.eventsMap = JSON.parse(raw) || {};
            } catch {
                this.eventsMap = {};
            }
        },
        get monthLabel() {
            return `${months[this.month]} ${this.year}`;
        },
        get cells() {
            const firstOfMonth = new Date(this.year, this.month, 1);
            const leadingBlanks = (firstOfMonth.getDay() + 6) % 7;
            const daysInMonth = new Date(this.year, this.month + 1, 0).getDate();
            const list = [];

            for (let i = 0; i < leadingBlanks; i += 1) {
                list.push(null);
            }

            for (let day = 1; day <= daysInMonth; day += 1) {
                const mm = String(this.month + 1).padStart(2, '0');
                const dd = String(day).padStart(2, '0');
                const iso = `${this.year}-${mm}-${dd}`;
                const dayEvents = this.eventsMap[iso] || [];
                const hasDone = dayEvents.some((ev) => ev.status === 'selesai');
                let tone = 'neutral';
                if (dayEvents.some((ev) => ev.tone === 'rose')) {
                    tone = 'rose';
                } else if (dayEvents.some((ev) => ev.tone === 'amber')) {
                    tone = 'amber';
                }

                list.push({
                    day,
                    iso,
                    isToday: iso === this.todayIso,
                    hasEvents: dayEvents.length > 0,
                    hasDone,
                    tone,
                    count: dayEvents.length,
                });
            }

            return list;
        },
        get selectedEvents() {
            return this.eventsMap[this.selectedDate] || [];
        },
        get selectedDateLabel() {
            const parts = String(this.selectedDate || '').split('-').map(Number);
            if (parts.length !== 3 || parts.some((n) => !Number.isFinite(n))) {
                return '';
            }
            return `${parts[2]} ${shortMonths[parts[1] - 1]} ${parts[0]}`;
        },
        prevMonth() {
            if (this.month === 0) {
                this.month = 11;
                this.year -= 1;
            } else {
                this.month -= 1;
            }
        },
        nextMonth() {
            if (this.month === 11) {
                this.month = 0;
                this.year += 1;
            } else {
                this.month += 1;
            }
        },
        selectDate(iso) {
            this.selectedDate = iso;
        },
    };
});

Alpine.start();

const BLOCKED_CHAT_DOCUMENT_EXTENSIONS = new Set([
    '.pdf',
    '.doc',
    '.docx',
    '.xls',
    '.xlsx',
    '.ppt',
    '.pptx',
    '.csv',
]);

const getBlockedChatDocumentError = (files) => {
    if (!files || files.length === 0) {
        return null;
    }

    for (const file of Array.from(files)) {
        const lowerName = (file.name || '').toLowerCase();
        const dotIndex = lowerName.lastIndexOf('.');
        const ext = dotIndex >= 0 ? lowerName.slice(dotIndex) : '';

        if (BLOCKED_CHAT_DOCUMENT_EXTENSIONS.has(ext) || file.type === 'application/pdf') {
            return `Berkas dokumen (${ext || 'PDF'}) ditolak. Pengiriman PDF dan dokumen (.pdf, .doc, .docx, .xls, .xlsx, .ppt, .csv) dinonaktifkan di chat.`;
        }
    }

    return 'Pengiriman berkas dinonaktifkan di chat. Gunakan pesan teks saja.';
};

const showAdminChatFeedback = (form, message, isError = true) => {
    const textarea = form.querySelector('textarea[name="pesan"]');
    const feedback = form.querySelector('[data-admin-reply-feedback]');

    if (!(feedback instanceof HTMLParagraphElement)) {
        return;
    }

    if (textarea instanceof HTMLTextAreaElement) {
        textarea.setAttribute('aria-invalid', isError ? 'true' : 'false');
    }

    feedback.className = isError ? 'form-error' : 'admin-consultation-input-hint';
    feedback.setAttribute('role', isError ? 'alert' : 'status');
    feedback.textContent = message;
    feedback.hidden = false;

    if (typeof window.empiriseToast === 'function') {
        window.empiriseToast({
            type: isError ? 'error' : 'success',
            title: isError ? 'Pesan tidak dapat dikirim' : 'Balasan terkirim',
            message,
        });
    }
};

document.addEventListener('DOMContentLoaded', () => {
    const workspace = document.querySelector('[data-admin-chat-workspace]');
    if (!(workspace instanceof HTMLElement)) {
        return;
    }

    const threadSearch = workspace.querySelector('[data-admin-thread-search]');
    const threadItems = Array.from(workspace.querySelectorAll('[data-admin-thread-item]'));
    const emptyThreadNote = workspace.querySelector('[data-admin-thread-empty]');

    if (threadSearch instanceof HTMLInputElement && threadItems.length > 0) {
        threadSearch.addEventListener('input', () => {
            const term = threadSearch.value.trim().toLowerCase();
            let visibleCount = 0;

            for (const item of threadItems) {
                const haystack = item.getAttribute('data-search-text') || '';
                const isMatch = term === '' || haystack.includes(term);
                item.hidden = !isMatch;
                if (isMatch) {
                    visibleCount += 1;
                }
            }

            if (emptyThreadNote instanceof HTMLElement) {
                emptyThreadNote.hidden = visibleCount > 0;
            }
        });
    }

    const chatPane = workspace.querySelector('[data-admin-chat-pane]');
    const replyForm = workspace.querySelector('[data-admin-reply-form]');
    const replyTextarea = replyForm?.querySelector('textarea[name="pesan"]');
    const replyCounter = replyForm?.querySelector('[data-admin-reply-counter]');

    if (replyTextarea instanceof HTMLTextAreaElement) {
        const updateCounter = () => {
            if (replyCounter instanceof HTMLElement) {
                replyCounter.textContent = `${replyTextarea.value.length}/500`;
            }
        };

        replyTextarea.addEventListener('input', updateCounter);
        replyTextarea.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' && !event.shiftKey) {
                event.preventDefault();
                replyForm?.requestSubmit();
            }
        });
    }

    if (chatPane instanceof HTMLElement && replyForm instanceof HTMLFormElement) {
        chatPane.addEventListener('dragover', (event) => {
            if (event.dataTransfer?.types?.includes('Files')) {
                event.preventDefault();
                event.dataTransfer.dropEffect = 'none';
            }
        });

        chatPane.addEventListener('drop', (event) => {
            const files = event.dataTransfer?.files;
            if (files && files.length > 0) {
                event.preventDefault();
                const errorMessage = getBlockedChatDocumentError(files);
                if (errorMessage) {
                    showAdminChatFeedback(replyForm, errorMessage, true);
                }
            }
        });

        chatPane.addEventListener('paste', (event) => {
            const files = event.clipboardData?.files;
            if (files && files.length > 0) {
                event.preventDefault();
                const errorMessage = getBlockedChatDocumentError(files);
                if (errorMessage) {
                    showAdminChatFeedback(replyForm, errorMessage, true);
                }
            }
        });
    }

    const statusAutoSelect = workspace.querySelector('[data-auto-submit-status]');
    if (statusAutoSelect instanceof HTMLSelectElement) {
        statusAutoSelect.addEventListener('change', () => {
            statusAutoSelect.form?.requestSubmit();
        });
    }

    const quickQuoteForm = workspace.querySelector('[data-quick-quote-form]');
    const quoteItemsContainer = quickQuoteForm?.querySelector('[data-quote-items]');
    const addQuoteItemBtn = quickQuoteForm?.querySelector('[data-add-quote-item]');
    const liveTotalEl = quickQuoteForm?.querySelector('[data-quote-live-total]');

    if (
        quickQuoteForm instanceof HTMLFormElement &&
        quoteItemsContainer instanceof HTMLElement &&
        addQuoteItemBtn instanceof HTMLButtonElement &&
        liveTotalEl instanceof HTMLElement
    ) {
        const formatRupiah = (amount) =>
            `Rp ${Math.max(0, Math.round(amount)).toLocaleString('id-ID')}`;

        const reindexQuoteRows = () => {
            const rows = Array.from(quoteItemsContainer.querySelectorAll('[data-quote-row]'));
            rows.forEach((row, index) => {
                const nameInput = row.querySelector('input[type="text"]');
                const qtyInput = row.querySelector('[data-quote-qty]');
                const priceInput = row.querySelector('[data-quote-price]');
                if (nameInput instanceof HTMLInputElement) {
                    nameInput.name = `items[${index}][nama_item]`;
                    nameInput.id = `quote-item-name-${index}`;
                }
                if (qtyInput instanceof HTMLInputElement) {
                    qtyInput.name = `items[${index}][jumlah]`;
                    qtyInput.id = `quote-item-qty-${index}`;
                }
                if (priceInput instanceof HTMLInputElement) {
                    priceInput.name = `items[${index}][harga_satuan]`;
                    priceInput.id = `quote-item-price-${index}`;
                }
            });
        };

        const recalculateTotal = () => {
            let total = 0;
            quoteItemsContainer.querySelectorAll('[data-quote-row]').forEach((row) => {
                const qtyInput = row.querySelector('[data-quote-qty]');
                const priceInput = row.querySelector('[data-quote-price]');
                const qty = Number.parseFloat(qtyInput instanceof HTMLInputElement ? qtyInput.value : '0') || 0;
                const price = Number.parseFloat(priceInput instanceof HTMLInputElement ? priceInput.value : '0') || 0;
                if (qty > 0 && price > 0) {
                    total += qty * price;
                }
            });
            liveTotalEl.textContent = formatRupiah(total);
        };

        addQuoteItemBtn.addEventListener('click', () => {
            const nextIndex = quoteItemsContainer.querySelectorAll('[data-quote-row]').length;
            const row = document.createElement('div');
            row.className = 'admin-figma-quote-row';
            row.setAttribute('data-quote-row', '');
            row.innerHTML = `
                <input id="quote-item-name-${nextIndex}" class="admin-figma-quote-name" name="items[${nextIndex}][nama_item]" type="text" maxlength="190" placeholder="Nama item atau komponen" required>
                <input id="quote-item-qty-${nextIndex}" class="admin-figma-quote-qty" name="items[${nextIndex}][jumlah]" type="number" min="1" step="any" value="1" data-quote-qty required>
                <input id="quote-item-price-${nextIndex}" class="admin-figma-quote-price" name="items[${nextIndex}][harga_satuan]" type="number" min="1" step="1" placeholder="Harga satuan" data-quote-price required>
                <button class="admin-figma-quote-remove" type="button" data-remove-quote-item aria-label="Hapus item" title="Hapus item">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v6M14 11v6" />
                    </svg>
                </button>
            `;
            quoteItemsContainer.appendChild(row);
            row.querySelector('input[type="text"]')?.focus();
            recalculateTotal();
        });

        quoteItemsContainer.addEventListener('click', (event) => {
            const target = event.target instanceof Element ? event.target.closest('[data-remove-quote-item]') : null;
            if (!(target instanceof HTMLButtonElement)) {
                return;
            }
            const row = target.closest('[data-quote-row]');
            if (!(row instanceof HTMLElement)) {
                return;
            }
            const allRows = quoteItemsContainer.querySelectorAll('[data-quote-row]');
            if (allRows.length <= 1) {
                const nameInput = row.querySelector('input[type="text"]');
                const qtyInput = row.querySelector('[data-quote-qty]');
                const priceInput = row.querySelector('[data-quote-price]');
                if (nameInput instanceof HTMLInputElement) nameInput.value = '';
                if (qtyInput instanceof HTMLInputElement) qtyInput.value = '1';
                if (priceInput instanceof HTMLInputElement) priceInput.value = '';
            } else {
                row.remove();
            }
            reindexQuoteRows();
            recalculateTotal();
        });

        quoteItemsContainer.addEventListener('input', recalculateTotal);
        recalculateTotal();
    }
});

document.addEventListener('submit', async (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement) || !form.matches('[data-admin-reply-form]')) {
        return;
    }

    if (form.dataset.pending === 'true') {
        event.preventDefault();
        return;
    }

    const textarea = form.querySelector('textarea[name="pesan"]');
    const feedback = form.querySelector('[data-admin-reply-feedback]');
    const submitButton = form.querySelector('button[type="submit"]');
    const log = document.querySelector('[data-admin-reply-log]');
    const messageCount = document.querySelector('[data-admin-reply-count]');
    const counter = form.querySelector('[data-admin-reply-counter]');

    if (
        !(textarea instanceof HTMLTextAreaElement) ||
        !(feedback instanceof HTMLParagraphElement) ||
        !(submitButton instanceof HTMLButtonElement) ||
        !(log instanceof HTMLElement) ||
        !(messageCount instanceof HTMLElement)
    ) {
        return;
    }

    event.preventDefault();
    form.dataset.pending = 'true';
    submitButton.disabled = true;
    submitButton.setAttribute('aria-busy', 'true');
    feedback.hidden = true;
    textarea.setAttribute('aria-invalid', 'false');

    try {
        const response = await fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });
        let result;

        try {
            result = await response.json();
        } catch {
            throw new Error('Respons server tidak dapat dibaca. Periksa percakapan sebelum mengirim ulang.');
        }

        if (!response.ok) {
            throw new Error(result.errors?.pesan?.[0] ?? result.message ?? 'Balasan gagal dikirim. Silakan coba lagi.');
        }

        const emptyMessage = log.querySelector('.account-chat-empty');
        emptyMessage?.remove();

        const article = document.createElement('article');
        article.className = 'account-chat-message is-client';
        const bubble = document.createElement('div');
        bubble.className = 'account-chat-bubble';
        const message = document.createElement('p');
        message.textContent = result.reply.message;
        const footer = document.createElement('footer');
        const sender = document.createElement('span');
        sender.textContent = 'Tim Empirise';
        const separator = document.createElement('span');
        separator.setAttribute('aria-hidden', 'true');
        separator.textContent = '·';
        const time = document.createElement('time');
        time.dateTime = result.reply.sent_at;
        time.textContent = result.reply.time;

        footer.append(sender, separator, time);
        bubble.append(message, footer);
        article.append(bubble);
        log.append(article);
        log.scrollTop = log.scrollHeight;
        messageCount.textContent = `${result.message_count} pesan`;

        const drawerReplyCount = document.querySelector('[data-admin-drawer-reply-count]');
        if (drawerReplyCount instanceof HTMLElement) {
            drawerReplyCount.textContent = `${result.message_count} pesan`;
        }

        const activePreview = document.querySelector('[data-admin-active-thread-preview]');
        if (activePreview instanceof HTMLElement) {
            activePreview.textContent = result.reply.message;
        }
        const activeUnreadBadge = document.querySelector('[data-admin-active-unread-badge]');
        activeUnreadBadge?.remove();

        textarea.value = '';
        if (counter instanceof HTMLElement) {
            counter.textContent = '0/500';
        }
        showAdminChatFeedback(form, 'Balasan berhasil dikirim.', false);
        textarea.focus();
    } catch (error) {
        showAdminChatFeedback(
            form,
            error instanceof Error ? error.message : 'Balasan gagal dikirim. Silakan coba lagi.',
            true,
        );
    } finally {
        delete form.dataset.pending;
        submitButton.disabled = false;
        submitButton.removeAttribute('aria-busy');
    }
});

const menuButton = document.querySelector('[data-mobile-menu-button]');
const mobileMenu = document.querySelector('#mobile-menu');
const scrollHeader = document.querySelector('[data-scroll-header]');

if (scrollHeader instanceof HTMLElement) {
    let scrollHeaderFrame = 0;

    const updateScrollHeader = () => {
        scrollHeaderFrame = 0;
        scrollHeader.toggleAttribute('data-scrolled', window.scrollY > 24);
    };

    const scheduleScrollHeaderUpdate = () => {
        if (scrollHeaderFrame === 0) {
            scrollHeaderFrame = window.requestAnimationFrame(updateScrollHeader);
        }
    };

    updateScrollHeader();
    window.addEventListener('scroll', scheduleScrollHeaderUpdate, { passive: true });
}

let isAuthTransitionPending = false;

const AUTH_SLIDE_EASING = 'cubic-bezier(0.65, 0, 0.35, 1)';
const AUTH_EXIT_EASING = 'cubic-bezier(0.4, 0, 1, 1)';
const AUTH_ENTER_EASING = EASE_SILK_CSS;

const runAnimation = (element, keyframes, options) => {
    const animation = element.animate(keyframes, options);

    return animation.finished
        .then(() => {
            if (options.fill === 'both') {
                animation.cancel();
            }
        })
        .catch(() => { });
};

const transitionAuthPage = async (url, expectedPage = null, shouldPushHistory = false) => {
    if (isAuthTransitionPending) {
        return;
    }

    const currentMain = document.querySelector('.auth-main');
    const currentCard = currentMain?.querySelector('.auth-card');
    const currentVisual = currentMain?.querySelector('.auth-visual');
    const currentPanel = currentMain?.querySelector('.auth-panel');

    if (
        !(currentMain instanceof HTMLElement) ||
        !(currentCard instanceof HTMLElement) ||
        !(currentVisual instanceof HTMLElement) ||
        !(currentPanel instanceof HTMLElement)
    ) {
        return;
    }

    const previousVisualRect = currentVisual.getBoundingClientRect();
    const previousCardHeight = currentCard.getBoundingClientRect().height;
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    isAuthTransitionPending = true;

    try {
        const fetchPromise = fetch(url, {
            headers: { Accept: 'text/html' },
            credentials: 'same-origin',
        });

        // Mode="wait": keluar teks panel (staggered slide-up) & form lama sambil fetch berjalan.
        const exitPromise = prefersReducedMotion
            ? Promise.resolve()
            : Promise.all([
                ...Array.from(currentVisual.querySelectorAll('.auth-visual-copy p, .auth-visual-copy h1')).map(
                    (item, index) =>
                        runAnimation(
                            item,
                            [
                                { opacity: 1, transform: 'translateY(0)' },
                                { opacity: 0, transform: 'translateY(-15px)' },
                            ],
                            {
                                duration: 300,
                                delay: index * 140,
                                easing: AUTH_EXIT_EASING,
                                fill: 'forwards',
                            },
                        ),
                ),
                runAnimation(
                    currentPanel,
                    [
                        { opacity: 1, transform: 'translateY(0)' },
                        { opacity: 0, transform: 'translateY(-10px)' },
                    ],
                    {
                        duration: 260,
                        delay: 60,
                        easing: AUTH_EXIT_EASING,
                        fill: 'forwards',
                    },
                ),
            ]);

        const [response] = await Promise.all([fetchPromise, exitPromise]);

        if (!response.ok) {
            throw new Error(`Permintaan halaman autentikasi gagal (${response.status}).`);
        }

        const responseDocument = new DOMParser().parseFromString(await response.text(), 'text/html');
        const nextMain = responseDocument.querySelector('.auth-main');
        const nextPage = responseDocument.body.dataset.authPage;
        const nextCard = nextMain?.querySelector('.auth-card');
        const nextVisual = nextMain?.querySelector('.auth-visual');
        const nextPanel = nextMain?.querySelector('.auth-panel');

        if (
            !(nextMain instanceof HTMLElement) ||
            !(nextCard instanceof HTMLElement) ||
            !(nextVisual instanceof HTMLElement) ||
            !(nextPanel instanceof HTMLElement) ||
            (nextPage !== 'login' && nextPage !== 'register') ||
            (expectedPage !== null && nextPage !== expectedPage)
        ) {
            throw new Error('Respons tidak berisi halaman autentikasi yang sesuai.');
        }

        currentMain.replaceWith(nextMain);
        document.body.dataset.authPage = nextPage;
        document.title = responseDocument.title;

        // Re-render Cloudflare Turnstile widgets yang muncul setelah DOM swap.
        if (typeof window.turnstile !== 'undefined') {
            nextMain.querySelectorAll('.cf-turnstile').forEach((el) => {
                window.turnstile.render(el);
            });
        }

        const nextDescription = responseDocument.querySelector('meta[name="description"]');
        const currentDescription = document.querySelector('meta[name="description"]');

        if (nextDescription instanceof HTMLMetaElement && currentDescription instanceof HTMLMetaElement) {
            currentDescription.content = nextDescription.content;
        }

        if (shouldPushHistory) {
            window.history.pushState({ authPage: nextPage }, '', response.url || url);
        }

        if (!prefersReducedMotion) {
            const nextCardHeight = nextCard.getBoundingClientRect().height;

            if (Math.abs(previousCardHeight - nextCardHeight) > 1) {
                runAnimation(
                    nextCard,
                    [{ height: `${previousCardHeight}px` }, { height: `${nextCardHeight}px` }],
                    { duration: 650, easing: AUTH_SLIDE_EASING },
                );
            }

            if (window.matchMedia('(min-width: 48rem)').matches) {
                const nextVisualRect = nextVisual.getBoundingClientRect();
                const offsetX =
                    previousVisualRect.left +
                    previousVisualRect.width / 2 -
                    nextVisualRect.left -
                    nextVisualRect.width / 2;
                const fallbackDirection = nextPage === 'login' ? 1 : -1;
                const startingOffsetX =
                    Math.abs(offsetX) > 20
                        ? offsetX
                        : fallbackDirection * (nextCard.getBoundingClientRect().width / 2);

                runAnimation(
                    nextVisual,
                    [{ transform: `translateX(${startingOffsetX}px)` }, { transform: 'translateX(0)' }],
                    { duration: 650, easing: AUTH_SLIDE_EASING },
                );
            }

            nextVisual.querySelectorAll('.auth-visual-copy p, .auth-visual-copy h1').forEach((item, index) => {
                runAnimation(
                    item,
                    [
                        { opacity: 0, transform: 'translateY(12px)' },
                        { opacity: 1, transform: 'translateY(0)' },
                    ],
                    {
                        duration: 360,
                        delay: 260 + index * 120,
                        easing: AUTH_ENTER_EASING,
                        fill: 'both',
                    },
                );
            });

            runAnimation(
                nextPanel,
                [
                    { opacity: 0, transform: 'translateY(10px)' },
                    { opacity: 1, transform: 'translateY(0)' },
                ],
                {
                    duration: 340,
                    delay: 220,
                    easing: AUTH_ENTER_EASING,
                    fill: 'both',
                },
            );
        }
    } catch (error) {
        console.error('Tidak dapat mengganti halaman autentikasi tanpa reload.', error);

        if (shouldPushHistory) {
            window.location.assign(url);
        } else {
            window.location.reload();
        }
    } finally {
        isAuthTransitionPending = false;
    }
};

document.addEventListener('click', (event) => {
    const target = event.target;

    if (!(target instanceof Element)) {
        return;
    }

    const link = target.closest('a[data-auth-transition]');

    if (
        !(link instanceof HTMLAnchorElement) ||
        event.defaultPrevented ||
        event.button !== 0 ||
        event.metaKey ||
        event.ctrlKey ||
        event.shiftKey ||
        event.altKey ||
        link.target === '_blank' ||
        link.hasAttribute('download') ||
        link.origin !== window.location.origin ||
        !document.body.classList.contains('auth-layout')
    ) {
        return;
    }

    const targetPage = link.dataset.authTransition;

    if (targetPage !== 'login' && targetPage !== 'register') {
        return;
    }

    event.preventDefault();

    if (isAuthTransitionPending || targetPage === document.body.dataset.authPage) {
        return;
    }

    void transitionAuthPage(link.href, targetPage, true);
});

document.addEventListener('click', (event) => {
    const target = event.target;

    if (!(target instanceof Element)) {
        return;
    }

    const toggle = target.closest('[data-password-toggle]');

    if (!(toggle instanceof HTMLButtonElement)) {
        return;
    }

    const passwordInput = document.getElementById(toggle.dataset.passwordToggle ?? '');

    if (!(passwordInput instanceof HTMLInputElement)) {
        return;
    }

    const shouldShowPassword = passwordInput.type === 'password';

    passwordInput.type = shouldShowPassword ? 'text' : 'password';
    toggle.setAttribute('aria-pressed', String(shouldShowPassword));
    toggle.setAttribute(
        'aria-label',
        shouldShowPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi',
    );
});

window.addEventListener('popstate', () => {
    if (document.body.classList.contains('auth-layout')) {
        void transitionAuthPage(window.location.href);
    }
});

if (menuButton instanceof HTMLButtonElement && mobileMenu instanceof HTMLElement) {
    const setMenuOpen = (isOpen) => {
        menuButton.setAttribute('aria-expanded', String(isOpen));
        menuButton.setAttribute('aria-label', isOpen ? 'Tutup navigasi' : 'Buka navigasi');
        mobileMenu.classList.toggle('hidden', !isOpen);
    };

    menuButton.addEventListener('click', () => {
        setMenuOpen(menuButton.getAttribute('aria-expanded') !== 'true');
    });

    mobileMenu.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => setMenuOpen(false));
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            setMenuOpen(false);
        }
    });
}

const consultationService = document.querySelector('#consultation-service');
const rentalDetails = document.querySelector('[data-rental-details]');

if (consultationService instanceof HTMLSelectElement && rentalDetails instanceof HTMLFieldSetElement) {
    const rentalInputs = Array.from(rentalDetails.querySelectorAll('input, select'));

    const updateRentalDetails = () => {
        const isRentalService = consultationService.value === 'Rental Armada';

        rentalDetails.hidden = !isRentalService;
        rentalDetails.disabled = !isRentalService;
        rentalInputs.forEach((input) => {
            input.required = isRentalService && input.hasAttribute('data-rental-required');
        });
    };

    consultationService.addEventListener('change', updateRentalDetails);
    updateRentalDetails();
}

const adminSidebar = document.querySelector('[data-admin-sidebar]');
const adminSidebarOverlay = document.querySelector('[data-admin-sidebar-overlay]');
const adminSidebarOpenButton = document.querySelector('[data-admin-sidebar-open]');
const adminSidebarCloseButton = document.querySelector('[data-admin-sidebar-close]');
const adminSidebarCollapseButton = document.querySelector('[data-admin-sidebar-collapse]');
const sidebarAnimationFinishes = new WeakMap();

const animateSidebarResize = (sidebar, animationClass, propertyName, updateSidebar) => {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        updateSidebar();
        return;
    }

    sidebarAnimationFinishes.get(sidebar)?.();

    sidebar.classList.add(animationClass);
    void sidebar.offsetWidth;

    const finishAnimation = (event) => {
        if (event && (event.target !== sidebar || event.propertyName !== propertyName)) {
            return;
        }

        sidebar.classList.remove(animationClass);
        sidebar.removeEventListener('transitionend', finishAnimation);
        window.clearTimeout(animationTimeout);
        sidebarAnimationFinishes.delete(sidebar);
    };

    const animationTimeout = window.setTimeout(() => finishAnimation(), 300);
    sidebarAnimationFinishes.set(sidebar, () => finishAnimation());

    sidebar.addEventListener('transitionend', finishAnimation);
    updateSidebar();
};

if (
    adminSidebar instanceof HTMLElement &&
    adminSidebarOverlay instanceof HTMLElement &&
    adminSidebarOpenButton instanceof HTMLButtonElement &&
    adminSidebarCloseButton instanceof HTMLButtonElement &&
    adminSidebarCollapseButton instanceof HTMLButtonElement
) {
    const compactSidebarMedia = window.matchMedia('(max-width: 767px)');
    const sidebarDrawerMedia = window.matchMedia('(max-width: 767px)');
    const sidebarPreferenceKey = 'empirise-admin-sidebar-collapsed';
    const storedSidebarPreference = window.sessionStorage.getItem(sidebarPreferenceKey);
    let hasManualSidebarPreference =
        storedSidebarPreference === 'true' || storedSidebarPreference === 'false';
    let isCompactSidebar = hasManualSidebarPreference
        ? storedSidebarPreference === 'true'
        : compactSidebarMedia.matches;
    let isMobileDrawer = sidebarDrawerMedia.matches;

    const setSidebarCollapsed = (isCollapsed, shouldRemember = false) => {
        adminSidebar.classList.toggle('admin-sidebar-collapsed', isCollapsed);
        adminSidebarCollapseButton.setAttribute('aria-expanded', String(!isCollapsed));
        adminSidebarCollapseButton.setAttribute(
            'aria-label',
            isCollapsed ? 'Perluas sidebar' : 'Ciutkan sidebar',
        );
        adminSidebarCollapseButton.title = isCollapsed ? 'Perluas sidebar' : 'Ciutkan sidebar';
        const collapseIcon = adminSidebarCollapseButton.querySelector('[data-collapse-icon]');
        const expandIcon = adminSidebarCollapseButton.querySelector('[data-expand-icon]');
        collapseIcon?.classList.toggle('hidden', isCollapsed);
        expandIcon?.classList.toggle('hidden', !isCollapsed);

        if (shouldRemember) {
            window.sessionStorage.setItem(sidebarPreferenceKey, String(isCollapsed));
            hasManualSidebarPreference = true;
        }
    };

    const setSidebarDrawerOpen = (isOpen) => {
        const shouldOpen = isOpen && sidebarDrawerMedia.matches;

        if (sidebarDrawerMedia.matches) {
            adminSidebar.classList.toggle('hidden', !shouldOpen);
        } else {
            adminSidebar.classList.remove('hidden');
        }

        adminSidebarOverlay.classList.toggle('hidden', !shouldOpen);
        adminSidebarOverlay.setAttribute('aria-hidden', String(!shouldOpen));
        adminSidebar.setAttribute('aria-hidden', String(!shouldOpen && sidebarDrawerMedia.matches));
        adminSidebar.toggleAttribute('inert', !shouldOpen && sidebarDrawerMedia.matches);
        adminSidebarOpenButton.setAttribute('aria-expanded', String(shouldOpen));

        if (shouldOpen) {
            adminSidebar.querySelector('nav a')?.focus();
        } else if (sidebarDrawerMedia.matches && adminSidebar.contains(document.activeElement)) {
            adminSidebarOpenButton.focus();
        }
    };

    setSidebarCollapsed(isCompactSidebar);
    document.documentElement.removeAttribute('data-admin-sidebar-initially-collapsed');
    setSidebarDrawerOpen(false);

    window.addEventListener('resize', () => {
        if (compactSidebarMedia.matches !== isCompactSidebar) {
            isCompactSidebar = compactSidebarMedia.matches;

            if (!hasManualSidebarPreference) {
                setSidebarCollapsed(isCompactSidebar);
            }
        }

        if (sidebarDrawerMedia.matches !== isMobileDrawer) {
            isMobileDrawer = sidebarDrawerMedia.matches;
            setSidebarDrawerOpen(false);
        }
    });

    adminSidebarCollapseButton.addEventListener('click', () => {
        const isCollapsed = !adminSidebar.classList.contains('admin-sidebar-collapsed');

        if (!sidebarDrawerMedia.matches) {
            animateSidebarResize(
                adminSidebar,
                'admin-sidebar-motion-enabled',
                'width',
                () => setSidebarCollapsed(isCollapsed, true),
            );
        } else {
            setSidebarCollapsed(isCollapsed, true);
        }
    });

    adminSidebarOpenButton.addEventListener('click', () => {
        setSidebarDrawerOpen(true);
    });

    adminSidebarCloseButton.addEventListener('click', () => {
        setSidebarDrawerOpen(false);
    });

    adminSidebarOverlay.addEventListener('click', () => {
        setSidebarDrawerOpen(false);
    });

    adminSidebar.querySelectorAll('nav a').forEach((link) => {
        link.addEventListener('click', () => setSidebarDrawerOpen(false));
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            setSidebarDrawerOpen(false);
        }
    });
}

const accountShell = document.querySelector('[data-account-shell]');
const accountSidebarCollapseButton = document.querySelector('[data-account-sidebar-collapse]');

if (accountShell instanceof HTMLElement && accountSidebarCollapseButton instanceof HTMLButtonElement) {
    const compactAccountSidebarMedia = window.matchMedia('(min-width: 48rem) and (max-width: 63.999rem)');
    const sidebarPreferenceKey = 'empirise-account-sidebar-collapsed';
    const storedSidebarPreference = window.sessionStorage.getItem(sidebarPreferenceKey);
    let hasManualSidebarPreference =
        storedSidebarPreference === 'true' || storedSidebarPreference === 'false';
    let isCompactAccountSidebar = hasManualSidebarPreference
        ? storedSidebarPreference === 'true'
        : compactAccountSidebarMedia.matches;

    const setAccountSidebarCollapsed = (isCollapsed, shouldRemember = false) => {
        accountShell.classList.toggle('account-shell-collapsed', isCollapsed);
        accountSidebarCollapseButton.setAttribute('aria-expanded', String(!isCollapsed));
        accountSidebarCollapseButton.setAttribute(
            'aria-label',
            isCollapsed ? 'Perluas navigasi' : 'Ciutkan navigasi',
        );
        accountSidebarCollapseButton.title = isCollapsed ? 'Perluas navigasi' : 'Ciutkan navigasi';

        if (shouldRemember) {
            window.sessionStorage.setItem(sidebarPreferenceKey, String(isCollapsed));
            hasManualSidebarPreference = true;
        }
    };

    setAccountSidebarCollapsed(isCompactAccountSidebar);
    document.documentElement.removeAttribute('data-account-sidebar-initially-collapsed');

    window.addEventListener('resize', () => {
        if (compactAccountSidebarMedia.matches !== isCompactAccountSidebar) {
            isCompactAccountSidebar = compactAccountSidebarMedia.matches;

            if (!hasManualSidebarPreference) {
                setAccountSidebarCollapsed(isCompactAccountSidebar);
            }
        }
    });

    accountSidebarCollapseButton.addEventListener('click', () => {
        const isCollapsed = !accountShell.classList.contains('account-shell-collapsed');

        if (window.matchMedia('(min-width: 48rem)').matches) {
            animateSidebarResize(
                accountShell,
                'account-shell-motion-enabled',
                'grid-template-columns',
                () => setAccountSidebarCollapsed(isCollapsed, true),
            );
        } else {
            setAccountSidebarCollapsed(isCollapsed, true);
        }
    });
}

const destinationTrack = document.querySelector('[data-destination-track]');
const destinationCards = destinationTrack
    ? Array.from(destinationTrack.querySelectorAll('[data-destination-card]'))
    : [];
const hero = document.querySelector('[data-hero]');
const heroTitle = document.querySelector('[data-hero-title]');
const heroRegion = document.querySelector('[data-hero-region]');
const heroCategory = document.querySelector('[data-hero-category]');
const heroDescription = document.querySelector('[data-hero-description]');
const heroCta = document.querySelector('[data-hero-cta]');
const destinationCount = document.querySelector('[data-destination-count]');
const destinationProgress = document.querySelector('[data-destination-progress]');
const destinationAutoplayToggle = document.querySelector('[data-destination-autoplay]');
const heroImage = hero?.querySelector('[data-hero-image]');
const nextHeroImage = hero?.querySelector('[data-hero-image-next]');

if (
    destinationTrack instanceof HTMLElement &&
    destinationCards.length > 0 &&
    hero instanceof HTMLElement &&
    heroTitle instanceof HTMLElement &&
    heroRegion instanceof HTMLElement &&
    heroCategory instanceof HTMLElement &&
    heroDescription instanceof HTMLElement &&
    destinationCount instanceof HTMLElement &&
    destinationProgress instanceof HTMLElement &&
    destinationAutoplayToggle instanceof HTMLButtonElement &&
    heroImage instanceof HTMLImageElement &&
    nextHeroImage instanceof HTMLImageElement
) {
    const progressBar = destinationProgress.querySelector('span');
    let activeIndex = Math.max(
        0,
        destinationCards.findIndex((card) => card.hasAttribute('data-featured')),
    );
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const autoplayDelay = 4000;
    let activeHeroImage = heroImage;
    let inactiveHeroImage = nextHeroImage;
    let autoplayTimer;
    let isUserPaused = false;
    let hasHeroFocus = false;
    let finishBackgroundTransition = null;
    let backgroundRequestId = 0;
    let activeCardAnimations = [];
    let activeGhostNodes = [];

    const updateHeroBackground = (imageSource, shouldAnimate) => {
        const requestId = ++backgroundRequestId;

        finishBackgroundTransition?.();

        if (activeHeroImage.currentSrc === imageSource || activeHeroImage.src === imageSource) {
            return;
        }

        if (!shouldAnimate || prefersReducedMotion.matches) {
            activeHeroImage.src = imageSource;
            inactiveHeroImage.src = imageSource;
            inactiveHeroImage.style.visibility = 'hidden';
            activeHeroImage.style.zIndex = '';
            activeHeroImage.style.transform = '';
            activeHeroImage.style.opacity = '';
            inactiveHeroImage.style.zIndex = '';
            inactiveHeroImage.style.transform = '';
            inactiveHeroImage.style.opacity = '';

            return;
        }

        inactiveHeroImage.src = imageSource;
        inactiveHeroImage.style.visibility = 'hidden';
        inactiveHeroImage.style.zIndex = '';
        inactiveHeroImage.style.transform = '';
        inactiveHeroImage.style.opacity = '';

        const startTransition = () => {
            if (requestId !== backgroundRequestId) {
                return;
            }

            const outgoingImage = activeHeroImage;
            const incomingImage = inactiveHeroImage;
            const easing = EASE_SILK_CSS;
            let isFinished = false;

            outgoingImage.style.zIndex = '-2';
            incomingImage.style.zIndex = '-1';
            incomingImage.style.visibility = 'visible';

            const incomingAnimation = incomingImage.animate(
                [
                    { opacity: 0, transform: 'scale(1.03)' },
                    { opacity: 1, transform: 'scale(1)' },
                ],
                { duration: 800, easing, fill: 'forwards' },
            );

            const finish = () => {
                if (isFinished) {
                    return;
                }

                isFinished = true;
                incomingAnimation.cancel();
                outgoingImage.src = imageSource;
                outgoingImage.style.zIndex = '';
                outgoingImage.style.transform = '';
                outgoingImage.style.opacity = '';
                outgoingImage.style.visibility = 'hidden';
                incomingImage.style.zIndex = '';
                incomingImage.style.transform = '';
                incomingImage.style.opacity = '';
                activeHeroImage = incomingImage;
                inactiveHeroImage = outgoingImage;
                finishBackgroundTransition = null;
            };

            finishBackgroundTransition = finish;
            incomingAnimation.finished.then(finish).catch(() => { });
        };

        if (typeof inactiveHeroImage.decode === 'function') {
            inactiveHeroImage.decode().then(startTransition).catch((error) => {
                console.error('Foto destinasi tidak dapat dimuat untuk hero.', error);
                if (activeHeroImage === heroImage || activeHeroImage === nextHeroImage) {
                    activeHeroImage.src = imageSource;
                }
            });
        } else {
            inactiveHeroImage.addEventListener('load', startTransition, { once: true });
        }
    };

    const finishCardAnimations = () => {
        activeCardAnimations.forEach((animation) => animation.cancel());
        activeCardAnimations = [];
        activeGhostNodes.forEach((node) => node.remove());
        activeGhostNodes = [];
        destinationCards.forEach((card) => {
            card.style.transformOrigin = '';
            card.style.zIndex = '';
        });
    };

    const updateFeaturedCardAttributes = (activeCard) => {
        destinationCards.forEach((card) => {
            const isSelected = card === activeCard;

            card.classList.toggle('destination-card-featured', isSelected);
            if (card instanceof HTMLButtonElement) {
                card.setAttribute('aria-pressed', String(isSelected));
            }
            card.toggleAttribute('data-featured', isSelected);
            if (isSelected) {
                card.setAttribute('aria-current', 'true');
            } else {
                card.removeAttribute('aria-current');
            }
        });
    };

    const rotateTrackToActiveCard = (selectedCard, direction, shouldAnimate) => {
        finishCardAnimations();
        destinationTrack.scrollLeft = 0;

        const currentCards = Array.from(destinationTrack.querySelectorAll('[data-destination-card]'));
        const targetPos = currentCards.indexOf(selectedCard);

        if (targetPos <= 0) {
            updateFeaturedCardAttributes(selectedCard);

            return;
        }

        const shouldRunMotion = shouldAnimate && !prefersReducedMotion.matches;
        const trackRect = shouldRunMotion ? destinationTrack.getBoundingClientRect() : null;
        const beforeRects = shouldRunMotion
            ? new Map(currentCards.map((card) => [card, card.getBoundingClientRect()]))
            : null;
        const easing = EASE_SILK_CSS;

        if (shouldRunMotion && direction >= 0 && trackRect && beforeRects) {
            currentCards.slice(0, targetPos).forEach((exitingCard, exitingIndex) => {
                const rect = beforeRects.get(exitingCard);

                if (!rect) {
                    return;
                }

                // Clone while exiting card still carries featured styling so the fade-out stays crisp.
                const ghost = exitingCard.cloneNode(true);

                if (!(ghost instanceof HTMLElement)) {
                    return;
                }

                ghost.setAttribute('aria-hidden', 'true');
                ghost.removeAttribute('href');
                ghost.tabIndex = -1;
                ghost.style.position = 'absolute';
                ghost.style.left = `${rect.left - trackRect.left}px`;
                ghost.style.top = `${rect.top - trackRect.top}px`;
                ghost.style.width = `${rect.width}px`;
                ghost.style.height = `${rect.height}px`;
                ghost.style.margin = '0';
                ghost.style.pointerEvents = 'none';
                ghost.style.zIndex = '0';
                destinationTrack.appendChild(ghost);
                activeGhostNodes.push(ghost);

                const exitOffset = exitingIndex === 0 ? -Math.round(rect.width * 0.45) : -24;
                const ghostAnim = ghost.animate(
                    [
                        { opacity: 1, transform: 'translateX(0)' },
                        { opacity: 0, transform: `translateX(${exitOffset}px)` },
                    ],
                    { duration: 280, easing, fill: 'forwards' },
                );

                activeCardAnimations.push(ghostAnim);
                ghostAnim.finished
                    .then(() => {
                        ghost.remove();
                    })
                    .catch(() => { });
            });
        }

        updateFeaturedCardAttributes(selectedCard);

        // Rotate DOM order so the active card is always anchored at the leading left edge.
        if (direction < 0) {
            const incomingCards = currentCards.slice(targetPos);

            for (let i = incomingCards.length - 1; i >= 0; i -= 1) {
                destinationTrack.prepend(incomingCards[i]);
            }
        } else {
            currentCards.slice(0, targetPos).forEach((card) => {
                destinationTrack.appendChild(card);
            });
        }

        if (!shouldRunMotion || !beforeRects) {
            return;
        }

        const animateCardFlip = (card, beforeRect, afterRect, zIndex = '') => {
            const deltaX = beforeRect.left - afterRect.left;
            const scaleX = afterRect.width > 0 ? beforeRect.width / afterRect.width : 1;
            const scaleY = afterRect.height > 0 ? beforeRect.height / afterRect.height : 1;

            if (Math.abs(deltaX) <= 0.5 && Math.abs(scaleX - 1) <= 0.01 && Math.abs(scaleY - 1) <= 0.01) {
                return;
            }

            card.style.transformOrigin = 'bottom left';
            if (zIndex !== '') {
                card.style.zIndex = zIndex;
            }

            const anim = card.animate(
                [
                    { transform: `translateX(${deltaX}px) scale(${scaleX}, ${scaleY})` },
                    { transform: 'translateX(0) scale(1, 1)' },
                ],
                { duration: 550, easing },
            );

            activeCardAnimations.push(anim);
            anim.finished
                .then(() => {
                    card.style.transformOrigin = '';
                    card.style.zIndex = '';
                })
                .catch(() => {
                    card.style.transformOrigin = '';
                    card.style.zIndex = '';
                });
        };

        currentCards.forEach((card, previousDomIndex) => {
            const beforeRect = beforeRects.get(card);

            if (!beforeRect) {
                return;
            }

            const afterRect = card.getBoundingClientRect();

            if (direction >= 0) {
                if (previousDomIndex >= targetPos) {
                    animateCardFlip(card, beforeRect, afterRect, '1');
                } else {
                    const tailAnim = card.animate([{ opacity: 0 }, { opacity: 1 }], {
                        duration: 550,
                        delay: 120,
                        easing,
                        fill: 'both',
                    });

                    activeCardAnimations.push(tailAnim);
                }
            } else if (previousDomIndex >= targetPos) {
                const prependAnim = card.animate(
                    [
                        { opacity: 0, transform: `translateX(-${Math.round(afterRect.width * 0.45)}px)` },
                        { opacity: 1, transform: 'translateX(0)' },
                    ],
                    { duration: 550, easing },
                );

                activeCardAnimations.push(prependAnim);
            } else {
                animateCardFlip(card, beforeRect, afterRect);
            }
        });
    };

    const scheduleAutoplay = () => {
        window.clearTimeout(autoplayTimer);

        if (
            destinationCards.length < 2 ||
            isUserPaused ||
            hasHeroFocus ||
            document.hidden ||
            prefersReducedMotion.matches
        ) {
            return;
        }

        autoplayTimer = window.setTimeout(() => {
            selectDestination(activeIndex + 1, true, 1);
        }, autoplayDelay);
    };

    const selectDestination = (index, shouldScroll = true, direction = 1, shouldAnimate = true) => {
        const previousIndex = activeIndex;
        activeIndex = (index + destinationCards.length) % destinationCards.length;
        const selectedCard = destinationCards[activeIndex];
        const image = selectedCard.querySelector('img');

        if (!(image instanceof HTMLImageElement) || !image.src) {
            console.error(`Foto destinasi ${selectedCard.dataset.name ?? ''} tidak tersedia.`);

            return;
        }

        heroTitle.textContent = selectedCard.dataset.name ?? '';
        heroRegion.textContent = selectedCard.dataset.region ?? '';
        heroCategory.textContent = selectedCard.dataset.category ?? '';
        heroDescription.textContent = selectedCard.dataset.description ?? '';
        if (heroCta instanceof HTMLAnchorElement && selectedCard.dataset.href) {
            heroCta.href = selectedCard.dataset.href;
        }

        updateHeroBackground(image.src, shouldAnimate && previousIndex !== activeIndex);

        destinationCount.textContent = `${String(activeIndex + 1).padStart(2, '0')} / ${String(destinationCards.length).padStart(2, '0')}`;
        destinationProgress.setAttribute('aria-valuenow', String(activeIndex + 1));

        if (progressBar instanceof HTMLElement) {
            progressBar.style.width = `${((activeIndex + 1) / destinationCards.length) * 100}%`;
        }

        if (shouldScroll) {
            rotateTrackToActiveCard(selectedCard, direction, shouldAnimate && previousIndex !== activeIndex);
        } else {
            updateFeaturedCardAttributes(selectedCard);
        }

        scheduleAutoplay();
    };

    document.querySelector('[data-destination-prev]')?.addEventListener('click', () => {
        selectDestination(activeIndex - 1, true, -1);
    });

    document.querySelector('[data-destination-next]')?.addEventListener('click', () => {
        selectDestination(activeIndex + 1, true, 1);
    });

    destinationAutoplayToggle.addEventListener('click', () => {
        isUserPaused = !isUserPaused;
        destinationAutoplayToggle.setAttribute('aria-pressed', String(isUserPaused));
        destinationAutoplayToggle.classList.toggle('is-paused', isUserPaused);
        destinationAutoplayToggle.setAttribute(
            'aria-label',
            isUserPaused ? 'Mulai slide otomatis' : 'Jeda slide otomatis',
        );
        destinationCount.setAttribute('aria-live', isUserPaused ? 'polite' : 'off');

        if (!isUserPaused) {
            hasHeroFocus = false;
        }

        scheduleAutoplay();
    });

    hero.addEventListener('focusin', (event) => {
        if (event.target instanceof Element && event.target.matches(':focus-visible')) {
            hasHeroFocus = true;
            scheduleAutoplay();
        }
    });
    hero.addEventListener('focusout', (event) => {
        if (!(event.relatedTarget instanceof Node) || !hero.contains(event.relatedTarget)) {
            hasHeroFocus = false;
            scheduleAutoplay();
        }
    });
    document.addEventListener('visibilitychange', scheduleAutoplay);
    prefersReducedMotion.addEventListener('change', () => {
        if (prefersReducedMotion.matches) {
            finishBackgroundTransition?.();
            destinationAutoplayToggle.disabled = true;
            destinationAutoplayToggle.classList.add('is-paused');
            destinationAutoplayToggle.setAttribute('aria-pressed', 'true');
            destinationAutoplayToggle.setAttribute(
                'aria-label',
                'Slide otomatis nonaktif karena preferensi gerakan',
            );
            destinationCount.setAttribute('aria-live', 'polite');
        } else {
            destinationAutoplayToggle.disabled = false;
            destinationAutoplayToggle.classList.toggle('is-paused', isUserPaused);
            destinationAutoplayToggle.setAttribute('aria-pressed', String(isUserPaused));
            destinationAutoplayToggle.setAttribute(
                'aria-label',
                isUserPaused ? 'Mulai slide otomatis' : 'Jeda slide otomatis',
            );
            destinationCount.setAttribute('aria-live', isUserPaused ? 'polite' : 'off');
        }

        scheduleAutoplay();
    });

    if (prefersReducedMotion.matches) {
        destinationAutoplayToggle.disabled = true;
        destinationAutoplayToggle.classList.add('is-paused');
        destinationAutoplayToggle.setAttribute('aria-pressed', 'true');
        destinationAutoplayToggle.setAttribute(
            'aria-label',
            'Slide otomatis nonaktif karena preferensi gerakan',
        );
        destinationCount.setAttribute('aria-live', 'polite');
    }

    selectDestination(activeIndex, true, 1, false);
}

const customSelectInstances = [];

const closeAllCustomSelects = (except = null) => {
    customSelectInstances.forEach((instance) => {
        if (instance !== except) {
            instance.setOpen(false);
        }
    });
};

const enhanceCustomSelect = (select) => {
    if (!(select instanceof HTMLSelectElement) || select.dataset.customSelectReady === 'true') {
        return;
    }

    select.dataset.customSelectReady = 'true';

    const wrapper = document.createElement('div');
    wrapper.className = 'custom-select';

    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'custom-select-trigger';
    trigger.setAttribute('aria-haspopup', 'listbox');
    trigger.setAttribute('aria-expanded', 'false');

    const labelSpan = document.createElement('span');
    const chevron = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    chevron.setAttribute('viewBox', '0 0 16 16');
    chevron.setAttribute('aria-hidden', 'true');
    chevron.classList.add('custom-select-chevron');
    const chevronPath = document.createElementNS('http://www.w3.org/2000/svg', 'path');
    chevronPath.setAttribute('d', 'M4 6l4 4 4-4');
    chevron.appendChild(chevronPath);
    trigger.append(labelSpan, chevron);

    const menu = document.createElement('div');
    menu.className = 'custom-select-menu is-portal';
    menu.setAttribute('role', 'listbox');
    menu.setAttribute('aria-hidden', 'true');
    menu.inert = true;

    const optionButtons = Array.from(select.options).map((opt) => {
        const optionBtn = document.createElement('button');
        optionBtn.type = 'button';
        optionBtn.className = 'custom-select-option';
        optionBtn.setAttribute('role', 'option');
        optionBtn.dataset.value = opt.value;
        optionBtn.textContent = opt.textContent;
        menu.appendChild(optionBtn);

        return optionBtn;
    });

    const positionMenu = () => {
        const rect = trigger.getBoundingClientRect();
        const menuWidth = Math.max(Math.round(rect.width), 208);
        const maxLeft = Math.max(12, window.innerWidth - menuWidth - 12);
        const left = Math.min(Math.max(12, Math.round(rect.left)), maxLeft);
        const top = Math.round(rect.bottom + 8);

        menu.style.minWidth = `${menuWidth}px`;
        menu.style.left = `${left}px`;
        menu.style.top = `${top}px`;
    };

    const syncSelection = () => {
        const activeOption = select.options[select.selectedIndex] ?? select.options[0];
        labelSpan.textContent = activeOption?.textContent ?? '';

        optionButtons.forEach((btn) => {
            const isSelected = btn.dataset.value === select.value;
            btn.classList.toggle('is-selected', isSelected);
            btn.setAttribute('aria-selected', String(isSelected));
        });
    };

    const setOpen = (isOpen) => {
        if (isOpen) {
            positionMenu();
        }
        wrapper.classList.toggle('is-open', isOpen);
        menu.classList.toggle('is-open', isOpen);
        menu.setAttribute('aria-hidden', String(!isOpen));
        menu.inert = !isOpen;
        trigger.setAttribute('aria-expanded', String(isOpen));
    };

    select.parentNode?.insertBefore(wrapper, select);
    wrapper.append(select, trigger);
    document.body.appendChild(menu);
    select.classList.add('custom-select-native');
    select.tabIndex = -1;
    select.setAttribute('aria-hidden', 'true');

    // Keep label click focusing the custom trigger instead of the hidden select.
    const parentLabel = wrapper.closest('label');
    if (parentLabel instanceof HTMLLabelElement) {
        const triggerId = `${select.id}-trigger`;
        trigger.id = triggerId;
        parentLabel.setAttribute('for', triggerId);
    }

    syncSelection();
    select.addEventListener('change', syncSelection);

    const instance = { wrapper, trigger, menu, setOpen, positionMenu };
    customSelectInstances.push(instance);

    trigger.addEventListener('click', (event) => {
        event.preventDefault();
        const nextOpen = !wrapper.classList.contains('is-open');
        closeAllCustomSelects(nextOpen ? instance : null);
        setOpen(nextOpen);
    });

    optionButtons.forEach((btn) => {
        btn.addEventListener('click', (event) => {
            event.preventDefault();
            select.value = btn.dataset.value ?? '';
            syncSelection();
            setOpen(false);
            select.dispatchEvent(new Event('change', { bubbles: true }));
            trigger.focus();
        });
    });

    const handleViewportChange = () => {
        if (wrapper.classList.contains('is-open')) {
            positionMenu();
        }
    };

    window.addEventListener('resize', handleViewportChange, { passive: true });
    window.addEventListener('scroll', handleViewportChange, { passive: true });
};

document.querySelectorAll('select[data-custom-select]').forEach(enhanceCustomSelect);

if (customSelectInstances.length > 0) {
    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Node)) {
            return;
        }

        if (
            !customSelectInstances.some(
                (inst) => inst.wrapper.contains(event.target) || inst.menu.contains(event.target),
            )
        ) {
            closeAllCustomSelects();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }

        const openInstance = customSelectInstances.find((inst) => inst.wrapper.classList.contains('is-open'));
        if (openInstance) {
            event.preventDefault();
            openInstance.setOpen(false);
            openInstance.trigger.focus();
        }
    });
}

document.querySelectorAll('select[data-auto-submit-select]').forEach((select) => {
    select.addEventListener('change', () => {
        select.form?.requestSubmit();
    });
});

document.querySelectorAll('[data-month-picker]').forEach((picker) => {
    const input = picker.querySelector('[data-month-picker-input]');
    const trigger = picker.querySelector('[data-month-picker-trigger]');
    const labelEl = picker.querySelector('[data-month-picker-label]');

    if (!(input instanceof HTMLInputElement) || !(trigger instanceof HTMLButtonElement) || !(labelEl instanceof HTMLElement)) {
        return;
    }

    const monthShort = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const initialParts = /^(\d{4})-(\d{2})$/.exec(input.value);
    let viewYear = initialParts ? Number.parseInt(initialParts[1], 10) : new Date().getFullYear();

    const menu = document.createElement('div');
    menu.className = 'admin-month-portal-menu';
    menu.setAttribute('role', 'dialog');
    menu.setAttribute('aria-label', 'Pilih bulan proyek');
    menu.setAttribute('aria-hidden', 'true');
    menu.inert = true;

    const head = document.createElement('div');
    head.className = 'admin-month-portal-head';

    const prevBtn = document.createElement('button');
    prevBtn.type = 'button';
    prevBtn.className = 'admin-month-nav-btn';
    prevBtn.setAttribute('aria-label', 'Tahun sebelumnya');
    prevBtn.textContent = '‹';

    const yearLabel = document.createElement('strong');
    yearLabel.className = 'admin-month-year-label';

    const nextBtn = document.createElement('button');
    nextBtn.type = 'button';
    nextBtn.className = 'admin-month-nav-btn';
    nextBtn.setAttribute('aria-label', 'Tahun berikutnya');
    nextBtn.textContent = '›';

    head.append(prevBtn, yearLabel, nextBtn);

    const grid = document.createElement('div');
    grid.className = 'admin-month-portal-grid';

    const monthButtons = monthShort.map((name, index) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'admin-month-option';
        btn.dataset.monthIndex = String(index + 1).padStart(2, '0');
        btn.textContent = name;
        grid.appendChild(btn);

        return btn;
    });

    const footer = document.createElement('div');
    footer.className = 'admin-month-portal-footer';

    const clearBtn = document.createElement('button');
    clearBtn.type = 'button';
    clearBtn.className = 'admin-month-clear-btn';
    clearBtn.textContent = 'Semua bulan';
    footer.appendChild(clearBtn);

    menu.append(head, grid, footer);
    document.body.appendChild(menu);

    const syncUi = () => {
        yearLabel.textContent = String(viewYear);
        const currentValue = input.value;
        monthButtons.forEach((btn) => {
            const candidate = `${viewYear}-${btn.dataset.monthIndex}`;
            const isSelected = candidate === currentValue;
            btn.classList.toggle('is-selected', isSelected);
            btn.setAttribute('aria-pressed', String(isSelected));
        });
        clearBtn.classList.toggle('is-selected', currentValue === '');
    };

    const positionMenu = () => {
        const rect = trigger.getBoundingClientRect();
        const width = Math.max(248, Math.round(rect.width));
        const maxLeft = Math.max(12, window.innerWidth - width - 12);
        const left = Math.min(Math.max(12, Math.round(rect.left)), maxLeft);
        const top = Math.round(rect.bottom + 8);
        menu.style.width = `${width}px`;
        menu.style.left = `${left}px`;
        menu.style.top = `${top}px`;
    };

    const setOpen = (isOpen) => {
        if (isOpen) {
            syncUi();
            positionMenu();
        }
        picker.classList.toggle('is-open', isOpen);
        menu.classList.toggle('is-open', isOpen);
        menu.setAttribute('aria-hidden', String(!isOpen));
        menu.inert = !isOpen;
        trigger.setAttribute('aria-expanded', String(isOpen));
    };

    trigger.addEventListener('click', (event) => {
        event.preventDefault();
        closeAllCustomSelects();
        setOpen(!menu.classList.contains('is-open'));
    });

    prevBtn.addEventListener('click', () => {
        viewYear -= 1;
        syncUi();
    });

    nextBtn.addEventListener('click', () => {
        viewYear += 1;
        syncUi();
    });

    monthButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const monthNum = btn.dataset.monthIndex;
            const nextVal = `${viewYear}-${monthNum}`;
            input.value = nextVal;
            const monthIdx = Number.parseInt(monthNum ?? '1', 10) - 1;
            labelEl.textContent = `${monthShort[monthIdx] ?? monthNum} ${viewYear}`;
            setOpen(false);
            if (picker.hasAttribute('data-auto-submit-month')) {
                input.form?.requestSubmit();
            }
        });
    });

    clearBtn.addEventListener('click', () => {
        input.value = '';
        labelEl.textContent = 'Semua bulan';
        setOpen(false);
        if (picker.hasAttribute('data-auto-submit-month')) {
            input.form?.requestSubmit();
        }
    });

    document.addEventListener('click', (event) => {
        if (event.target instanceof Node && !picker.contains(event.target) && !menu.contains(event.target)) {
            setOpen(false);
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && menu.classList.contains('is-open')) {
            event.preventDefault();
            setOpen(false);
            trigger.focus();
        }
    });

    window.addEventListener('resize', () => {
        if (menu.classList.contains('is-open')) {
            positionMenu();
        }
    }, { passive: true });
    window.addEventListener('scroll', () => {
        if (menu.classList.contains('is-open')) {
            positionMenu();
        }
    }, { passive: true });
});

const projectCreateToggle = document.querySelector('[data-toggle-project-create]');
const projectCreatePanel = document.querySelector('[data-project-create-panel]');
if (projectCreateToggle instanceof HTMLButtonElement && projectCreatePanel instanceof HTMLElement) {
    const PROJECT_CREATE_DURATION = MOTION_DURATIONS_MS.accordion;
    const PROJECT_CREATE_EASING = EASE_SILK_CSS;
    let projectCreateAnim = null;
    let projectCreateState = projectCreatePanel.hasAttribute('hidden') ? 'closed' : 'open';

    const finishStyles = () => {
        projectCreateAnim = null;
        projectCreatePanel.style.height = '';
        projectCreatePanel.style.opacity = '';
        projectCreatePanel.style.overflow = '';
    };

    projectCreateToggle.addEventListener('click', () => {
        const shouldOpen = projectCreatePanel.hasAttribute('hidden') || projectCreateState === 'closing';
        projectCreateToggle.setAttribute('aria-expanded', String(shouldOpen));

        if (projectCreateAnim) {
            projectCreateAnim.cancel();
            projectCreateAnim = null;
        }

        const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (prefersReduced || typeof projectCreatePanel.animate !== 'function') {
            projectCreatePanel.toggleAttribute('hidden', !shouldOpen);
            projectCreateState = shouldOpen ? 'open' : 'closed';
            finishStyles();
            return;
        }

        if (shouldOpen) {
            projectCreateState = 'opening';
            const startHeight = projectCreatePanel.hasAttribute('hidden')
                ? 0
                : projectCreatePanel.getBoundingClientRect().height;
            const startOpacity = projectCreatePanel.hasAttribute('hidden')
                ? 0
                : Number.parseFloat(window.getComputedStyle(projectCreatePanel).opacity || '1');

            projectCreatePanel.removeAttribute('hidden');
            projectCreatePanel.style.overflow = 'hidden';
            projectCreatePanel.style.height = 'auto';
            const targetHeight = projectCreatePanel.scrollHeight;
            projectCreatePanel.style.height = `${startHeight}px`;

            projectCreateAnim = projectCreatePanel.animate(
                [
                    { height: `${startHeight}px`, opacity: startOpacity },
                    { height: `${targetHeight}px`, opacity: 1 },
                ],
                {
                    duration: PROJECT_CREATE_DURATION,
                    easing: PROJECT_CREATE_EASING,
                    fill: 'forwards',
                },
            );
            projectCreateAnim.onfinish = () => {
                projectCreateAnim?.cancel();
                projectCreateState = 'open';
                finishStyles();
            };
        } else {
            projectCreateState = 'closing';
            const startHeight = projectCreatePanel.getBoundingClientRect().height;
            const startOpacity = Number.parseFloat(window.getComputedStyle(projectCreatePanel).opacity || '1');
            projectCreatePanel.style.overflow = 'hidden';

            projectCreateAnim = projectCreatePanel.animate(
                [
                    { height: `${startHeight}px`, opacity: startOpacity },
                    { height: '0px', opacity: 0 },
                ],
                {
                    duration: PROJECT_CREATE_DURATION,
                    easing: PROJECT_CREATE_EASING,
                    fill: 'forwards',
                },
            );
            projectCreateAnim.onfinish = () => {
                projectCreateAnim?.cancel();
                projectCreatePanel.setAttribute('hidden', '');
                projectCreateState = 'closed';
                finishStyles();
            };
        }
    });
}

const proofModal = document.querySelector('[data-proof-modal]');
const datePickerModal = document.querySelector('[data-date-picker-modal]');

if (proofModal instanceof HTMLElement) {
    const modalForm = proofModal.querySelector('[data-proof-modal-form]');
    const modalProject = proofModal.querySelector('[data-proof-modal-project]');
    const modalTerm = proofModal.querySelector('[data-proof-modal-term]');
    const modalAmount = proofModal.querySelector('[data-proof-modal-amount]');
    const modalDate = proofModal.querySelector('[data-proof-modal-date]');
    const modalDateTrigger = proofModal.querySelector('[data-date-picker-trigger]');
    const modalFile = proofModal.querySelector('[data-proof-modal-file]');
    const modalExisting = proofModal.querySelector('[data-proof-modal-existing]');
    let lastTrigger = null;

    const closeModal = () => {
        proofModal.classList.remove('is-open');
        proofModal.setAttribute('aria-hidden', 'true');
        window.setTimeout(() => {
            if (!proofModal.classList.contains('is-open')) {
                proofModal.hidden = true;
            }
        }, 200);
        if (lastTrigger instanceof HTMLElement) {
            lastTrigger.focus();
        }
    };

    document.addEventListener('click', (event) => {
        const openBtn = event.target instanceof Element ? event.target.closest('[data-open-proof-modal]') : null;
        if (openBtn instanceof HTMLButtonElement && modalForm instanceof HTMLFormElement) {
            lastTrigger = openBtn;
            modalForm.action = openBtn.dataset.action ?? '';
            if (modalProject instanceof HTMLElement) {
                modalProject.textContent = `${openBtn.dataset.projectCode ?? ''} · ${openBtn.dataset.projectName ?? ''}`;
            }
            if (modalTerm instanceof HTMLElement) {
                modalTerm.textContent = openBtn.dataset.termName ?? 'Upload bukti pembayaran';
            }
            if (modalAmount instanceof HTMLElement) {
                modalAmount.textContent = openBtn.dataset.termAmount ?? '';
            }
            if (modalDate instanceof HTMLInputElement) {
                modalDate.value = openBtn.dataset.defaultDate ?? '';
                modalDate.dispatchEvent(new Event('admin-date-sync'));
            }
            if (modalFile instanceof HTMLInputElement) {
                modalFile.value = '';
            }
            if (modalExisting instanceof HTMLElement) {
                const existing = openBtn.dataset.existingProof ?? '';
                if (existing !== '') {
                    modalExisting.textContent = `Bukti saat ini: ${existing} (opsional unggah pengganti)`;
                    modalExisting.hidden = false;
                } else {
                    modalExisting.hidden = true;
                }
            }

            proofModal.hidden = false;
            proofModal.setAttribute('aria-hidden', 'false');
            window.requestAnimationFrame(() => {
                proofModal.classList.add('is-open');
                if (modalDateTrigger instanceof HTMLButtonElement) {
                    modalDateTrigger.focus();
                }
            });
            return;
        }

        const closeBtn = event.target instanceof Element ? event.target.closest('[data-close-proof-modal]') : null;
        if (closeBtn) {
            closeModal();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !proofModal.hidden && (!(datePickerModal instanceof HTMLElement) || datePickerModal.hidden)) {
            event.preventDefault();
            closeModal();
        }
    });
}

const clientReplyForm = document.querySelector('[data-client-reply-form]');
if (clientReplyForm instanceof HTMLFormElement) {
    const clientTextarea = clientReplyForm.querySelector('textarea[name="pesan"]');
    const clientCounter = clientReplyForm.querySelector('[data-client-reply-counter]');

    if (clientTextarea instanceof HTMLTextAreaElement) {
        const updateClientCounter = () => {
            if (clientCounter instanceof HTMLElement) {
                clientCounter.textContent = `${clientTextarea.value.length}/500`;
            }
        };

        clientTextarea.addEventListener('input', updateClientCounter);
        clientTextarea.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' && !event.shiftKey) {
                event.preventDefault();
                clientReplyForm.requestSubmit();
            }
        });
        updateClientCounter();
    }
}

if (datePickerModal instanceof HTMLElement) {
    const monthNamesFull = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];
    const monthNamesShort = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const dayNamesFull = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    const monthTitleEl = datePickerModal.querySelector('[data-date-modal-month-title]');
    const gridEl = datePickerModal.querySelector('[data-date-modal-grid]');
    const previewEl = datePickerModal.querySelector('[data-date-modal-preview]');
    const prevBtn = datePickerModal.querySelector('[data-date-modal-prev]');
    const nextBtn = datePickerModal.querySelector('[data-date-modal-next]');
    const confirmBtn = datePickerModal.querySelector('[data-date-modal-confirm]');

    const parseYmd = (value) => {
        const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(value ?? '').trim());
        if (!match) {
            return null;
        }
        const y = Number.parseInt(match[1], 10);
        const m = Number.parseInt(match[2], 10) - 1;
        const d = Number.parseInt(match[3], 10);
        const dateObj = new Date(y, m, d);
        if (dateObj.getFullYear() !== y || dateObj.getMonth() !== m || dateObj.getDate() !== d) {
            return null;
        }

        return dateObj;
    };

    const toYmd = (dateObj) => {
        const y = dateObj.getFullYear();
        const m = String(dateObj.getMonth() + 1).padStart(2, '0');
        const d = String(dateObj.getDate()).padStart(2, '0');

        return `${y}-${m}-${d}`;
    };

    const formatShortTriggerDate = (value) => {
        const parsed = parseYmd(value);
        if (!parsed) {
            return '';
        }

        return `${String(parsed.getDate()).padStart(2, '0')} ${monthNamesShort[parsed.getMonth()]} ${parsed.getFullYear()}`;
    };

    const formatPreviewDate = (value) => {
        const parsed = parseYmd(value);
        if (!parsed) {
            return 'Pilih tanggal di kalender';
        }

        return `${dayNamesFull[parsed.getDay()]}, ${parsed.getDate()} ${monthNamesFull[parsed.getMonth()]} ${parsed.getFullYear()}`;
    };

    const todayStr = toYmd(new Date());
    let activePicker = null;
    let viewYear = new Date().getFullYear();
    let viewMonth = new Date().getMonth();
    let tempSelectedDate = '';

    const syncPickerUi = (picker) => {
        const input = picker.querySelector('[data-date-picker-input]');
        const display = picker.querySelector('[data-date-picker-display]');
        const clearBtn = picker.querySelector('[data-date-picker-clear]');
        const isRequired = picker.getAttribute('data-required') === 'true';
        const placeholder = picker.getAttribute('data-placeholder') || 'Pilih tanggal...';

        if (!(input instanceof HTMLInputElement) || !(display instanceof HTMLElement)) {
            return;
        }

        const formatted = formatShortTriggerDate(input.value);
        if (formatted !== '') {
            display.textContent = formatted;
            display.classList.remove('is-placeholder');
        } else {
            display.textContent = placeholder;
            display.classList.add('is-placeholder');
        }

        if (clearBtn instanceof HTMLElement) {
            clearBtn.hidden = isRequired || formatted === '';
        }
    };

    const renderCalendar = () => {
        if (!(monthTitleEl instanceof HTMLElement) || !(gridEl instanceof HTMLElement) || !(previewEl instanceof HTMLElement)) {
            return;
        }

        monthTitleEl.textContent = `${monthNamesFull[viewMonth]} ${viewYear}`;
        previewEl.textContent = formatPreviewDate(tempSelectedDate);
        if (confirmBtn instanceof HTMLButtonElement) {
            confirmBtn.disabled = tempSelectedDate === '';
        }

        gridEl.replaceChildren();

        const firstDayOfMonth = new Date(viewYear, viewMonth, 1);
        const startOffset = (firstDayOfMonth.getDay() + 6) % 7;
        const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
        const prevMonthDays = new Date(viewYear, viewMonth, 0).getDate();
        const totalCells = Math.ceil((startOffset + daysInMonth) / 7) * 7;

        for (let cell = 0; cell < totalCells; cell += 1) {
            const cellWrap = document.createElement('div');
            cellWrap.className = 'admin-date-cell';

            if (cell < startOffset) {
                const muted = document.createElement('span');
                muted.className = 'admin-date-day is-muted';
                muted.textContent = String(prevMonthDays - startOffset + cell + 1);
                cellWrap.appendChild(muted);
            } else if (cell >= startOffset + daysInMonth) {
                const muted = document.createElement('span');
                muted.className = 'admin-date-day is-muted';
                muted.textContent = String(cell - (startOffset + daysInMonth) + 1);
                cellWrap.appendChild(muted);
            } else {
                const dayNum = cell - startOffset + 1;
                const cellDate = toYmd(new Date(viewYear, viewMonth, dayNum));
                const dayBtn = document.createElement('button');
                dayBtn.type = 'button';
                dayBtn.className = 'admin-date-day';
                dayBtn.textContent = String(dayNum);

                if (cellDate === tempSelectedDate) {
                    dayBtn.classList.add('is-selected');
                    dayBtn.setAttribute('aria-pressed', 'true');
                } else if (cellDate === todayStr) {
                    dayBtn.classList.add('is-today');
                }

                dayBtn.addEventListener('click', () => {
                    tempSelectedDate = cellDate;
                    renderCalendar();
                });

                cellWrap.appendChild(dayBtn);
            }

            gridEl.appendChild(cellWrap);
        }
    };

    const closeDateModal = () => {
        datePickerModal.classList.remove('is-open');
        datePickerModal.setAttribute('aria-hidden', 'true');
        window.setTimeout(() => {
            if (!datePickerModal.classList.contains('is-open')) {
                datePickerModal.hidden = true;
            }
        }, MOTION_DURATIONS_MS.calendar);
        const trigger = activePicker?.querySelector('[data-date-picker-trigger]');
        if (trigger instanceof HTMLElement) {
            trigger.focus();
        }
    };

    const openDateModal = (picker) => {
        activePicker = picker;
        const input = picker.querySelector('[data-date-picker-input]');
        const parsed = parseYmd(input instanceof HTMLInputElement ? input.value : '');
        const seedDate = parsed ?? new Date();
        viewYear = seedDate.getFullYear();
        viewMonth = seedDate.getMonth();
        tempSelectedDate = parsed ? toYmd(parsed) : todayStr;

        renderCalendar();

        datePickerModal.hidden = false;
        datePickerModal.setAttribute('aria-hidden', 'false');
        window.requestAnimationFrame(() => {
            datePickerModal.classList.add('is-open');
        });
    };

    document.querySelectorAll('[data-date-picker]').forEach((picker) => {
        const input = picker.querySelector('[data-date-picker-input]');
        const trigger = picker.querySelector('[data-date-picker-trigger]');
        const clearBtn = picker.querySelector('[data-date-picker-clear]');

        syncPickerUi(picker);

        if (input instanceof HTMLInputElement) {
            input.addEventListener('admin-date-sync', () => syncPickerUi(picker));
        }

        if (trigger instanceof HTMLButtonElement) {
            trigger.addEventListener('click', () => {
                openDateModal(picker);
            });
        }

        if (clearBtn instanceof HTMLElement) {
            const handleClear = (event) => {
                event.preventDefault();
                event.stopPropagation();
                if (input instanceof HTMLInputElement) {
                    input.value = '';
                    syncPickerUi(picker);
                }
            };
            clearBtn.addEventListener('click', handleClear);
            clearBtn.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' || event.key === ' ') {
                    handleClear(event);
                }
            });
        }
    });

    if (prevBtn instanceof HTMLButtonElement) {
        prevBtn.addEventListener('click', () => {
            if (viewMonth === 0) {
                viewMonth = 11;
                viewYear -= 1;
            } else {
                viewMonth -= 1;
            }
            renderCalendar();
        });
    }

    if (nextBtn instanceof HTMLButtonElement) {
        nextBtn.addEventListener('click', () => {
            if (viewMonth === 11) {
                viewMonth = 0;
                viewYear += 1;
            } else {
                viewMonth += 1;
            }
            renderCalendar();
        });
    }

    if (confirmBtn instanceof HTMLButtonElement) {
        confirmBtn.addEventListener('click', () => {
            if (activePicker && tempSelectedDate !== '') {
                const input = activePicker.querySelector('[data-date-picker-input]');
                if (input instanceof HTMLInputElement) {
                    input.value = tempSelectedDate;
                    syncPickerUi(activePicker);
                }
                const createForm = activePicker.closest('[data-project-create-form]');
                const errorBanner = createForm?.querySelector('[data-project-create-error]');
                if (errorBanner instanceof HTMLElement) {
                    errorBanner.hidden = true;
                }
            }
            closeDateModal();
        });
    }

    datePickerModal.addEventListener('click', (event) => {
        if (event.target instanceof Element && event.target.closest('[data-close-date-modal]')) {
            closeDateModal();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !datePickerModal.hidden) {
            event.preventDefault();
            closeDateModal();
        }
    });
}

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    const errorEl = form.querySelector('[data-project-create-error]');
    const notifyInvalid = (message, focusTarget) => {
        event.preventDefault();
        if (errorEl instanceof HTMLElement) {
            errorEl.textContent = message;
            errorEl.hidden = false;
        } else if (typeof window.empiriseToast === 'function') {
            window.empiriseToast({
                type: 'error',
                title: 'Periksa kembali data Anda',
                message,
            });
        }
        if (focusTarget instanceof HTMLElement) {
            focusTarget.focus();
        }
    };

    const requiredSelects = Array.from(form.querySelectorAll('select[data-custom-select][data-required="true"]'));
    for (const select of requiredSelects) {
        if (select instanceof HTMLSelectElement && select.value === '') {
            const labelText = form.querySelector(`label[for="${select.id}"]`)?.textContent?.trim() || 'Pilihan wajib';
            const customTrigger = select.closest('.custom-select')?.querySelector('.custom-select-trigger');
            notifyInvalid(`${labelText} wajib dipilih terlebih dahulu.`, customTrigger);
            return;
        }
    }

    const requiredDatePickers = Array.from(form.querySelectorAll('[data-date-picker][data-required="true"]'));
    for (const picker of requiredDatePickers) {
        const input = picker.querySelector('[data-date-picker-input]');
        if (input instanceof HTMLInputElement && input.value.trim() === '') {
            const fieldLabel = picker.getAttribute('data-label') || 'Tanggal';
            const trigger = picker.querySelector('[data-date-picker-trigger]');
            notifyInvalid(`${fieldLabel} wajib diisi.`, trigger);
            return;
        }
    }

    if (errorEl instanceof HTMLElement) {
        errorEl.hidden = true;
    }
});

const destinationSearch = document.querySelector('[data-destination-search]');
const destinationRegionFilter = document.querySelector('[data-destination-region]');
const destinationCategoryFilter = document.querySelector('[data-destination-category]');
const destinationListings = Array.from(document.querySelectorAll('[data-destination-listing]'));
const destinationEmptyState = document.querySelector('[data-destination-empty]');
const destinationCountBadge = document.querySelector('[data-destination-count]');
const destinationQuickCategoryButtons = Array.from(
    document.querySelectorAll('[data-destination-quick-category]'),
).filter((button) => button instanceof HTMLButtonElement);
const destinationQuickRegionButtons = Array.from(
    document.querySelectorAll('[data-destination-quick-region]'),
).filter((button) => button instanceof HTMLButtonElement);
const destinationScrollButton = document.querySelector('[data-destination-scroll-results]');
const destinationGrid = document.getElementById('destination-grid');

if (
    destinationSearch instanceof HTMLInputElement &&
    destinationRegionFilter instanceof HTMLSelectElement &&
    destinationCategoryFilter instanceof HTMLSelectElement &&
    destinationListings.length > 0 &&
    destinationEmptyState instanceof HTMLElement
) {
    const syncQuickButtons = () => {
        destinationQuickCategoryButtons.forEach((button) => {
            const isActive = (button.dataset.destinationQuickCategory ?? '') === destinationCategoryFilter.value;
            button.classList.toggle('is-active', isActive);
            button.setAttribute('aria-pressed', String(isActive));
        });

        destinationQuickRegionButtons.forEach((button) => {
            const isActive = (button.dataset.destinationQuickRegion ?? '') === destinationRegionFilter.value;
            button.classList.toggle('is-active', isActive);
            button.setAttribute('aria-pressed', String(isActive));
        });
    };

    const filterDestinations = () => {
        const searchTerm = destinationSearch.value.trim().toLowerCase();
        let visibleCount = 0;

        destinationListings.forEach((listing) => {
            const matchesSearch = (listing.dataset.name ?? '').toLowerCase().includes(searchTerm);
            const matchesRegion =
                destinationRegionFilter.value === '' ||
                listing.dataset.region === destinationRegionFilter.value;
            const matchesCategory =
                destinationCategoryFilter.value === '' ||
                listing.dataset.category === destinationCategoryFilter.value;
            const isVisible = matchesSearch && matchesRegion && matchesCategory;

            listing.classList.toggle('hidden', !isVisible);
            visibleCount += Number(isVisible);
        });

        destinationEmptyState.classList.toggle('hidden', visibleCount > 0);
        if (destinationCountBadge instanceof HTMLElement) {
            destinationCountBadge.textContent = `${visibleCount} destinasi`;
        }
        syncQuickButtons();
    };

    destinationSearch.addEventListener('input', filterDestinations);
    destinationRegionFilter.addEventListener('change', filterDestinations);
    destinationCategoryFilter.addEventListener('change', filterDestinations);

    destinationQuickCategoryButtons.forEach((button) => {
        button.addEventListener('click', () => {
            destinationCategoryFilter.value = button.dataset.destinationQuickCategory ?? '';
            destinationCategoryFilter.dispatchEvent(new Event('change', { bubbles: true }));
        });
    });

    destinationQuickRegionButtons.forEach((button) => {
        button.addEventListener('click', () => {
            destinationRegionFilter.value = button.dataset.destinationQuickRegion ?? '';
            destinationRegionFilter.dispatchEvent(new Event('change', { bubbles: true }));
        });
    });

    if (destinationScrollButton instanceof HTMLButtonElement && destinationGrid instanceof HTMLElement) {
        destinationScrollButton.addEventListener('click', () => {
            filterDestinations();
            destinationGrid.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    }

    syncQuickButtons();
}

const portfolioFilterGroup = document.querySelector('[data-portfolio-filters]');
const portfolioListings = Array.from(document.querySelectorAll('[data-portfolio-listing]'));
const portfolioEmptyState = document.querySelector('[data-portfolio-empty]');

if (portfolioFilterGroup instanceof HTMLElement && portfolioListings.length > 0) {
    const filterButtons = Array.from(portfolioFilterGroup.querySelectorAll('[data-portfolio-filter]'))
        .filter((button) => button instanceof HTMLButtonElement);
    const portfolioTweenEasing = EASE_SILK_CSS;
    let activeCategory = '';

    const setPortfolioFilter = (nextCategory) => {
        if (
            nextCategory === activeCategory &&
            filterButtons.some((button) => button.classList.contains('is-active'))
        ) {
            return;
        }
        activeCategory = nextCategory;

        filterButtons.forEach((button) => {
            const isSelected = (button.dataset.portfolioFilter ?? '') === nextCategory;
            button.classList.toggle('is-active', isSelected);
            button.setAttribute('aria-pressed', String(isSelected));
        });

        let visibleIndex = 0;

        portfolioListings.forEach((listing) => {
            const matches =
                nextCategory === '' ||
                (listing.dataset.category ?? '').trim().toLowerCase() === nextCategory.trim().toLowerCase();

            listing.classList.toggle('hidden', !matches);
            listing.hidden = !matches;

            if (matches) {
                if (!reducedMotion && typeof listing.animate === 'function') {
                    listing.getAnimations?.().forEach((animation) => animation.cancel());
                    listing.animate(
                        [
                            { opacity: 0, transform: 'translateY(10px)' },
                            { opacity: 1, transform: 'translateY(0)' },
                        ],
                        {
                            duration: 340,
                            delay: Math.min(visibleIndex * 35, 175),
                            easing: portfolioTweenEasing,
                            fill: 'backwards',
                        },
                    );
                }
                visibleIndex += 1;
            }
        });

        if (portfolioEmptyState instanceof HTMLElement) {
            portfolioEmptyState.classList.toggle('hidden', visibleIndex > 0);
        }
    };

    filterButtons.forEach((button) => {
        button.addEventListener('click', () => {
            setPortfolioFilter(button.dataset.portfolioFilter ?? '');
        });
    });
}

const portfolioCarousel = document.querySelector('[data-portfolio-carousel]');

if (portfolioCarousel instanceof HTMLElement) {
    const portfolioSlides = Array.from(portfolioCarousel.querySelectorAll('[data-portfolio-slide]'));
    const portfolioDots = Array.from(portfolioCarousel.querySelectorAll('[data-portfolio-dot]'));
    const portfolioPrevious = portfolioCarousel.querySelector('[data-portfolio-prev]');
    const portfolioNext = portfolioCarousel.querySelector('[data-portfolio-next]');

    if (
        portfolioSlides.length > 0 &&
        portfolioSlides.every((slide) => slide instanceof HTMLElement) &&
        portfolioDots.length > 0 &&
        portfolioPrevious instanceof HTMLButtonElement &&
        portfolioNext instanceof HTMLButtonElement
    ) {
        let activePortfolioSlideIndex = Number(portfolioCarousel.dataset.activeIndex ?? 0);
        const portfolioCount = portfolioDots.length;
        let portfolioRebaseTimer = 0;

        const updatePortfolioCarousel = () => {
            portfolioSlides.forEach((slide, index) => {
                const isActive = index === activePortfolioSlideIndex;

                slide.classList.toggle('is-active', isActive);
                slide.setAttribute('aria-hidden', String(!isActive));
                slide.querySelectorAll('a, button').forEach((control) => {
                    if (isActive) {
                        control.removeAttribute('tabindex');
                    } else {
                        control.setAttribute('tabindex', '-1');
                    }
                });
            });

            const activeSlide = portfolioSlides[activePortfolioSlideIndex];
            const activeLogicalIndex = Number(activeSlide.dataset.index);

            portfolioSlides.forEach((slide, index) => {
                const offset = index - activePortfolioSlideIndex;
                const distance = Math.abs(offset);
                const sign = Math.sign(offset);
                const x = distance === 0
                    ? '0px'
                    : `calc(${sign} * (var(--portfolio-active-width) / 2 + var(--portfolio-side-width) * 0.47 + var(--portfolio-gap) + ${distance - 1} * (var(--portfolio-side-width) * 0.94 + var(--portfolio-gap))))`;

                slide.style.setProperty('--portfolio-offset', x);
            });

            portfolioDots.forEach((dot, index) => {
                dot.classList.toggle('is-active', index === activeLogicalIndex);
                dot.setAttribute('aria-pressed', String(index === activeLogicalIndex));
            });
        };

        const rebasePortfolioCarousel = () => {
            window.clearTimeout(portfolioRebaseTimer);
            portfolioRebaseTimer = 0;

            const activeSlide = portfolioSlides[activePortfolioSlideIndex];
            const activeCopy = Number(activeSlide.dataset.copy);

            if (activeCopy === 1) {
                return;
            }

            portfolioCarousel.classList.add('is-rebasing');
            activePortfolioSlideIndex = portfolioCount + Number(activeSlide.dataset.index);
            updatePortfolioCarousel();
            window.requestAnimationFrame(() => {
                window.requestAnimationFrame(() => {
                    portfolioCarousel.classList.remove('is-rebasing');
                });
            });
        };

        const findClosestPortfolioSlide = (logicalIndex) =>
            portfolioSlides
                .map((slide, slideIndex) => ({ slide, slideIndex }))
                .filter(({ slide }) => Number(slide.dataset.index) === logicalIndex)
                .reduce((nearest, current) =>
                    Math.abs(current.slideIndex - activePortfolioSlideIndex) <
                        Math.abs(nearest.slideIndex - activePortfolioSlideIndex)
                        ? current
                        : nearest,
                );

        const selectPortfolio = (index) => {
            window.clearTimeout(portfolioRebaseTimer);
            activePortfolioSlideIndex = Math.max(0, Math.min(index, portfolioSlides.length - 1));
            updatePortfolioCarousel();

            if (Number(portfolioSlides[activePortfolioSlideIndex].dataset.copy) !== 1) {
                portfolioRebaseTimer = window.setTimeout(rebasePortfolioCarousel, 650);
            }
        };

        portfolioPrevious.addEventListener('click', () => {
            selectPortfolio(activePortfolioSlideIndex - 1);
        });

        portfolioNext.addEventListener('click', () => {
            selectPortfolio(activePortfolioSlideIndex + 1);
        });

        portfolioDots.forEach((dot, index) => {
            dot.addEventListener('click', () => {
                selectPortfolio(findClosestPortfolioSlide(index).slideIndex);
            });
        });

        portfolioSlides.forEach((slide) => {
            slide.addEventListener('click', (event) => {
                if (event.target instanceof Element && event.target.closest('a, button')) {
                    return;
                }

                if (slide.classList.contains('is-active')) {
                    const detailLink = slide.querySelector('.text-link');

                    if (detailLink instanceof HTMLAnchorElement) {
                        window.location.assign(detailLink.href);

                        return;
                    }
                }

                const logicalIndex = Number(slide.dataset.index);

                selectPortfolio(findClosestPortfolioSlide(logicalIndex).slideIndex);
            });
        });

        portfolioCarousel.addEventListener('transitionend', (event) => {
            if (
                !(event.target instanceof HTMLElement) ||
                event.propertyName !== 'transform' ||
                event.target !== portfolioSlides[activePortfolioSlideIndex]
            ) {
                return;
            }

            rebasePortfolioCarousel();
        });

        updatePortfolioCarousel();
        window.addEventListener('resize', updatePortfolioCarousel, { passive: true });
    }
}

const portfolioGallery = document.querySelector('[data-portfolio-gallery]');

if (portfolioGallery instanceof HTMLElement) {
    const viewport = portfolioGallery.querySelector('[data-gallery-viewport]');
    const track = portfolioGallery.querySelector('[data-gallery-track]');
    const slides = Array.from(portfolioGallery.querySelectorAll('[data-gallery-slide]'));
    const numberButtons = Array.from(portfolioGallery.querySelectorAll('[data-gallery-index]'));
    const progress = portfolioGallery.querySelector('[data-gallery-progress]');
    const progressBar = portfolioGallery.querySelector('[data-gallery-progress-bar]');

    if (
        viewport instanceof HTMLElement &&
        track instanceof HTMLElement &&
        slides.length > 0 &&
        progress instanceof HTMLElement &&
        progressBar instanceof HTMLElement
    ) {
        let activeSlide = 0;

        const computeBaseOffset = (sideWidth) => {
            // Above 40rem all photos expand in-place inside the max-w-5xl album without horizontal overflow.
            if (window.matchMedia('(min-width: 40rem)').matches || activeSlide <= 0) {
                return 0;
            }

            const parsedGap = Number.parseFloat(getComputedStyle(track).columnGap || getComputedStyle(track).gap || '0');
            const gap = Number.isFinite(parsedGap) ? parsedGap : 0;
            const maxOffset = Math.min(0, viewport.clientWidth - track.scrollWidth);

            return Math.max(maxOffset, -activeSlide * (sideWidth + gap));
        };

        const renderGallery = (instant = false) => {
            if (instant) {
                track.classList.add('is-instant');
            }

            const sampleInactive = slides.find((slide) => !slide.classList.contains('is-active'));
            const sideWidth = sampleInactive
                ? sampleInactive.getBoundingClientRect().width
                : slides[0].getBoundingClientRect().width;

            slides.forEach((slide, index) => {
                const isCurrent = index === activeSlide;

                slide.classList.toggle('is-active', isCurrent);
                slide.setAttribute('aria-pressed', String(isCurrent));
            });

            numberButtons.forEach((btn, index) => {
                const isCurrent = index === activeSlide;

                btn.classList.toggle('is-active', isCurrent);
                btn.setAttribute('aria-pressed', String(isCurrent));
            });

            track.style.transform = `translate3d(${computeBaseOffset(sideWidth)}px, 0, 0)`;

            const total = slides.length;
            const currentHuman = activeSlide + 1;
            progress.setAttribute('aria-valuenow', String(currentHuman));
            progressBar.style.width = `${(currentHuman / total) * 100}%`;

            if (instant) {
                window.requestAnimationFrame(() => {
                    track.classList.remove('is-instant');
                });
            }
        };

        const goToSlide = (nextIndex) => {
            activeSlide = Math.max(0, Math.min(nextIndex, slides.length - 1));
            renderGallery();
        };

        slides.forEach((slide, index) => {
            slide.addEventListener('click', () => goToSlide(index));
        });

        numberButtons.forEach((btn, index) => {
            btn.addEventListener('click', () => goToSlide(index));
        });

        portfolioGallery.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowLeft') {
                event.preventDefault();
                goToSlide(activeSlide - 1);
            } else if (event.key === 'ArrowRight') {
                event.preventDefault();
                goToSlide(activeSlide + 1);
            }
        });

        renderGallery(true);
        window.addEventListener('resize', () => renderGallery(true), { passive: true });
    }
}

const chatToggle = document.querySelector('[data-chat-toggle]');
const assistantPanel = document.querySelector('#assistant-panel');
const assistantClose = document.querySelector('[data-chat-close]');
const assistantInput = document.querySelector('[data-chat-input]');
const assistantBody = document.querySelector('#assistant-body');
const assistantTyping = document.querySelector('#assistant-typing');
const assistantSuggestions = document.querySelector('#assistant-suggestions');
const chatForm = document.querySelector('[data-chat-form]');

/** Riwayat percakapan (maks 20 pesan) untuk konteks AI */
const chatHistory = [];

/**
 * Buat elemen bubble percakapan.
 * @param {'user'|'ai'} role
 * @param {string} text
 */
const createBubble = (role, text) => {
    const wrapper = document.createElement('div');
    wrapper.className = `assistant-bubble assistant-bubble-${role}`;

    if (role === 'ai') {
        const label = document.createElement('span');
        label.className = 'assistant-bubble-label';
        label.textContent = 'Asisten AI';
        wrapper.appendChild(label);
    }

    const p = document.createElement('p');
    // Render teks mentah — tidak sebagai HTML (R15 AGENTS.md: chat dirender sebagai teks)
    p.textContent = text;
    wrapper.appendChild(p);

    return wrapper;
};

/** Scroll ke bawah panel chat */
const scrollToBottom = () => {
    if (assistantBody instanceof HTMLElement) {
        assistantBody.scrollTop = assistantBody.scrollHeight;
    }
};

if (
    chatToggle instanceof HTMLButtonElement &&
    assistantPanel instanceof HTMLElement &&
    assistantInput instanceof HTMLInputElement
) {
    const setChatOpen = (isOpen) => {
        chatToggle.setAttribute('aria-expanded', String(isOpen));
        chatToggle.setAttribute('aria-label', isOpen ? 'Tutup asisten' : 'Buka asisten');
        assistantPanel.classList.toggle('hidden', !isOpen);
        if (isOpen) {
            assistantInput.focus();
            scrollToBottom();
        }
    };

    chatToggle.addEventListener('click', () => {
        setChatOpen(chatToggle.getAttribute('aria-expanded') !== 'true');
    });

    assistantClose?.addEventListener('click', () => setChatOpen(false));

    // Klik saran → isi input dan langsung kirim
    document.querySelectorAll('[data-chat-suggestion]').forEach((suggestion) => {
        suggestion.addEventListener('click', () => {
            if (suggestion instanceof HTMLButtonElement && assistantInput) {
                assistantInput.value = suggestion.textContent?.trim() ?? '';
                // Sembunyikan saran setelah dipilih
                if (assistantSuggestions) {
                    assistantSuggestions.classList.add('hidden');
                }
                chatForm?.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
            }
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            setChatOpen(false);
        }
    });

    // Handler form submit — kirim ke OpenAI via /api/chatbot
    if (chatForm instanceof HTMLFormElement) {
        chatForm.addEventListener('submit', async (event) => {
            event.preventDefault();

            const message = assistantInput.value.trim();
            if (!message) return;

            // Sembunyikan saran setelah pertanyaan pertama
            if (assistantSuggestions) {
                assistantSuggestions.classList.add('hidden');
            }

            // Tambahkan bubble user
            assistantBody?.appendChild(createBubble('user', message));
            scrollToBottom();

            // Simpan ke riwayat
            chatHistory.push({ role: 'user', content: message });

            // Reset input
            assistantInput.value = '';
            assistantInput.disabled = true;
            chatForm.querySelector('button[type="submit"]')?.setAttribute('disabled', 'true');

            // Tampilkan typing indicator
            if (assistantTyping) {
                assistantTyping.classList.remove('hidden');
                assistantTyping.setAttribute('aria-hidden', 'false');
            }
            scrollToBottom();

            try {
                // Ambil CSRF token dari meta atau form
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
                    ?? chatForm.querySelector('input[name="_token"]')?.value
                    ?? '';

                const res = await fetch('/api/chatbot', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        message,
                        history: chatHistory.slice(-10),
                    }),
                });

                // Sembunyikan typing
                if (assistantTyping) {
                    assistantTyping.classList.add('hidden');
                    assistantTyping.setAttribute('aria-hidden', 'true');
                }

                if (!res.ok) {
                    throw new Error(`HTTP ${res.status}`);
                }

                const data = await res.json();
                const reply = data.reply ?? 'Maaf, ada kendala. Silakan coba lagi atau mulai konsultasi langsung.';

                // Tambahkan bubble AI
                assistantBody?.appendChild(createBubble('ai', reply));

                // Simpan balasan AI ke riwayat
                chatHistory.push({ role: 'assistant', content: reply });

                // Batasi riwayat — maks 20 entri
                if (chatHistory.length > 20) {
                    chatHistory.splice(0, chatHistory.length - 20);
                }
            } catch {
                if (assistantTyping) {
                    assistantTyping.classList.add('hidden');
                    assistantTyping.setAttribute('aria-hidden', 'true');
                }
                assistantBody?.appendChild(createBubble('ai', 'Maaf, terjadi kendala koneksi. Silakan coba lagi atau mulai konsultasi langsung melalui halaman konsultasi.'));
            } finally {
                assistantInput.disabled = false;
                chatForm.querySelector('button[type="submit"]')?.removeAttribute('disabled');
                assistantInput.focus();
                scrollToBottom();
            }
        });
    }
}

const contentCreateDrawer = document.querySelector('[data-content-create-drawer]');
const contentCreateToggle = document.querySelector('[data-content-create-toggle]');
if (contentCreateDrawer instanceof HTMLElement && contentCreateToggle instanceof HTMLButtonElement) {
    const createForm = contentCreateDrawer.querySelector('[data-content-create-form]');
    const closeButtons = contentCreateDrawer.querySelectorAll('[data-content-create-close]');
    const tabLinks = document.querySelectorAll('[data-content-tab-link]');
    const CONTENT_DRAWER_EASING = EASE_SILK_CSS;
    const CONTENT_DRAWER_DURATION = MOTION_DURATIONS_MS.drawer;
    let drawerAnimation = null;
    let drawerIsOpen = contentCreateDrawer.dataset.initialOpen === 'true';

    const cancelDrawerAnimation = () => {
        if (drawerAnimation) {
            drawerAnimation.cancel();
            drawerAnimation = null;
        }
    };

    const resetCreateForm = () => {
        if (!(createForm instanceof HTMLFormElement)) {
            return;
        }
        createForm.reset();
        const fileInput = createForm.querySelector('[data-preview-image-input]');
        if (fileInput instanceof HTMLInputElement) {
            fileInput.value = '';
            fileInput.dispatchEvent(new Event('change', { bubbles: true }));
        }
        createForm.querySelectorAll('[data-preview-title], [data-preview-description], [data-preview-metadata], [data-preview-icon-input]').forEach((field) => {
            field.dispatchEvent(new Event('input', { bubbles: true }));
        });
    };

    const openCreateDrawer = () => {
        if (drawerIsOpen) {
            return;
        }
        drawerIsOpen = true;
        cancelDrawerAnimation();

        contentCreateDrawer.classList.remove('hidden');
        contentCreateDrawer.classList.add('is-open');
        contentCreateDrawer.removeAttribute('inert');
        contentCreateDrawer.setAttribute('aria-hidden', 'false');
        contentCreateToggle.setAttribute('aria-expanded', 'true');

        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (!prefersReducedMotion && typeof contentCreateDrawer.animate === 'function') {
            drawerAnimation = contentCreateDrawer.animate(
                [
                    { opacity: 0, transform: 'translateX(28px)' },
                    { opacity: 1, transform: 'translateX(0)' },
                ],
                {
                    duration: CONTENT_DRAWER_DURATION,
                    easing: CONTENT_DRAWER_EASING,
                    fill: 'both',
                },
            );
            drawerAnimation.onfinish = () => {
                drawerAnimation = null;
                contentCreateDrawer.style.opacity = '';
                contentCreateDrawer.style.transform = '';
            };
        }

        const firstInput = contentCreateDrawer.querySelector('[data-preview-title]');
        if (firstInput instanceof HTMLElement) {
            window.requestAnimationFrame(() => firstInput.focus({ preventScroll: true }));
        }
    };

    const closeCreateDrawer = ({ reset = false, immediate = false, returnFocus = false } = {}) => {
        if (!drawerIsOpen && !immediate) {
            return;
        }
        drawerIsOpen = false;
        cancelDrawerAnimation();

        contentCreateDrawer.setAttribute('aria-hidden', 'true');
        contentCreateDrawer.setAttribute('inert', '');
        contentCreateToggle.setAttribute('aria-expanded', 'false');

        const finalizeClose = () => {
            contentCreateDrawer.classList.add('hidden');
            contentCreateDrawer.classList.remove('is-open');
            contentCreateDrawer.style.opacity = '';
            contentCreateDrawer.style.transform = '';
            if (reset) {
                resetCreateForm();
            }
            if (returnFocus) {
                contentCreateToggle.focus({ preventScroll: true });
            }
        };

        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (immediate || prefersReducedMotion || typeof contentCreateDrawer.animate !== 'function') {
            finalizeClose();
            return;
        }

        drawerAnimation = contentCreateDrawer.animate(
            [
                { opacity: 1, transform: 'translateX(0)' },
                { opacity: 0, transform: 'translateX(24px)' },
            ],
            {
                duration: CONTENT_DRAWER_DURATION,
                easing: CONTENT_DRAWER_EASING,
                fill: 'both',
            },
        );
        drawerAnimation.onfinish = () => {
            drawerAnimation = null;
            finalizeClose();
        };
    };

    contentCreateToggle.addEventListener('click', () => {
        if (drawerIsOpen) {
            closeCreateDrawer({ returnFocus: true });
        } else {
            openCreateDrawer();
        }
    });

    closeButtons.forEach((button) => {
        button.addEventListener('click', () => {
            closeCreateDrawer({ reset: true, returnFocus: true });
        });
    });

    tabLinks.forEach((link) => {
        link.addEventListener('click', () => {
            closeCreateDrawer({ reset: true, immediate: true });
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || !drawerIsOpen) {
            return;
        }
        const openDialog = document.querySelector('dialog[open]');
        if (openDialog) {
            return;
        }
        event.preventDefault();
        closeCreateDrawer({ returnFocus: true });
    });

    window.addEventListener('pageshow', (event) => {
        if (event.persisted && contentCreateDrawer.dataset.initialOpen !== 'true') {
            closeCreateDrawer({ reset: true, immediate: true });
        }
    });
}

const splitDrawer = document.querySelector('[data-split-drawer]');
if (splitDrawer instanceof HTMLElement) {
    const splitForm = splitDrawer.querySelector('[data-split-form]');
    const drawerTitle = splitDrawer.querySelector('[data-split-drawer-title]');
    const methodInput = splitDrawer.querySelector('[data-split-method]');
    const editIdInput = splitDrawer.querySelector('[data-split-edit-id]');
    const slugInput = splitDrawer.querySelector('[data-split-slug]');
    const orderInput = splitDrawer.querySelector('[data-split-order]');
    const statusInput = splitDrawer.querySelector('[data-split-status]');
    const activeInput = splitDrawer.querySelector('[data-split-active]');
    const titleInput = splitDrawer.querySelector('[data-split-title-input]');
    const roleInput = splitDrawer.querySelector('[data-split-role-input]');
    const iconInput = splitDrawer.querySelector('[data-split-icon-input]');
    const segmentInput = splitDrawer.querySelector('[data-split-segment-input]');
    const yearInput = splitDrawer.querySelector('[data-split-year-input]');
    const locationInput = splitDrawer.querySelector('[data-split-location-input]');
    const testimonialInput = splitDrawer.querySelector('[data-split-testimonial-input]');
    const testimonialAuthorInput = splitDrawer.querySelector('[data-split-testimonial-author-input]');
    const regionInput = splitDrawer.querySelector('[data-split-region-input]');
    const categoryInput = splitDrawer.querySelector('[data-split-category-input]');
    const costInput = splitDrawer.querySelector('[data-split-cost-input]');
    const keywordsInput = splitDrawer.querySelector('[data-split-keywords-input]');
    const descInput = splitDrawer.querySelector('[data-split-desc-input]');
    const imageInput = splitDrawer.querySelector('[data-split-image-input]');
    const imagePreview = splitDrawer.querySelector('[data-split-image-preview]');
    const imagePlaceholder = splitDrawer.querySelector('[data-split-image-placeholder]');
    const imageReplace = splitDrawer.querySelector('[data-split-image-replace]');
    const dropzone = splitDrawer.querySelector('[data-split-dropzone]');
    const addTrigger = document.querySelector('[data-split-add-trigger]');
    const editTriggers = document.querySelectorAll('[data-split-edit-trigger]');
    const cancelBtn = splitDrawer.querySelector('[data-split-cancel]');
    const tabLinks = document.querySelectorAll('[data-content-tab-link]');
    const storeAction = splitDrawer.dataset.storeAction ?? '';
    const nextOrder = splitDrawer.dataset.nextOrder ?? '1';
    const createLabel = splitDrawer.dataset.createLabel ?? 'Tambah';
    const editLabel = splitDrawer.dataset.editLabel ?? 'Ubah';
    const defaultIcon = splitDrawer.dataset.defaultIcon ?? '';
    const defaultSegment = splitDrawer.dataset.defaultSegment ?? '';
    const defaultYear = splitDrawer.dataset.defaultYear ?? '';
    const defaultCost = splitDrawer.dataset.defaultCost ?? '0';
    const SPLIT_EASING = EASE_SILK_CSS;
    const SPLIT_DURATION = MOTION_DURATIONS_MS.drawer;
    let splitAnimation = null;
    let splitObjectUrl = '';
    let splitDrawerOpen = splitDrawer.dataset.initialOpen === 'true';
    let splitCurrentMode = splitDrawer.dataset.initialMode === 'edit' ? 'edit' : 'create';

    const cancelSplitAnim = () => {
        if (splitAnimation) {
            splitAnimation.cancel();
            splitAnimation = null;
        }
    };

    const revokeSplitObjectUrl = () => {
        if (splitObjectUrl) {
            URL.revokeObjectURL(splitObjectUrl);
            splitObjectUrl = '';
        }
    };

    const setSplitPreviewImage = (url) => {
        if (!(imagePreview instanceof HTMLImageElement) || !(imagePlaceholder instanceof HTMLElement)) {
            return;
        }
        const hasImage = typeof url === 'string' && url.trim() !== '';
        if (hasImage) {
            imagePreview.src = url;
            imagePreview.classList.remove('hidden');
            imagePlaceholder.classList.add('hidden');
            imageReplace?.classList.remove('hidden');
        } else {
            imagePreview.removeAttribute('src');
            imagePreview.classList.add('hidden');
            imagePlaceholder.classList.remove('hidden');
            imageReplace?.classList.add('hidden');
        }
    };

    const setActiveSplitRow = (activeId) => {
        document.querySelectorAll('[data-split-row]').forEach((row) => {
            const isMatch = activeId !== '' && row.getAttribute('data-split-row') === activeId;
            row.classList.toggle('is-active', isMatch);
        });
        editTriggers.forEach((btn) => {
            const isMatch = activeId !== '' && btn.getAttribute('data-id') === activeId;
            btn.classList.toggle('is-active', isMatch);
            btn.setAttribute('aria-pressed', String(isMatch));
        });
    };

    const slideInSplitDrawer = (isRefresh = false) => {
        cancelSplitAnim();
        splitDrawer.classList.remove('hidden');
        splitDrawer.classList.add('is-open');
        splitDrawer.removeAttribute('inert');
        splitDrawer.setAttribute('aria-hidden', 'false');
        splitDrawerOpen = true;

        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (!prefersReducedMotion && typeof splitDrawer.animate === 'function') {
            splitAnimation = splitDrawer.animate(
                [
                    { opacity: 0, transform: isRefresh ? 'translateX(16px)' : 'translateX(28px)' },
                    { opacity: 1, transform: 'translateX(0)' },
                ],
                {
                    duration: isRefresh ? 260 : SPLIT_DURATION,
                    easing: SPLIT_EASING,
                    fill: 'both',
                },
            );
            splitAnimation.onfinish = () => {
                splitAnimation = null;
                splitDrawer.style.opacity = '';
                splitDrawer.style.transform = '';
            };
        }
    };

    const closeSplitDrawer = ({ immediate = false } = {}) => {
        if (!splitDrawerOpen && !immediate) {
            return;
        }
        splitDrawerOpen = false;
        cancelSplitAnim();
        setActiveSplitRow('');
        splitDrawer.setAttribute('aria-hidden', 'true');
        splitDrawer.setAttribute('inert', '');
        if (addTrigger instanceof HTMLButtonElement) {
            addTrigger.setAttribute('aria-expanded', 'false');
        }

        const finalize = () => {
            splitDrawer.classList.add('hidden');
            splitDrawer.classList.remove('is-open');
            splitDrawer.style.opacity = '';
            splitDrawer.style.transform = '';
        };

        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (immediate || prefersReducedMotion || typeof splitDrawer.animate !== 'function') {
            finalize();
            return;
        }
        splitAnimation = splitDrawer.animate(
            [
                { opacity: 1, transform: 'translateX(0)' },
                { opacity: 0, transform: 'translateX(24px)' },
            ],
            {
                duration: SPLIT_DURATION,
                easing: SPLIT_EASING,
                fill: 'both',
            },
        );
        splitAnimation.onfinish = () => {
            splitAnimation = null;
            finalize();
        };
    };

    const syncPreviewInputs = () => {
        if (titleInput instanceof HTMLInputElement) {
            titleInput.dispatchEvent(new Event('input', { bubbles: true }));
        }
        if (iconInput instanceof HTMLInputElement) {
            iconInput.dispatchEvent(new Event('input', { bubbles: true }));
        }
        if (descInput instanceof HTMLTextAreaElement) {
            descInput.dispatchEvent(new Event('input', { bubbles: true }));
        }
    };

    const openSplitCreate = () => {
        if (splitDrawerOpen && splitCurrentMode === 'create') {
            closeSplitDrawer();
            return;
        }
        const wasOpen = splitDrawerOpen;
        splitCurrentMode = 'create';
        revokeSplitObjectUrl();
        if (addTrigger instanceof HTMLButtonElement) {
            addTrigger.setAttribute('aria-expanded', 'true');
        }
        if (splitForm instanceof HTMLFormElement) {
            splitForm.action = storeAction;
        }
        if (drawerTitle) {
            drawerTitle.textContent = createLabel;
        }
        splitDrawer.setAttribute('aria-label', createLabel);
        if (methodInput instanceof HTMLInputElement) {
            methodInput.value = 'PATCH';
            methodInput.disabled = true;
        }
        if (editIdInput instanceof HTMLInputElement) editIdInput.value = '';
        if (slugInput instanceof HTMLInputElement) slugInput.value = '';
        if (orderInput instanceof HTMLInputElement) orderInput.value = nextOrder;
        if (statusInput instanceof HTMLInputElement) statusInput.value = 'tampil';
        if (activeInput instanceof HTMLInputElement) activeInput.value = '1';
        if (titleInput instanceof HTMLInputElement) titleInput.value = '';
        if (roleInput instanceof HTMLInputElement) roleInput.value = '';
        if (iconInput instanceof HTMLInputElement) iconInput.value = defaultIcon;
        if (segmentInput instanceof HTMLSelectElement) {
            segmentInput.value = defaultSegment || (segmentInput.options[0]?.value ?? '');
            segmentInput.dispatchEvent(new Event('change', { bubbles: true }));
        }
        if (yearInput instanceof HTMLInputElement) yearInput.value = defaultYear;
        if (locationInput instanceof HTMLInputElement) locationInput.value = '';
        if (testimonialInput instanceof HTMLTextAreaElement) testimonialInput.value = '';
        if (testimonialAuthorInput instanceof HTMLInputElement) testimonialAuthorInput.value = '';
        if (regionInput instanceof HTMLInputElement) regionInput.value = '';
        if (categoryInput instanceof HTMLInputElement) categoryInput.value = '';
        if (costInput instanceof HTMLInputElement) costInput.value = defaultCost;
        if (keywordsInput instanceof HTMLInputElement) keywordsInput.value = '';
        if (descInput instanceof HTMLTextAreaElement) descInput.value = '';
        if (imageInput instanceof HTMLInputElement) imageInput.value = '';
        setSplitPreviewImage('');
        setActiveSplitRow('');
        syncPreviewInputs();
        slideInSplitDrawer(wasOpen);
        if (titleInput instanceof HTMLInputElement) {
            window.requestAnimationFrame(() => titleInput.focus({ preventScroll: true }));
        }
    };

    const openSplitEdit = (trigger) => {
        const wasOpen = splitDrawerOpen;
        splitCurrentMode = 'edit';
        const itemId = trigger.dataset.id ?? '';
        revokeSplitObjectUrl();
        if (addTrigger instanceof HTMLButtonElement) {
            addTrigger.setAttribute('aria-expanded', 'false');
        }
        if (splitForm instanceof HTMLFormElement && trigger.dataset.action) {
            splitForm.action = trigger.dataset.action;
        }
        if (drawerTitle) {
            drawerTitle.textContent = editLabel;
        }
        splitDrawer.setAttribute('aria-label', editLabel);
        if (methodInput instanceof HTMLInputElement) {
            methodInput.value = 'PATCH';
            methodInput.disabled = false;
        }
        if (editIdInput instanceof HTMLInputElement) editIdInput.value = itemId;
        if (slugInput instanceof HTMLInputElement) slugInput.value = trigger.dataset.slug ?? '';
        if (orderInput instanceof HTMLInputElement) orderInput.value = trigger.dataset.urutan ?? '0';
        if (statusInput instanceof HTMLInputElement) statusInput.value = trigger.dataset.status ?? 'tampil';
        if (activeInput instanceof HTMLInputElement) activeInput.value = trigger.dataset.aktif ?? '1';
        if (titleInput instanceof HTMLInputElement) titleInput.value = trigger.dataset.judul ?? '';
        if (roleInput instanceof HTMLInputElement) roleInput.value = trigger.dataset.peran ?? '';
        if (iconInput instanceof HTMLInputElement) iconInput.value = trigger.dataset.icon ?? '';
        if (segmentInput instanceof HTMLSelectElement) {
            const seg = trigger.dataset.segmen || defaultSegment || (segmentInput.options[0]?.value ?? '');
            segmentInput.value = seg;
            segmentInput.dispatchEvent(new Event('change', { bubbles: true }));
        }
        if (yearInput instanceof HTMLInputElement) yearInput.value = trigger.dataset.tahun ?? '';
        if (locationInput instanceof HTMLInputElement) locationInput.value = trigger.dataset.lokasi ?? '';
        if (testimonialInput instanceof HTMLTextAreaElement) testimonialInput.value = trigger.dataset.testimoni ?? '';
        if (testimonialAuthorInput instanceof HTMLInputElement) testimonialAuthorInput.value = trigger.dataset.pemberiTestimoni ?? '';
        if (regionInput instanceof HTMLInputElement) regionInput.value = trigger.dataset.wilayah ?? '';
        if (categoryInput instanceof HTMLInputElement) categoryInput.value = trigger.dataset.kategori ?? '';
        if (costInput instanceof HTMLInputElement) costInput.value = trigger.dataset.estimasiBiaya ?? defaultCost;
        if (keywordsInput instanceof HTMLInputElement) keywordsInput.value = trigger.dataset.kataKunci ?? '';
        if (descInput instanceof HTMLTextAreaElement) descInput.value = trigger.dataset.deskripsi ?? '';
        if (imageInput instanceof HTMLInputElement) imageInput.value = '';
        setSplitPreviewImage(trigger.dataset.image ?? '');
        setActiveSplitRow(itemId);
        syncPreviewInputs();
        slideInSplitDrawer(wasOpen);
    };

    if (addTrigger instanceof HTMLButtonElement) {
        addTrigger.addEventListener('click', openSplitCreate);
    }

    editTriggers.forEach((btn) => {
        if (btn instanceof HTMLButtonElement) {
            btn.addEventListener('click', () => openSplitEdit(btn));
        }
    });

    if (cancelBtn instanceof HTMLButtonElement) {
        cancelBtn.addEventListener('click', () => closeSplitDrawer());
    }

    tabLinks.forEach((link) => {
        link.addEventListener('click', () => closeSplitDrawer({ immediate: true }));
    });

    if (imageInput instanceof HTMLInputElement) {
        imageInput.addEventListener('change', () => {
            revokeSplitObjectUrl();
            const file = imageInput.files?.[0];
            if (file && file.type.startsWith('image/')) {
                splitObjectUrl = URL.createObjectURL(file);
                setSplitPreviewImage(splitObjectUrl);
            }
        });
    }

    if (dropzone instanceof HTMLElement && imageInput instanceof HTMLInputElement) {
        ['dragenter', 'dragover'].forEach((evt) => {
            dropzone.addEventListener(evt, (event) => {
                event.preventDefault();
                dropzone.classList.add('is-dragover');
            });
        });
        ['dragleave', 'drop'].forEach((evt) => {
            dropzone.addEventListener(evt, (event) => {
                event.preventDefault();
                dropzone.classList.remove('is-dragover');
            });
        });
        dropzone.addEventListener('drop', (event) => {
            const files = event.dataTransfer?.files;
            if (!files || files.length === 0) {
                return;
            }
            const file = files[0];
            if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
                if (typeof window.empiriseToast === 'function') {
                    window.empiriseToast({
                        type: 'error',
                        title: 'Format gambar tidak didukung',
                        message: 'Gunakan file JPG, PNG, atau WebP.',
                    });
                }
                return;
            }
            const transfer = new DataTransfer();
            transfer.items.add(file);
            imageInput.files = transfer.files;
            imageInput.dispatchEvent(new Event('change', { bubbles: true }));
        });
    }

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || !splitDrawerOpen) {
            return;
        }
        if (document.querySelector('dialog[open]')) {
            return;
        }
        event.preventDefault();
        closeSplitDrawer();
    });
}

const ACCORDION_DURATION = MOTION_DURATIONS_MS.accordion;
const ACCORDION_EASING = EASE_SILK_CSS;

const enhanceSmoothAccordion = (details) => {
    if (!(details instanceof HTMLDetailsElement) || details.dataset.smoothAccordionBound === '1') {
        return;
    }

    const summary = details.querySelector(':scope > summary');
    if (!(summary instanceof HTMLElement)) {
        return;
    }

    let panel = details.querySelector(':scope > [data-accordion-panel]');
    if (!(panel instanceof HTMLElement)) {
        const siblings = Array.from(details.childNodes).filter((node) => node !== summary);
        const hasVisibleContent = siblings.some(
            (node) => node.nodeType === Node.ELEMENT_NODE || (node.nodeType === Node.TEXT_NODE && node.textContent.trim() !== ''),
        );
        if (!hasVisibleContent) {
            return;
        }

        panel = document.createElement('div');
        panel.className = 'smooth-accordion-panel';
        panel.dataset.accordionPanel = '';

        const inner = document.createElement('div');
        inner.className = 'smooth-accordion-inner';
        siblings.forEach((node) => inner.appendChild(node));
        panel.appendChild(inner);
        details.appendChild(panel);
    }

    details.dataset.smoothAccordionBound = '1';

    let currentAnim = null;
    let isClosing = false;
    let isExpanding = false;

    const resetStyles = () => {
        currentAnim = null;
        isClosing = false;
        isExpanding = false;
        details.classList.remove('is-closing');
        panel.style.height = '';
        panel.style.opacity = '';
        panel.style.overflow = '';
    };

    const expandAccordion = () => {
        if (currentAnim) {
            currentAnim.cancel();
        }
        isClosing = false;
        isExpanding = true;
        details.classList.remove('is-closing');

        const startHeight = details.open ? panel.getBoundingClientRect().height : 0;
        const startOpacity = details.open
            ? Number.parseFloat(window.getComputedStyle(panel).opacity || '1')
            : 0;

        details.open = true;
        panel.style.overflow = 'hidden';
        panel.style.height = 'auto';
        const targetHeight = panel.scrollHeight;

        const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (prefersReduced || typeof panel.animate !== 'function') {
            resetStyles();
            return;
        }

        panel.style.height = `${startHeight}px`;
        currentAnim = panel.animate(
            [
                { height: `${startHeight}px`, opacity: startOpacity },
                { height: `${targetHeight}px`, opacity: 1 },
            ],
            {
                duration: ACCORDION_DURATION,
                easing: ACCORDION_EASING,
                fill: 'forwards',
            },
        );

        currentAnim.onfinish = () => {
            currentAnim?.cancel();
            resetStyles();
        };
    };

    const collapseAccordion = () => {
        if (currentAnim) {
            currentAnim.cancel();
        }
        isExpanding = false;
        isClosing = true;
        details.classList.add('is-closing');

        const startHeight = panel.getBoundingClientRect().height;
        const startOpacity = Number.parseFloat(window.getComputedStyle(panel).opacity || '1');

        const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (prefersReduced || typeof panel.animate !== 'function') {
            details.open = false;
            resetStyles();
            return;
        }

        panel.style.overflow = 'hidden';
        currentAnim = panel.animate(
            [
                { height: `${startHeight}px`, opacity: startOpacity },
                { height: '0px', opacity: 0 },
            ],
            {
                duration: ACCORDION_DURATION,
                easing: ACCORDION_EASING,
                fill: 'forwards',
            },
        );

        currentAnim.onfinish = () => {
            currentAnim?.cancel();
            details.open = false;
            resetStyles();
        };
    };

    summary.addEventListener('click', (event) => {
        // Allow interactive controls/links nested inside a summary to work natively if clicked directly.
        if (event.target instanceof Element && event.target.closest('a, button, input, select')) {
            return;
        }
        event.preventDefault();
        if (isClosing || !details.open) {
            expandAccordion();
        } else if (isExpanding || details.open) {
            collapseAccordion();
        }
    });
};

document.querySelectorAll('details:not(.content-preview-stage details):not([data-no-smooth-accordion])').forEach(enhanceSmoothAccordion);

document.querySelectorAll('[data-content-edit-toggle]').forEach((toggle) => {
    if (!(toggle instanceof HTMLButtonElement)) {
        return;
    }

    let panelAnim = null;

    toggle.addEventListener('click', () => {
        const panel = toggle.closest('article')?.querySelector('[data-content-edit-panel]');

        if (!(panel instanceof HTMLElement)) {
            return;
        }

        const isOpening = panel.classList.contains('hidden') || panel.dataset.animState === 'closing';
        toggle.setAttribute('aria-expanded', String(isOpening));

        const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (prefersReduced || typeof panel.animate !== 'function') {
            panel.classList.toggle('hidden', !isOpening);
            if (isOpening) {
                panel.querySelector('[data-preview-title]')?.focus();
            }
            return;
        }

        if (panelAnim) {
            panelAnim.cancel();
            panelAnim = null;
        }

        if (isOpening) {
            panel.dataset.animState = 'opening';
            const startHeight = panel.classList.contains('hidden') ? 0 : panel.getBoundingClientRect().height;
            panel.classList.remove('hidden');
            panel.style.overflow = 'hidden';
            panel.style.height = 'auto';
            const targetHeight = panel.scrollHeight;
            panel.style.height = `${startHeight}px`;

            panelAnim = panel.animate(
                [
                    { height: `${startHeight}px`, opacity: startHeight > 0 ? 1 : 0 },
                    { height: `${targetHeight}px`, opacity: 1 },
                ],
                { duration: ACCORDION_DURATION, easing: ACCORDION_EASING, fill: 'forwards' },
            );
            panelAnim.onfinish = () => {
                panelAnim?.cancel();
                panelAnim = null;
                delete panel.dataset.animState;
                panel.style.height = '';
                panel.style.overflow = '';
            };
            panel.querySelector('[data-preview-title]')?.focus({ preventScroll: true });
        } else {
            panel.dataset.animState = 'closing';
            const startHeight = panel.getBoundingClientRect().height;
            panel.style.overflow = 'hidden';
            panelAnim = panel.animate(
                [
                    { height: `${startHeight}px`, opacity: 1 },
                    { height: '0px', opacity: 0 },
                ],
                { duration: ACCORDION_DURATION, easing: ACCORDION_EASING, fill: 'forwards' },
            );
            panelAnim.onfinish = () => {
                panelAnim?.cancel();
                panelAnim = null;
                delete panel.dataset.animState;
                panel.classList.add('hidden');
                panel.style.height = '';
                panel.style.overflow = '';
            };
        }
    });
});

document.querySelectorAll('[data-content-preview-form]').forEach((form) => {
    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    const dialog = form.querySelector('[data-content-preview-dialog]');
    const stage = dialog?.querySelector('[data-content-preview-stage]');
    const titleInput = form.querySelector('[data-preview-title]');
    const descriptionInput = form.querySelector('[data-preview-description]');
    const metadataInput = form.querySelector('[data-preview-metadata]');
    const imageInput = form.querySelector('[data-preview-image-input]');
    const iconInput = form.querySelector('[data-preview-icon-input]');
    const openButton = form.querySelector('[data-content-preview-open]');

    if (
        !(dialog instanceof HTMLDialogElement) ||
        !(stage instanceof HTMLElement) ||
        !(openButton instanceof HTMLButtonElement)
    ) {
        return;
    }

    let selectedImageSource = '';
    let selectedImageObjectUrl = '';
    const publicImage = stage.querySelector('[data-preview-public-image]');
    const imagePrefix = stage.dataset.imagePrefix ?? '/';
    const contentType = stage.dataset.contentType ?? '';

    const readMetadata = () => {
        if (!(metadataInput instanceof HTMLTextAreaElement) || metadataInput.value.trim() === '') {
            return {};
        }

        try {
            const metadata = JSON.parse(metadataInput.value);

            return metadata !== null && typeof metadata === 'object' && !Array.isArray(metadata)
                ? metadata
                : {};
        } catch {
            return {};
        }
    };

    const metadataValue = (metadata, keys, fallback = '') => {
        for (const key of keys) {
            const value = metadata[key];

            if (typeof value === 'string' || typeof value === 'number') {
                return String(value);
            }
        }

        return fallback;
    };

    const resolveImageSource = (image) => {
        if (image === '' || /^(https?:|blob:|data:|\/)/i.test(image)) {
            return image;
        }

        return `${imagePrefix}${image.replace(/^\/+/, '')}`;
    };

    const serviceIconPaths = {
        map: 'M3 6l6-3 6 3 6-3v15l-6 3-6-3-6 3V6ZM9 3v15M15 6v15',
        calendar: 'M7 2v3M17 2v3M3.5 9h17M5 4h14a2 2 0 0 1 2 2v13a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Z',
        gamepad:
            'M7 16H5.5A3.5 3.5 0 0 1 2 12.5v-1A3.5 3.5 0 0 1 5.5 8h13A3.5 3.5 0 0 1 22 11.5v1a3.5 3.5 0 0 1-3.5 3.5H17l-2 3h-6l-2-3ZM7 11v4M5 13h4M16.5 12h.01M18.5 14h.01',
        bus: 'M5 16V6a3 3 0 0 1 3-3h8a3 3 0 0 1 3 3v10M3 16h18M5 16v3M19 16v3M7 19h10M7 7h10v5H7z',
        users: 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75',
    };

    const setPublicText = (selector, value, fallback) => {
        stage.querySelectorAll(selector).forEach((element) => {
            if (element instanceof HTMLElement) {
                element.textContent = value || fallback;
            }
        });
    };

    const setPublicVisibility = (element, isVisible) => {
        if (!(element instanceof HTMLElement)) {
            return;
        }

        element.hidden = !isVisible;
        element.classList.toggle('hidden', !isVisible);
    };

    const updatePublicImage = (metadata) => {
        if (!(publicImage instanceof HTMLImageElement)) {
            return;
        }

        const metadataImage = metadataValue(metadata, ['image', 'gambar']);
        const fallbackImage = contentType === 'destinasi' ? `${imagePrefix}images/figma/solo.png` : '';
        const imageSource = selectedImageSource || metadataImage || fallbackImage;
        const resolvedImageSource = resolveImageSource(imageSource);

        if (contentType === 'portofolio') {
            const art = stage.querySelector('[data-preview-public-art]');
            const imageArt = stage.querySelector('[data-preview-public-image-art]');
            const plainMeta = stage.querySelector('[data-preview-public-plain-meta]');
            const imageMeta = stage.querySelector('[data-preview-public-image-meta]');
            const portfolioCard = stage.querySelector('[data-preview-public-portfolio]');
            const category = metadataValue(metadata, ['category', 'kategori'], 'Kategori');
            const year = metadataValue(metadata, ['year', 'tahun'], 'Tahun');
            const location = metadataValue(metadata, ['location', 'lokasi'], 'Lokasi');
            const hasImage = resolvedImageSource !== '';

            setPublicVisibility(art, !hasImage);
            setPublicVisibility(imageArt, hasImage);
            setPublicVisibility(plainMeta, !hasImage);
            setPublicVisibility(imageMeta, hasImage);

            if (portfolioCard instanceof HTMLElement) {
                portfolioCard.classList.toggle('portfolio-card-cover', hasImage);
            }

            setPublicText('[data-preview-public-category]', category, 'Kategori');
            setPublicText('[data-preview-public-image-category]', `${category} / ${year}`, 'Kategori');
            setPublicText('[data-preview-public-location]', location, 'Lokasi');
            setPublicText('[data-preview-public-image-location]', location, 'Lokasi');
            setPublicText('[data-preview-public-year]', year, 'Tahun');
            setPublicVisibility(publicImage, hasImage);

            if (!hasImage) {
                publicImage.removeAttribute('src');
                return;
            }
        }

        if (resolvedImageSource !== '') {
            publicImage.src = resolvedImageSource;
            setPublicVisibility(publicImage, true);
        } else {
            publicImage.removeAttribute('src');
            setPublicVisibility(publicImage, false);
        }
    };

    const updateServiceIcon = (iconName) => {
        const iconContainer = stage.querySelector('[data-preview-public-icon]');
        const pathData = serviceIconPaths[iconName] ?? serviceIconPaths.map;

        if (!(iconContainer instanceof HTMLElement)) {
            return;
        }

        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');

        svg.setAttribute('viewBox', '0 0 24 24');
        path.setAttribute('d', pathData);
        svg.append(path);
        iconContainer.replaceChildren(svg);
    };

    const updatePreview = (syncIconFromMetadata = false) => {
        const metadata = readMetadata();
        const title = titleInput instanceof HTMLInputElement ? titleInput.value.trim() : '';
        const description =
            descriptionInput instanceof HTMLTextAreaElement ? descriptionInput.value.trim() : '';
        const iconFromMetadata = metadataValue(metadata, ['icon'], 'map');

        setPublicText('[data-preview-public-title]', title, 'Judul konten');
        setPublicText('[data-preview-public-description]', description, 'Deskripsi konten akan tampil di sini.');
        setPublicText(
            '[data-preview-public-region]',
            metadataValue(metadata, ['region', 'wilayah']),
            'Indonesia',
        );
        setPublicText(
            '[data-preview-public-category]',
            metadataValue(metadata, ['category', 'kategori']),
            'Wisata',
        );
        setPublicText(
            '[data-preview-public-location]',
            metadataValue(metadata, ['location', 'lokasi']),
            'Lokasi',
        );
        setPublicText(
            '[data-preview-public-year]',
            metadataValue(metadata, ['year', 'tahun']),
            'Tahun',
        );
        setPublicText(
            '[data-preview-public-author]',
            metadataValue(metadata, ['author', 'penulis'], title),
            'Nama pemberi testimoni',
        );
        setPublicText(
            '[data-preview-public-role]',
            metadataValue(metadata, ['jabatan']),
            '',
        );
        if (contentType === 'testimoni') {
            const homeQuote = stage.querySelector('.testimonial-card blockquote');

            if (homeQuote instanceof HTMLElement) {
                homeQuote.textContent = `“${description || 'Kutipan testimoni akan tampil di sini.'}”`;
            }
        }

        updatePublicImage(metadata);

        if (contentType === 'layanan') {
            const icon =
                iconInput instanceof HTMLSelectElement ? iconInput.value : iconFromMetadata;
            updateServiceIcon(icon);
        }

        if (contentType === 'klien' || contentType === 'testimoni') {
            const part = metadataValue(metadata, ['bagian'], 'beranda');

            stage.querySelectorAll('[data-preview-variant]').forEach((variant) => {
                if (!(variant instanceof HTMLElement)) {
                    return;
                }

                const isVisible = variant.dataset.previewVariant === part;
                variant.hidden = !isVisible;
                variant.classList.toggle('hidden', !isVisible);
                variant.setAttribute('aria-hidden', String(!isVisible));
            });

            if (contentType === 'klien') {
                const clientLogo = stage.querySelector('.client-logo');

                if (clientLogo instanceof HTMLElement) {
                    clientLogo.setAttribute('aria-label', title || 'Nama klien');
                }
            }
        }

        if (
            syncIconFromMetadata &&
            iconInput instanceof HTMLSelectElement &&
            Array.from(iconInput.options).some((option) => option.value === iconFromMetadata)
        ) {
            iconInput.value = iconFromMetadata;
            updateServiceIcon(iconFromMetadata);
        }
    };

    openButton.addEventListener('click', () => {
        if (!dialog.open) {
            dialog.showModal();
        }
    });

    dialog.querySelector('[data-content-preview-close]')?.addEventListener('click', () => {
        dialog.close();
    });

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            dialog.close();
        }
    });

    titleInput?.addEventListener('input', updatePreview);
    descriptionInput?.addEventListener('input', updatePreview);
    metadataInput?.addEventListener('input', () => updatePreview(true));
    iconInput?.addEventListener('change', updatePreview);

    imageInput?.addEventListener('change', () => {
        if (!(imageInput instanceof HTMLInputElement)) {
            return;
        }

        if (selectedImageObjectUrl !== '') {
            URL.revokeObjectURL(selectedImageObjectUrl);
            selectedImageObjectUrl = '';
        }

        const [file] = imageInput.files ?? [];

        if (file) {
            selectedImageObjectUrl = URL.createObjectURL(file);
            selectedImageSource = selectedImageObjectUrl;
        } else {
            selectedImageSource = '';
        }

        updatePreview(true);
    });

    updatePreview();
});

document.addEventListener('input', (event) => {
    const target = event.target;

    if (!(target instanceof HTMLInputElement) || !target.hasAttribute('data-otp-input')) {
        return;
    }

    const sanitized = target.value.replace(/\D+/g, '').slice(0, 6);

    if (target.value !== sanitized) {
        target.value = sanitized;
    }
});

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (!(form instanceof HTMLFormElement) || event.defaultPrevented) {
        return;
    }

    const submitButton = form.querySelector('[data-submit-loading]');

    if (!(submitButton instanceof HTMLButtonElement)) {
        return;
    }

    if (submitButton.disabled) {
        event.preventDefault();

        return;
    }

    const loadingText = submitButton.dataset.submitLoading;

    if (loadingText) {
        submitButton.textContent = loadingText;
    }

    submitButton.disabled = true;
});

const otpResendButton = document.querySelector('[data-otp-resend-button]');

if (otpResendButton instanceof HTMLButtonElement) {
    const baseLabel = otpResendButton.textContent?.trim() || 'Kirim ulang kode OTP';
    let remaining = Math.max(0, Number.parseInt(otpResendButton.dataset.cooldown ?? '0', 10) || 0);

    const renderResendState = () => {
        if (remaining > 0) {
            otpResendButton.disabled = true;
            otpResendButton.textContent = `${baseLabel} (${remaining}d)`;
        } else {
            otpResendButton.disabled = false;
            otpResendButton.textContent = baseLabel;
        }
    };

    renderResendState();

    if (remaining > 0) {
        const countdownTimer = window.setInterval(() => {
            remaining -= 1;
            renderResendState();

            if (remaining <= 0) {
                window.clearInterval(countdownTimer);
            }
        }, 1000);
    }
}

(() => {
    const MAX_VISIBLE_TOASTS = 3;
    const DEFAULT_TOAST_DURATION = 4000;
    const SEEN_TOAST_STORAGE_KEY = 'empirise-seen-toasts';
    const TOAST_TWEEN_EASING = EASE_SILK_CSS;

    const VARIANT_CONFIG = {
        success: {
            defaultTitle: 'Berhasil',
            iconPath: '<circle cx="12" cy="12" r="9"/><path d="m8.5 12.2 2.4 2.4 4.6-4.8"/>',
        },
        message: {
            defaultTitle: 'Pesan masuk',
            iconPath: '<path d="M21 15a4 4 0 0 1-4 4H8l-5 3V7a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4Z"/><path d="M8 10h8M8 14h5"/>',
        },
        info: {
            defaultTitle: 'Informasi',
            iconPath: '<circle cx="12" cy="12" r="9"/><path d="M12 10v6M12 7h.01"/>',
        },
        error: {
            defaultTitle: 'Periksa kembali',
            iconPath: '<circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/>',
        },
    };

    const getSeenToastIds = () => {
        try {
            const raw = window.sessionStorage.getItem(SEEN_TOAST_STORAGE_KEY);
            const parsed = raw ? JSON.parse(raw) : [];
            return new Set(Array.isArray(parsed) ? parsed : []);
        } catch {
            return new Set();
        }
    };

    const markToastIdSeen = (id) => {
        if (!id) {
            return;
        }
        try {
            const seen = getSeenToastIds();
            seen.add(id);
            const recent = Array.from(seen).slice(-30);
            window.sessionStorage.setItem(SEEN_TOAST_STORAGE_KEY, JSON.stringify(recent));
        } catch {
            // Ignore storage restrictions.
        }
    };

    const ensureToastStack = () => {
        let stack = document.querySelector('[data-toast-stack]');
        if (!(stack instanceof HTMLElement)) {
            stack = document.createElement('div');
            stack.className = 'empirise-toast-stack';
            stack.setAttribute('data-toast-stack', '');
            stack.setAttribute('aria-live', 'polite');
            stack.setAttribute('aria-atomic', 'false');
            document.body.appendChild(stack);
        }
        return stack;
    };

    const dismissToast = (toastEl) => {
        if (!(toastEl instanceof HTMLElement) || toastEl.dataset.dismissing === 'true') {
            return;
        }

        toastEl.dataset.dismissing = 'true';
        const timerId = Number(toastEl.dataset.timerId || '0');
        if (timerId) {
            window.clearTimeout(timerId);
        }

        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (prefersReducedMotion || typeof toastEl.animate !== 'function') {
            toastEl.remove();
            return;
        }

        const animation = toastEl.animate(
            [
                { opacity: 1, transform: 'translateY(0)' },
                { opacity: 0, transform: 'translateY(-8px)' },
            ],
            {
                duration: 220,
                easing: TOAST_TWEEN_EASING,
                fill: 'forwards',
            },
        );
        animation.addEventListener('finish', () => toastEl.remove(), { once: true });
    };

    const showEmpiriseToast = ({
        id = null,
        type = 'info',
        title = '',
        message = '',
        href = null,
        duration = DEFAULT_TOAST_DURATION,
    } = {}) => {
        if (!message) {
            return null;
        }

        const stack = ensureToastStack();
        const variant = Object.hasOwn(VARIANT_CONFIG, type) ? type : 'info';
        const config = VARIANT_CONFIG[variant];

        const activeToasts = Array.from(stack.querySelectorAll('.empirise-toast')).filter(
            (node) => node instanceof HTMLElement && node.dataset.dismissing !== 'true',
        );
        while (activeToasts.length >= MAX_VISIBLE_TOASTS) {
            const oldest = activeToasts.shift();
            if (oldest) {
                dismissToast(oldest);
            }
        }

        const toast = document.createElement('div');
        toast.className = `empirise-toast is-${variant}`;
        if (href) {
            toast.classList.add('is-clickable');
        }
        toast.setAttribute('role', variant === 'error' ? 'alert' : 'status');

        const iconWrap = document.createElement('span');
        iconWrap.className = 'empirise-toast-icon';
        iconWrap.setAttribute('aria-hidden', 'true');
        iconWrap.innerHTML = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">${config.iconPath}</svg>`;

        const bodyTag = href ? 'a' : 'div';
        const body = document.createElement(bodyTag);
        body.className = 'empirise-toast-body';
        if (href && body instanceof HTMLAnchorElement) {
            body.href = href;
        }

        const heading = document.createElement('strong');
        heading.className = 'empirise-toast-title';
        heading.textContent = title || config.defaultTitle;

        const copy = document.createElement('p');
        copy.className = 'empirise-toast-message';
        copy.textContent = message;

        body.append(heading, copy);

        if (href && variant === 'message') {
            const linkCue = document.createElement('span');
            linkCue.className = 'empirise-toast-cue';
            linkCue.textContent = 'Buka percakapan →';
            body.append(linkCue);
        }

        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.className = 'empirise-toast-close';
        closeBtn.setAttribute('aria-label', 'Tutup notifikasi');
        closeBtn.innerHTML =
            '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>';

        const progress = document.createElement('span');
        progress.className = 'empirise-toast-progress';
        progress.style.animationDuration = `${duration}ms`;

        toast.append(iconWrap, body, closeBtn, progress);
        stack.appendChild(toast);

        const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (!prefersReducedMotion && typeof toast.animate === 'function') {
            toast.animate(
                [
                    { opacity: 0, transform: 'translateY(-10px)' },
                    { opacity: 1, transform: 'translateY(0)' },
                ],
                {
                    duration: 260,
                    easing: TOAST_TWEEN_EASING,
                },
            );
        }

        let remainingMs = duration;
        let startedAt = Date.now();

        const startTimer = () => {
            startedAt = Date.now();
            const timerId = window.setTimeout(() => dismissToast(toast), remainingMs);
            toast.dataset.timerId = String(timerId);
        };

        const pauseTimer = () => {
            const timerId = Number(toast.dataset.timerId || '0');
            if (timerId) {
                window.clearTimeout(timerId);
                delete toast.dataset.timerId;
            }
            const elapsed = Date.now() - startedAt;
            remainingMs = Math.max(400, remainingMs - elapsed);
        };

        toast.addEventListener('mouseenter', pauseTimer);
        toast.addEventListener('mouseleave', startTimer);
        toast.addEventListener('focusin', pauseTimer);
        toast.addEventListener('focusout', startTimer);

        closeBtn.addEventListener('click', (event) => {
            event.preventDefault();
            event.stopPropagation();
            if (id) {
                markToastIdSeen(id);
            }
            dismissToast(toast);
        });

        if (href && id) {
            body.addEventListener('click', () => markToastIdSeen(id));
        }

        if (id && id.startsWith('reply-')) {
            markToastIdSeen(id);
        }

        startTimer();
        return toast;
    };

    window.empiriseToast = showEmpiriseToast;

    const bootInitialToasts = () => {
        const stack = document.querySelector('[data-toast-stack]');
        if (!(stack instanceof HTMLElement)) {
            return;
        }

        const raw = stack.getAttribute('data-initial-toasts');
        if (!raw) {
            return;
        }

        try {
            const items = JSON.parse(raw);
            if (!Array.isArray(items)) {
                return;
            }

            const seen = getSeenToastIds();
            items.slice(0, MAX_VISIBLE_TOASTS).forEach((item) => {
                if (!item || typeof item !== 'object' || !item.message) {
                    return;
                }
                if (item.id && seen.has(item.id)) {
                    return;
                }
                showEmpiriseToast(item);
            });
        } catch {
            // Ignore invalid JSON payloads.
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootInitialToasts, { once: true });
    } else {
        bootInitialToasts();
    }
})();

(() => {
    const BUS_ACCORDION_DURATION = 320;
    const BUS_ACCORDION_EASING = EASE_SILK_CSS;
    const busPanelAnims = new WeakMap();

    const setBusPanelOpen = (panel, toggle, shouldOpen) => {
        if (!(panel instanceof HTMLElement) || !(toggle instanceof HTMLButtonElement)) {
            return;
        }

        const prevAnim = busPanelAnims.get(panel);
        if (prevAnim) {
            prevAnim.cancel();
            busPanelAnims.delete(panel);
        }

        toggle.setAttribute('aria-expanded', String(shouldOpen));
        if (toggle.hasAttribute('data-bus-info-toggle')) {
            toggle.classList.toggle('is-active', shouldOpen);
        }

        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (reduced || typeof panel.animate !== 'function') {
            panel.hidden = !shouldOpen;
            panel.style.height = '';
            panel.style.opacity = '';
            return;
        }

        if (shouldOpen) {
            const startHeight = panel.hidden ? 0 : panel.getBoundingClientRect().height;
            const startOpacity = panel.hidden ? 0 : Number.parseFloat(window.getComputedStyle(panel).opacity || '1');
            panel.hidden = false;
            panel.style.height = 'auto';
            const targetHeight = panel.scrollHeight;
            panel.style.height = `${startHeight}px`;

            const anim = panel.animate(
                [
                    { height: `${startHeight}px`, opacity: startOpacity },
                    { height: `${targetHeight}px`, opacity: 1 },
                ],
                { duration: BUS_ACCORDION_DURATION, easing: BUS_ACCORDION_EASING, fill: 'forwards' },
            );
            busPanelAnims.set(panel, anim);
            anim.onfinish = () => {
                anim.cancel();
                busPanelAnims.delete(panel);
                panel.style.height = '';
                panel.style.opacity = '';
            };
        } else {
            if (panel.hidden) {
                return;
            }
            const startHeight = panel.getBoundingClientRect().height;
            const startOpacity = Number.parseFloat(window.getComputedStyle(panel).opacity || '1');

            const anim = panel.animate(
                [
                    { height: `${startHeight}px`, opacity: startOpacity },
                    { height: '0px', opacity: 0 },
                ],
                { duration: BUS_ACCORDION_DURATION, easing: BUS_ACCORDION_EASING, fill: 'forwards' },
            );
            busPanelAnims.set(panel, anim);
            anim.onfinish = () => {
                anim.cancel();
                busPanelAnims.delete(panel);
                panel.hidden = true;
                panel.style.height = '';
                panel.style.opacity = '';
            };
        }
    };

    document.querySelectorAll('[data-bus-card]').forEach((card) => {
        const img = card.querySelector('[data-bus-image]');
        const fallback = card.querySelector('[data-bus-fallback]');

        if (img instanceof HTMLImageElement && fallback instanceof HTMLElement) {
            const showFallback = () => {
                img.classList.add('hidden');
                fallback.classList.remove('hidden');
                fallback.classList.add('flex');
            };

            img.addEventListener('error', showFallback, { once: true });
            if (img.complete && img.naturalWidth === 0) {
                showFallback();
            }
        }

        const priceToggle = card.querySelector('[data-bus-accordion-toggle]');
        const pricePanel = card.querySelector('[data-bus-accordion-panel]');
        if (priceToggle instanceof HTMLButtonElement && pricePanel instanceof HTMLElement) {
            priceToggle.addEventListener('click', () => {
                const shouldOpen = priceToggle.getAttribute('aria-expanded') !== 'true';
                setBusPanelOpen(pricePanel, priceToggle, shouldOpen);
            });
        }

        const infoToggles = Array.from(card.querySelectorAll('[data-bus-info-toggle]'));
        infoToggles.forEach((btn) => {
            if (!(btn instanceof HTMLButtonElement)) {
                return;
            }
            const key = btn.dataset.busInfoToggle;
            const panel = card.querySelector(`[data-bus-info-panel="${key}"]`);
            if (!(panel instanceof HTMLElement)) {
                return;
            }

            btn.addEventListener('click', () => {
                const shouldOpen = btn.getAttribute('aria-expanded') !== 'true';
                infoToggles.forEach((otherBtn) => {
                    if (otherBtn === btn || !(otherBtn instanceof HTMLButtonElement)) {
                        return;
                    }
                    const otherPanel = card.querySelector(`[data-bus-info-panel="${otherBtn.dataset.busInfoToggle}"]`);
                    if (otherPanel instanceof HTMLElement && !otherPanel.hidden) {
                        setBusPanelOpen(otherPanel, otherBtn, false);
                    }
                });
                setBusPanelOpen(panel, btn, shouldOpen);
            });
        });
    });
})();

(() => {
    const modal = document.querySelector('[data-logout-confirm-modal]');
    if (!(modal instanceof HTMLElement)) {
        return;
    }

    const cancelBtn = modal.querySelector('[data-logout-cancel-btn]');
    const confirmBtn = modal.querySelector('[data-logout-confirm-btn]');
    const confirmLabel = modal.querySelector('[data-logout-confirm-label]');
    const spinner = modal.querySelector('[data-logout-spinner]');
    const redirectUrl = modal.dataset.redirectUrl || '/masuk';
    const defaultLabel =
        confirmBtn instanceof HTMLButtonElement
            ? confirmBtn.dataset.defaultLabel || 'Keluar'
            : 'Keluar';
    const processingLabel =
        confirmBtn instanceof HTMLButtonElement
            ? confirmBtn.dataset.processingLabel || 'Memproses...'
            : 'Memproses...';

    let activeForm = null;
    let lastTrigger = null;
    let isSubmitting = false;

    const setLoading = (loading) => {
        isSubmitting = loading;
        if (cancelBtn instanceof HTMLButtonElement) {
            cancelBtn.disabled = loading;
        }
        if (confirmBtn instanceof HTMLButtonElement) {
            confirmBtn.disabled = loading;
            confirmBtn.setAttribute('aria-busy', String(loading));
        }
        if (spinner instanceof SVGElement || spinner instanceof HTMLElement) {
            spinner.classList.toggle('hidden', !loading);
        }
        if (confirmLabel instanceof HTMLElement) {
            confirmLabel.textContent = loading ? processingLabel : defaultLabel;
        }
    };

    const openModal = (form, trigger) => {
        activeForm = form;
        lastTrigger = trigger instanceof HTMLElement ? trigger : null;
        setLoading(false);
        modal.hidden = false;
        modal.setAttribute('aria-hidden', 'false');
        window.requestAnimationFrame(() => {
            modal.classList.add('is-open');
            if (cancelBtn instanceof HTMLButtonElement) {
                cancelBtn.focus();
            }
        });
    };

    const closeModal = () => {
        if (isSubmitting || modal.hidden) {
            return;
        }
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        window.setTimeout(() => {
            if (!modal.classList.contains('is-open')) {
                modal.hidden = true;
            }
        }, 200);
        if (lastTrigger instanceof HTMLElement) {
            lastTrigger.focus();
        }
        activeForm = null;
    };

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.matches('form[data-logout-confirm-form]')) {
            return;
        }
        event.preventDefault();
        openModal(form, event.submitter || document.activeElement);
    });

    modal.addEventListener('click', (event) => {
        const closeTrigger =
            event.target instanceof Element
                ? event.target.closest('[data-close-logout-modal]')
                : null;
        if (closeTrigger) {
            closeModal();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !modal.hidden) {
            event.preventDefault();
            closeModal();
        }
    });

    if (confirmBtn instanceof HTMLButtonElement) {
        confirmBtn.addEventListener('click', async () => {
            if (!(activeForm instanceof HTMLFormElement) || isSubmitting) {
                return;
            }

            setLoading(true);

            try {
                window.sessionStorage.removeItem('empirise-dashboard-page-transition');
                window.sessionStorage.removeItem('sidebarPrevY');
                window.sessionStorage.removeItem('empirise-dashboard-intro-played');
            } catch {
                // Ignore storage errors.
            }

            const formData = new FormData(activeForm);
            if (!formData.has('_token')) {
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                const metaToken = csrfMeta?.getAttribute('content');
                if (metaToken) {
                    formData.set('_token', metaToken);
                }
            }

            try {
                const response = await fetch(activeForm.action, {
                    method: 'POST',
                    body: formData,
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                if (response.ok || response.status === 419) {
                    let targetRedirect = redirectUrl;
                    if (response.ok) {
                        try {
                            const payload = await response.json();
                            if (payload && typeof payload.redirect === 'string' && payload.redirect !== '') {
                                targetRedirect = payload.redirect;
                            }
                        } catch {
                            // Ignore non-JSON response body.
                        }
                    }
                    window.location.assign(targetRedirect);
                    return;
                }

                activeForm.submit();
            } catch {
                setLoading(false);
                activeForm.submit();
            }
        });
    }
})();

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initDashboardAnimations, { once: true });
} else {
    initDashboardAnimations();
}
