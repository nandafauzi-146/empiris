/**
 * Cohesive Zero-Bounce Dashboard Motion System (EASE_SILK)
 * Strictly tween-based (EASE_SILK = [0.16, 1, 0.3, 1]) with zero springs/bounce,
 * persistent sidebar active pill glide (admin-rail-active, 0.3s), top-to-bottom
 * staggered section reveal (origin-top-left, scale: 0.975 -> 1, duration: 0.42s,
 * staggerChildren: 0.055, delayChildren: 0.02), 0.5s tabular KPI count-up +
 * 0.2s cross-fade on live updates, and optional theme wipe.
 */

import {
    EASE_SILK,
    EASE_SILK_CSS,
    MOTION_DURATIONS,
    MOTION_DURATIONS_MS,
    ADMIN_RAIL_ACTIVE_LAYOUT_ID,
    motionConfig,
    sharedPillTransition,
    panelTransitionVariants,
    pageTransitionVariants,
    staggeredSectionVariants,
    interactionVariants,
} from './lib/motion';

export {
    EASE_SILK,
    EASE_SILK_CSS,
    MOTION_DURATIONS,
    MOTION_DURATIONS_MS,
    ADMIN_RAIL_ACTIVE_LAYOUT_ID,
    motionConfig,
    sharedPillTransition,
    panelTransitionVariants,
    pageTransitionVariants,
    staggeredSectionVariants,
    interactionVariants,
};

export const INTRO_SESSION_KEY = 'empirise-dashboard-intro-played';
export const PAGE_TRANSITION_KEY = 'empirise-dashboard-page-transition';
export const NAV_FLIP_KEY = 'empirise-dashboard-nav-flip';
export const TAB_FLIP_KEY = 'empirise-dashboard-tab-flip';
export const SEGMENT_FLIP_KEY = 'empirise-dashboard-segment-flip';

export const EASE_TWEEN = EASE_SILK_CSS;
export const TWEEN_EASE_ARRAY = EASE_SILK;

export const introVariants = {
    logo: {
        initial: { opacity: 0, scale: 0.92 },
        animate: {
            opacity: 1,
            scale: 1,
            transition: { type: 'tween', duration: 0.34, ease: TWEEN_EASE_ARRAY },
        },
    },
    tagline: {
        initial: { opacity: 0, y: 8 },
        animate: {
            opacity: 1,
            y: 0,
            transition: { type: 'tween', delay: 0.2, duration: 0.28, ease: TWEEN_EASE_ARRAY },
        },
    },
    splash: {
        initial: { opacity: 1, scale: 1 },
        exit: {
            opacity: 0,
            scale: 1.02,
            transition: { type: 'tween', delay: 0.75, duration: 0.28, ease: TWEEN_EASE_ARRAY },
        },
    },
};

export const staggeredRevealVariants = staggeredSectionVariants;

export const kpiCountUpConfig = {
    durationMs: 500,
    liveCrossFadeMs: 200,
    ease: TWEEN_EASE_ARRAY,
};

export const themeCircleWipeConfig = {
    durationMs: 450,
    ease: TWEEN_EASE_ARRAY,
};

export const reducedMotionFade = {
    initial: { opacity: 0 },
    animate: { opacity: 1, transition: { type: 'tween', duration: 0.16, ease: TWEEN_EASE_ARRAY } },
    exit: { opacity: 0, transition: { type: 'tween', duration: 0.14, ease: TWEEN_EASE_ARRAY } },
};

export const isReducedMotion = () =>
    typeof window !== 'undefined' &&
    typeof window.matchMedia === 'function' &&
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const safeAnimate = (element, keyframes, options) => {
    if (!(element instanceof HTMLElement) || typeof element.animate !== 'function') {
        return null;
    }

    try {
        const anim = element.animate(keyframes, { fill: 'backwards', ...options });
        anim.onfinish = () => {
            try {
                anim.cancel();
            } catch {
                // Ignore if element detached.
            }
        };
        return anim;
    } catch {
        return null;
    }
};

/**
 * Cubic-bezier(0.22, 1, 0.36, 1) time-eased curve approximation for numeric count-up.
 */
const solveCubicOut = (t) => 1 - Math.pow(1 - t, 3.35);

const activeCountUpElements = new WeakSet();

/**
 * KPI Count-Up (0.5s, tabular-nums, zero bounce) + live cross-fade tracking.
 */
const animateCountUp = (element, startDelayMs = 0) => {
    if (!(element instanceof HTMLElement) || element.dataset.countAnimated === '1') {
        return;
    }

    element.style.fontVariantNumeric = 'tabular-nums';
    const originalText = (element.textContent || '').trim();
    if (!originalText) {
        element.dataset.kpiReady = '1';
        return;
    }

    const match = originalText.match(/^([^\d-]*)(-?\d[\d.,]*)(.*)$/);
    if (!match) {
        element.dataset.kpiReady = '1';
        return;
    }

    const [, prefix, rawNumber, suffix] = match;
    let decimalSep = '';
    let thousandSep = '';
    let decimals = 0;

    const lastDot = rawNumber.lastIndexOf('.');
    const lastComma = rawNumber.lastIndexOf(',');

    if (lastDot !== -1 && lastComma !== -1) {
        if (lastComma > lastDot) {
            decimalSep = ',';
            thousandSep = '.';
            decimals = rawNumber.length - lastComma - 1;
        } else {
            decimalSep = '.';
            thousandSep = ',';
            decimals = rawNumber.length - lastDot - 1;
        }
    } else if (lastComma !== -1) {
        const after = rawNumber.length - lastComma - 1;
        if (after === 3 && (rawNumber.indexOf(',') !== lastComma || /^[-]?\d{1,3},\d{3}$/.test(rawNumber))) {
            thousandSep = ',';
        } else {
            decimalSep = ',';
            decimals = after;
        }
    } else if (lastDot !== -1) {
        const after = rawNumber.length - lastDot - 1;
        if (after === 3) {
            thousandSep = '.';
        } else {
            decimalSep = '.';
            decimals = after;
        }
    }

    const normalized = rawNumber
        .split(thousandSep || '\u0000')
        .join('')
        .replace(decimalSep || '\u0000', '.');
    const targetValue = Number.parseFloat(normalized);

    if (!Number.isFinite(targetValue) || targetValue === 0) {
        element.dataset.kpiReady = '1';
        return;
    }

    element.dataset.countAnimated = '1';

    if (isReducedMotion()) {
        element.dataset.kpiReady = '1';
        return;
    }

    const formatNumber = (val) => {
        const fixed = decimals > 0 ? val.toFixed(decimals) : String(Math.round(val));
        const [intPart, fracPart] = fixed.split('.');
        const formattedInt = thousandSep
            ? intPart.replace(/\B(?=(\d{3})+(?!\d))/g, thousandSep)
            : intPart;
        return fracPart !== undefined && decimalSep
            ? `${prefix}${formattedInt}${decimalSep}${fracPart}${suffix}`
            : `${prefix}${formattedInt}${suffix}`;
    };

    const duration = kpiCountUpConfig.durationMs;

    const run = () => {
        activeCountUpElements.add(element);
        const startTime = performance.now();
        element.textContent = formatNumber(0);

        const tick = (now) => {
            const elapsed = now - startTime;
            const t = Math.min(1, elapsed / duration);
            const current = targetValue * solveCubicOut(t);

            if (t >= 1) {
                element.textContent = originalText;
                activeCountUpElements.delete(element);
                element.dataset.kpiReady = '1';
                return;
            }

            element.textContent = formatNumber(current);
            window.requestAnimationFrame(tick);
        };

        window.requestAnimationFrame(tick);
    };

    if (startDelayMs > 0) {
        window.setTimeout(run, startDelayMs);
    } else {
        run();
    }
};

/**
 * 0.2s cross-fade helper for subsequent live KPI updates.
 */
export const crossFadeKpiValue = (element, nextText) => {
    if (!(element instanceof HTMLElement)) {
        return;
    }

    const updated = String(nextText);
    if (element.textContent === updated) {
        return;
    }

    element.style.fontVariantNumeric = 'tabular-nums';
    if (isReducedMotion() || typeof element.animate !== 'function') {
        activeCountUpElements.add(element);
        element.textContent = updated;
        activeCountUpElements.delete(element);
        return;
    }

    activeCountUpElements.add(element);
    const outAnim = element.animate([{ opacity: 1 }, { opacity: 0.2 }], {
        duration: 90,
        easing: EASE_TWEEN,
    });
    outAnim.onfinish = () => {
        element.textContent = updated;
        const inAnim = element.animate([{ opacity: 0.2 }, { opacity: 1 }], {
            duration: kpiCountUpConfig.liveCrossFadeMs - 90,
            easing: EASE_TWEEN,
        });
        inAnim.onfinish = () => activeCountUpElements.delete(element);
        inAnim.oncancel = () => activeCountUpElements.delete(element);
    };
};

const observeKpiLiveUpdates = (targets) => {
    if (typeof MutationObserver !== 'function') {
        return;
    }

    targets.forEach((el) => {
        if (!(el instanceof HTMLElement) || el.dataset.kpiObserved === '1') {
            return;
        }
        el.dataset.kpiObserved = '1';

        const observer = new MutationObserver(() => {
            if (el.dataset.kpiReady !== '1' || activeCountUpElements.has(el)) {
                return;
            }
            if (!isReducedMotion() && typeof el.animate === 'function') {
                el.animate([{ opacity: 0.25 }, { opacity: 1 }], {
                    duration: kpiCountUpConfig.liveCrossFadeMs,
                    easing: EASE_TWEEN,
                });
            }
        });
        observer.observe(el, { childList: true, characterData: true, subtree: true });
    });
};

/**
 * Tweened FLIP glide for active pills (sidebar nav, tabs, segmented controls).
 */
const runTweenPillGlide = ({
    storageKey,
    containerSelector,
    activeSelector,
    filterFn = null,
    layoutId = ADMIN_RAIL_ACTIVE_LAYOUT_ID,
}) => {
    let stored = null;
    try {
        const raw = window.sessionStorage.getItem(storageKey);
        window.sessionStorage.removeItem(storageKey);
        if (raw) {
            stored = JSON.parse(raw);
        }
    } catch {
        return;
    }

    if (isReducedMotion() || !stored || typeof stored !== 'object') {
        return;
    }

    const containers = Array.from(document.querySelectorAll(containerSelector));
    const container = filterFn ? containers.find((el) => filterFn(el, stored)) : containers[0];
    if (!(container instanceof HTMLElement)) {
        return;
    }

    const activeEl = container.querySelector(activeSelector);
    if (!(activeEl instanceof HTMLElement)) {
        return;
    }

    const containerRect = container.getBoundingClientRect();
    const currRect = activeEl.getBoundingClientRect();
    if (currRect.width === 0 || currRect.height === 0) {
        return;
    }

    const currTop = currRect.top - containerRect.top;
    const currLeft = currRect.left - containerRect.left;
    const prevTop = Number(stored.top);
    const prevLeft = Number(stored.left);
    const prevWidth = Number(stored.width);
    const prevHeight = Number(stored.height);

    if (
        !Number.isFinite(prevTop) ||
        !Number.isFinite(prevLeft) ||
        (Math.abs(prevTop - currTop) < 1 && Math.abs(prevLeft - currLeft) < 1)
    ) {
        return;
    }

    const computed = window.getComputedStyle(activeEl);
    const prevContainerPos = container.style.position;
    if (window.getComputedStyle(container).position === 'static') {
        container.style.position = 'relative';
    }

    const pill = document.createElement('span');
    pill.setAttribute('aria-hidden', 'true');
    if (layoutId) {
        pill.dataset.layoutId = layoutId;
    }
    pill.style.position = 'absolute';
    pill.style.top = `${currTop}px`;
    pill.style.left = `${currLeft}px`;
    pill.style.width = `${currRect.width}px`;
    pill.style.height = `${currRect.height}px`;
    pill.style.borderRadius = computed.borderRadius;
    pill.style.backgroundColor = computed.backgroundColor;
    pill.style.border = computed.border;
    pill.style.boxShadow = computed.boxShadow;
    pill.style.pointerEvents = 'none';
    pill.style.zIndex = '0';
    pill.style.transformOrigin = 'top left';

    const originalBg = activeEl.style.backgroundColor;
    const originalBorder = activeEl.style.borderColor;
    const originalBoxShadow = activeEl.style.boxShadow;
    const originalTransition = activeEl.style.transition;
    const originalPos = activeEl.style.position;
    const originalZ = activeEl.style.zIndex;

    activeEl.style.transition = 'none';
    activeEl.style.backgroundColor = 'transparent';
    activeEl.style.borderColor = 'transparent';
    activeEl.style.boxShadow = 'none';
    activeEl.style.position = 'relative';
    activeEl.style.zIndex = '1';
    container.prepend(pill);

    const dx = Math.abs(prevLeft - currLeft) < 2 ? 0 : prevLeft - currLeft;
    const dy = prevTop - currTop;
    const sx = prevWidth > 0 ? prevWidth / currRect.width : 1;
    const sy = prevHeight > 0 ? prevHeight / currRect.height : 1;
    const needsScale = Math.abs(sx - 1) > 0.02 || Math.abs(sy - 1) > 0.02;

    const fromTransform = needsScale
        ? `translate3d(${dx.toFixed(2)}px, ${dy.toFixed(2)}px, 0) scale(${sx.toFixed(4)}, ${sy.toFixed(4)})`
        : `translate3d(${dx.toFixed(2)}px, ${dy.toFixed(2)}px, 0)`;
    const toTransform = needsScale
        ? 'translate3d(0, 0, 0) scale(1, 1)'
        : 'translate3d(0, 0, 0)';

    const cleanup = () => {
        pill.remove();
        activeEl.style.backgroundColor = originalBg;
        activeEl.style.borderColor = originalBorder;
        activeEl.style.boxShadow = originalBoxShadow;
        activeEl.style.position = originalPos;
        activeEl.style.zIndex = originalZ;
        if (!prevContainerPos) {
            container.style.position = '';
        }
        window.requestAnimationFrame(() => {
            activeEl.style.transition = originalTransition;
        });
    };

    const anim = pill.animate(
        [
            { transform: fromTransform },
            { transform: toTransform },
        ],
        {
            duration: MOTION_DURATIONS_MS.sidebarPill,
            easing: EASE_SILK_CSS,
            fill: 'forwards',
        },
    );
    anim.onfinish = cleanup;
    anim.oncancel = cleanup;
};

/**
 * Wait until cross-document View Transition finishes (capped at 80ms), or next rAF.
 */
const whenPageRevealed = (callback) => {
    let called = false;
    const runOnce = () => {
        if (called) {
            return;
        }
        called = true;
        callback();
    };

    const vt = typeof window !== 'undefined' ? window.__empiriseViewTransition : null;
    if (vt && vt.finished && typeof vt.finished.then === 'function') {
        window.__empiriseViewTransition = null;
        window.setTimeout(runOnce, 80);
        vt.finished.then(
            () => window.requestAnimationFrame(runOnce),
            () => window.requestAnimationFrame(runOnce),
        );
        return;
    }

    window.requestAnimationFrame(runOnce);
};

const getVisibleChildren = (el) =>
    Array.from(el.children).filter((child) => {
        if (!(child instanceof HTMLElement)) {
            return false;
        }
        const tag = child.tagName;
        if (tag === 'SCRIPT' || tag === 'STYLE' || tag === 'TEMPLATE') {
            return false;
        }
        if (child.hidden || child.classList.contains('hidden')) {
            return false;
        }
        return child.offsetParent !== null || window.getComputedStyle(child).position === 'fixed';
    });

/**
 * Collect top-to-bottom main content sections (excluding persistent sidebar).
 */
const collectTopToBottomSections = (contentRoot) => {
    let nodes = getVisibleChildren(contentRoot);

    while (nodes.length === 1 && nodes[0].tagName === 'DIV') {
        const inner = getVisibleChildren(nodes[0]);
        if (inner.length > 1) {
            nodes = inner;
        } else {
            break;
        }
    }

    const sections = [];
    const seen = new Set();
    const pushUnique = (el) => {
        if (!seen.has(el)) {
            seen.add(el);
            sections.push(el);
        }
    };

    nodes.forEach((node) => {
        if (node.hasAttribute('data-bento-grid')) {
            getVisibleChildren(node).forEach(pushUnique);
            return;
        }
        if (node.classList.contains('admin-projects-top-stack')) {
            getVisibleChildren(node).forEach(pushUnique);
            return;
        }
        if (
            node.classList.contains('admin-projects-list') ||
            node.classList.contains('account-consultation-list')
        ) {
            getVisibleChildren(node).slice(0, 8).forEach(pushUnique);
            return;
        }
        pushUnique(node);
    });

    return sections.slice(0, 14);
};

/**
 * Animate main content sections one by one from top to bottom (origin-top-left,
 * scale: 0.975 -> 1, duration: 0.42s, staggerChildren: 0.055, delayChildren: 0.02, EASE_SILK).
 */
const animateSectionsTopToBottom = (contentRoot, reduced) => {
    const clearEnteringFlag = () => {
        delete document.documentElement.dataset.dashboardEntering;
    };

    if (reduced) {
        clearEnteringFlag();
        safeAnimate(contentRoot, [{ opacity: 0 }, { opacity: 1 }], {
            duration: 160,
            easing: EASE_SILK_CSS,
        });
        return;
    }

    const sections = collectTopToBottomSections(contentRoot);
    if (sections.length === 0) {
        const prevOrigin = contentRoot.style.transformOrigin;
        contentRoot.style.transformOrigin = 'top left';
        const anim = safeAnimate(
            contentRoot,
            [
                { opacity: 0, transform: 'scale(0.975)' },
                { opacity: 1, transform: 'scale(1)' },
            ],
            {
                delay: MOTION_DURATIONS_MS.delayChildren,
                duration: MOTION_DURATIONS_MS.page,
                easing: EASE_SILK_CSS,
                fill: 'backwards',
            },
        );
        if (anim) {
            const restore = () => {
                contentRoot.style.transformOrigin = prevOrigin;
            };
            anim.addEventListener('finish', restore, { once: true });
            anim.addEventListener('cancel', restore, { once: true });
        } else {
            contentRoot.style.transformOrigin = prevOrigin;
        }
        clearEnteringFlag();
        return;
    }

    sections.forEach((section, idx) => {
        const prevOrigin = section.style.transformOrigin;
        section.style.transformOrigin = 'top left';
        const anim = safeAnimate(
            section,
            [
                { opacity: 0, transform: 'scale(0.975)' },
                { opacity: 1, transform: 'scale(1)' },
            ],
            {
                delay: MOTION_DURATIONS_MS.delayChildren + idx * MOTION_DURATIONS_MS.staggerChildren,
                duration: MOTION_DURATIONS_MS.page,
                easing: EASE_SILK_CSS,
                fill: 'backwards',
            },
        );
        if (anim) {
            const restore = () => {
                section.style.transformOrigin = prevOrigin;
            };
            anim.addEventListener('finish', restore, { once: true });
            anim.addEventListener('cancel', restore, { once: true });
        } else {
            section.style.transformOrigin = prevOrigin;
        }
    });

    clearEnteringFlag();
};

/**
 * Zero-Bounce Dashboard Entrance & Sidebar-Decoupled Enter-Only Transition (EASE_SILK).
 */
const runDashboardEntrance = ({ isPageNavigation = false, fromIntro = false } = {}) => {
    const reduced = isReducedMotion();
    const sidebar = document.querySelector('aside[data-admin-sidebar], aside[data-account-sidebar]');
    const main = document.querySelector('.admin-layout main#konten, .account-layout .account-main-panel');

    if (!(main instanceof HTMLElement)) {
        return;
    }

    const contentRoot = main.querySelector('[data-dashboard-content]') ?? main;
    if (!(contentRoot instanceof HTMLElement)) {
        return;
    }

    // Admin sidebar enters smoothly from offscreen left (-100% -> 0) only on initial intro open, zero flicker
    if (fromIntro && sidebar instanceof HTMLElement && sidebar.hasAttribute('data-admin-sidebar')) {
        if (reduced) {
            safeAnimate(sidebar, [{ opacity: 0 }, { opacity: 1 }], { duration: 160, easing: EASE_SILK_CSS });
        } else {
            safeAnimate(
                sidebar,
                [
                    { opacity: 0, transform: 'translate3d(-100%, 0, 0)' },
                    { opacity: 1, transform: 'translate3d(0, 0, 0)' },
                ],
                { duration: 380, easing: EASE_SILK_CSS },
            );
        }
    }

    const countTargets = Array.from(
        contentRoot.querySelectorAll(
            '.admin-stat-card strong, .account-stat-card strong, .account-project-metric strong, [data-anim-count]',
        ),
    );
    const progressTargets = contentRoot.querySelectorAll('.account-progress-segment.is-filled, [data-anim-progress]');

    const playMainContent = () => {
        runTweenPillGlide({
            storageKey: NAV_FLIP_KEY,
            containerSelector: '.admin-sidebar-navigation, .account-navigation',
            activeSelector: '.admin-nav-link-active, .account-navigation-link-active, a[aria-current="page"]',
            layoutId: ADMIN_RAIL_ACTIVE_LAYOUT_ID,
        });
        runTweenPillGlide({
            storageKey: TAB_FLIP_KEY,
            containerSelector: 'nav[aria-label="Kategori konten"]',
            activeSelector: '[aria-current="page"]',
            layoutId: 'content-tab-active',
        });
        runTweenPillGlide({
            storageKey: SEGMENT_FLIP_KEY,
            containerSelector: '.admin-project-segmented-form',
            activeSelector: '.admin-project-segment-btn.is-active',
            filterFn: (el, stored) => el.getAttribute('action') === stored.action,
            layoutId: 'project-segment-active',
        });

        animateSectionsTopToBottom(contentRoot, reduced);

        countTargets.forEach((el, idx) => {
            animateCountUp(
                el,
                MOTION_DURATIONS_MS.delayChildren + Math.min(165, idx * MOTION_DURATIONS_MS.staggerChildren),
            );
        });
        observeKpiLiveUpdates(countTargets);

        progressTargets.forEach((bar, idx) => {
            if (!(bar instanceof HTMLElement)) {
                return;
            }
            if (reduced) {
                safeAnimate(bar, [{ opacity: 0 }, { opacity: 1 }], { duration: 160, easing: EASE_SILK_CSS });
                return;
            }

            if (bar.classList.contains('account-progress-segment')) {
                bar.style.transformOrigin = 'left center';
                safeAnimate(
                    bar,
                    [{ transform: 'scaleX(0)' }, { transform: 'scaleX(1)' }],
                    {
                        delay: MOTION_DURATIONS_MS.delayChildren + idx * MOTION_DURATIONS_MS.staggerChildren,
                        duration: 360,
                        easing: EASE_SILK_CSS,
                    },
                );
            } else {
                const targetWidth = bar.dataset.animProgressWidth || bar.style.width || '100%';
                safeAnimate(
                    bar,
                    [{ width: '0%' }, { width: targetWidth }],
                    {
                        delay: MOTION_DURATIONS_MS.delayChildren + idx * MOTION_DURATIONS_MS.staggerChildren,
                        duration: 360,
                        easing: EASE_SILK_CSS,
                    },
                );
            }
        });
    };

    if (isPageNavigation) {
        whenPageRevealed(playMainContent);
        return;
    }

    playMainContent();
};

/**
 * Intro splash once per session (strictly zero-bounce tween).
 */
const runIntroOncePerSession = (onComplete) => {
    const splash = document.querySelector('[data-dashboard-splash]');
    const isPending = document.documentElement.dataset.dashboardIntroPending === 'true';

    let completed = false;
    const finishSplash = () => {
        if (completed) {
            return;
        }
        completed = true;
        delete document.documentElement.dataset.dashboardIntroPending;
        try {
            window.sessionStorage.setItem(INTRO_SESSION_KEY, '1');
        } catch {
            // Ignore storage errors.
        }
        if (splash instanceof HTMLElement) {
            splash.remove();
        }
        onComplete();
    };

    if (!isPending || !(splash instanceof HTMLElement)) {
        finishSplash();
        return;
    }

    if (isReducedMotion()) {
        if (typeof splash.animate === 'function') {
            const anim = splash.animate([{ opacity: 1 }, { opacity: 0 }], {
                duration: 160,
                easing: EASE_TWEEN,
                fill: 'forwards',
            });
            anim.onfinish = finishSplash;
            window.setTimeout(finishSplash, 220);
        } else {
            finishSplash();
        }
        return;
    }

    const logo = splash.querySelector('[data-splash-logo]');
    const caption = splash.querySelector('[data-splash-caption]');

    if (logo instanceof HTMLElement && typeof logo.animate === 'function') {
        logo.animate(
            [
                { opacity: 0, transform: 'scale(0.92)' },
                { opacity: 1, transform: 'scale(1)' },
            ],
            { duration: 340, easing: EASE_TWEEN, fill: 'both' },
        );
    }

    if (caption instanceof HTMLElement && typeof caption.animate === 'function') {
        caption.animate(
            [
                { opacity: 0, transform: 'translate3d(0, 8px, 0)' },
                { opacity: 1, transform: 'translate3d(0, 0, 0)' },
            ],
            { delay: 200, duration: 280, easing: EASE_TWEEN, fill: 'both' },
        );
    }

    if (typeof splash.animate === 'function') {
        const exitAnim = splash.animate(
            [
                { opacity: 1, transform: 'scale(1)' },
                { opacity: 0, transform: 'scale(1.02)' },
            ],
            { delay: 750, duration: 280, easing: EASE_TWEEN, fill: 'forwards' },
        );
        exitAnim.onfinish = finishSplash;
        window.setTimeout(finishSplash, 1150);
    } else {
        window.setTimeout(finishSplash, 1030);
    }
};

/**
 * Page & tab transitions + FLIP geometry capture + segmented control glide.
 */
const wirePageTransitions = () => {
    const main = document.querySelector('.admin-layout main#konten, .account-layout .account-main-panel');
    if (!(main instanceof HTMLElement)) {
        return;
    }

    const contentRoot = main.querySelector('[data-dashboard-content]') ?? main;
    const dashboardLinkSelector = [
        '.admin-sidebar-navigation a[href]',
        '.admin-sidebar-messages a[href]',
        '.account-navigation a[href]',
        '[data-content-tab-link][href]',
        '[data-dashboard-content] a[href]',
    ].join(', ');

    document.addEventListener('click', (event) => {
        if (
            event.defaultPrevented ||
            event.button !== 0 ||
            event.metaKey ||
            event.ctrlKey ||
            event.shiftKey ||
            event.altKey
        ) {
            return;
        }

        const rawTarget = event.target;
        if (!(rawTarget instanceof Element)) {
            return;
        }

        const link = rawTarget.closest(dashboardLinkSelector);
        if (
            !(link instanceof HTMLAnchorElement) ||
            link.target === '_blank' ||
            link.hasAttribute('download') ||
            link.classList.contains('admin-sidebar-web-link') ||
            link.classList.contains('account-sidebar-web-link')
        ) {
            return;
        }

        const href = link.getAttribute('href');
        if (!href || href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('tel:')) {
            return;
        }

        let targetUrl;
        try {
            targetUrl = new URL(href, window.location.origin);
        } catch {
            return;
        }

        if (
            targetUrl.origin !== window.location.origin ||
            (targetUrl.pathname === window.location.pathname && targetUrl.search === window.location.search)
        ) {
            return;
        }

        const isTabLink = link.hasAttribute('data-content-tab-link');
        const isNavPillLink = !isTabLink && Boolean(link.closest('.admin-sidebar-navigation, .account-navigation'));
        const container = isTabLink
            ? link.closest('nav[aria-label="Kategori konten"]')
            : (isNavPillLink ? link.closest('.admin-sidebar-navigation, .account-navigation') : null);
        const currentActive = isTabLink
            ? container?.querySelector('[aria-current="page"]')
            : container?.querySelector('.admin-nav-link-active, .account-navigation-link-active, a[aria-current="page"]');

        if (container instanceof HTMLElement && currentActive instanceof HTMLElement) {
            const containerRect = container.getBoundingClientRect();
            const activeRect = currentActive.getBoundingClientRect();
            try {
                window.sessionStorage.setItem(
                    isTabLink ? TAB_FLIP_KEY : NAV_FLIP_KEY,
                    JSON.stringify({
                        top: activeRect.top - containerRect.top,
                        left: activeRect.left - containerRect.left,
                        width: activeRect.width,
                        height: activeRect.height,
                    }),
                );
            } catch {
                // Ignore storage errors.
            }
        }

        try {
            window.sessionStorage.setItem(PAGE_TRANSITION_KEY, '1');
        } catch {
            // Ignore storage errors.
        }
    });

    // Capture segmented control pill geometry before status change submit
    document.querySelectorAll('.admin-project-segmented-form .admin-project-segment-btn').forEach((btn) => {
        if (!(btn instanceof HTMLButtonElement)) {
            return;
        }
        btn.addEventListener('click', () => {
            if (btn.classList.contains('is-active')) {
                return;
            }
            const form = btn.closest('.admin-project-segmented-form');
            const active = form?.querySelector('.admin-project-segment-btn.is-active');
            if (!(form instanceof HTMLFormElement) || !(active instanceof HTMLElement)) {
                return;
            }
            const formRect = form.getBoundingClientRect();
            const activeRect = active.getBoundingClientRect();
            try {
                window.sessionStorage.setItem(
                    SEGMENT_FLIP_KEY,
                    JSON.stringify({
                        action: form.getAttribute('action') || '',
                        top: activeRect.top - formRect.top,
                        left: activeRect.left - formRect.left,
                        width: activeRect.width,
                        height: activeRect.height,
                    }),
                );
            } catch {
                // Ignore storage errors.
            }
        });
    });

    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            delete document.documentElement.dataset.dashboardEntering;
            if (contentRoot instanceof HTMLElement) {
                contentRoot.getAnimations?.().forEach((a) => a.cancel());
                contentRoot.style.opacity = '';
                contentRoot.style.transform = '';
            }
        }
    });
};

/**
 * Optional Theme Wipe: clip-path: circle(...) (0.45s, ease [0.22, 1, 0.36, 1])
 * anchored cleanly to the toggle button center.
 */
export const runThemeCircleWipe = (toggleEl, applyThemeFn) => {
    if (typeof applyThemeFn !== 'function') {
        return;
    }

    if (
        isReducedMotion() ||
        !(toggleEl instanceof HTMLElement) ||
        typeof document.documentElement.animate !== 'function' ||
        typeof document.startViewTransition !== 'function'
    ) {
        applyThemeFn();
        return;
    }

    const rect = toggleEl.getBoundingClientRect();
    const x = rect.left + rect.width / 2;
    const y = rect.top + rect.height / 2;
    const endRadius = Math.hypot(
        Math.max(x, window.innerWidth - x),
        Math.max(y, window.innerHeight - y),
    );

    const transition = document.startViewTransition(() => {
        applyThemeFn();
    });

    transition.ready.then(() => {
        document.documentElement.animate(
            [
                { clipPath: `circle(0px at ${x}px ${y}px)` },
                { clipPath: `circle(${endRadius}px at ${x}px ${y}px)` },
            ],
            {
                duration: themeCircleWipeConfig.durationMs,
                easing: EASE_TWEEN,
                pseudoElement: '::view-transition-new(root)',
            },
        );
    }).catch(() => {
        // Ignore if transition interrupted.
    });
};

const wireOptionalThemeToggle = () => {
    document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
        if (!(btn instanceof HTMLElement)) {
            return;
        }
        btn.addEventListener('click', () => {
            runThemeCircleWipe(btn, () => {
                const isDark = document.documentElement.classList.toggle('dark');
                btn.setAttribute('aria-pressed', String(isDark));
            });
        });
    });
};

export const initDashboardAnimations = () => {
    const isDashboard =
        document.body.classList.contains('admin-layout') ||
        document.body.classList.contains('account-layout');

    if (!isDashboard) {
        return;
    }

    let isPageNavigation = false;
    try {
        isPageNavigation = window.sessionStorage.getItem(PAGE_TRANSITION_KEY) === '1';
        window.sessionStorage.removeItem(PAGE_TRANSITION_KEY);
    } catch {
        isPageNavigation = false;
    }

    wirePageTransitions();
    wireOptionalThemeToggle();

    if (document.documentElement.dataset.dashboardIntroPending === 'true') {
        runIntroOncePerSession(() => {
            window.requestAnimationFrame(() => runDashboardEntrance({ isPageNavigation: false, fromIntro: true }));
        });
        return;
    }

    if (isPageNavigation) {
        runDashboardEntrance({ isPageNavigation: true });
        return;
    }

    window.requestAnimationFrame(() => runDashboardEntrance({ isPageNavigation: false }));
};
