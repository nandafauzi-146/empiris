/**
 * Cohesive Zero-Bounce Editorial Dashboard Motion System
 * Admin (/admin & sub-pages): scale-up stagger reveal left-to-right then down
 * (origin-top-left, scale 0.86 -> 1, 520ms, cubic-bezier(0.16, 1, 0.3, 1),
 * 45ms stagger capped at 420ms). Settles to .is-settled on transform transitionend
 * to release will-change; sidebar is untouched.
 */

import {
    EASE_EDITORIAL,
    EASE_EDITORIAL_CSS,
    EDITORIAL_SCALE_FROM,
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
    EASE_EDITORIAL,
    EASE_EDITORIAL_CSS,
    EDITORIAL_SCALE_FROM,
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
export const SIDEBAR_PILL_Y_KEY = 'sidebarPrevY';
export const THEME_STORAGE_KEY = 'empirise-admin-theme';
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

export const themeLiquidSpreadConfig = {
    durationMs: 650,
    ease: 'cubic-bezier(0.22, 1, 0.36, 1)',
};

export const calendarSpreadConfig = {
    durationMs: 620,
    ease: 'cubic-bezier(0.16, 1, 0.3, 1)',
};

export const themeCircleWipeConfig = themeLiquidSpreadConfig;

export const reducedMotionFade = {
    initial: { opacity: 0 },
    animate: { opacity: 1, transition: { type: 'tween', duration: 0.16, ease: TWEEN_EASE_ARRAY } },
    exit: { opacity: 0, transition: { type: 'tween', duration: 0.14, ease: TWEEN_EASE_ARRAY } },
};

export const isReducedMotion = () =>
    typeof window !== 'undefined' &&
    typeof window.matchMedia === 'function' &&
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const NO_ANIMATE_SELECTOR = '[data-no-animate], .admin-no-anim';

const isNoAnimateElement = (el) =>
    !(el instanceof HTMLElement) ||
    el.hasAttribute('data-no-animate') ||
    el.classList.contains('admin-no-anim') ||
    Boolean(el.closest(NO_ANIMATE_SELECTOR));

const containsNoAnimate = (el) =>
    el instanceof HTMLElement && Boolean(el.querySelector(NO_ANIMATE_SELECTOR));

const NO_ANIMATE_INLINE_PROPS = [
    'animation',
    'animation-name',
    'animation-duration',
    'animation-delay',
    'animation-timing-function',
    'animation-fill-mode',
    'transition',
    'transition-property',
    'transition-duration',
    'transition-delay',
    'transition-timing-function',
    'transform',
    'transform-origin',
    'opacity',
    'will-change',
];

const clearNoAnimateInlineProps = (node) => {
    if (!(node instanceof HTMLElement)) {
        return;
    }
    try {
        node.getAnimations?.().forEach((anim) => anim.cancel());
    } catch {
        // Ignore animation cancel errors.
    }
    if (node.hasAttribute('data-admin-motion-stage')) {
        delete node.dataset.adminMotionStage;
    }
    if (node.style.length > 0) {
        node.style.removeProperty('--admin-stage-delay');
        NO_ANIMATE_INLINE_PROPS.forEach((prop) => node.style.removeProperty(prop));
    }
};

const sanitizeNoAnimateTree = (root = document) => {
    if (!root || typeof root.querySelectorAll !== 'function') {
        return;
    }
    const excludedRoots = [];
    if (root instanceof HTMLElement && root.matches(NO_ANIMATE_SELECTOR)) {
        excludedRoots.push(root);
    }
    root.querySelectorAll(NO_ANIMATE_SELECTOR).forEach((el) => excludedRoots.push(el));

    excludedRoots.forEach((el) => {
        clearNoAnimateInlineProps(el);
        el.querySelectorAll('*').forEach(clearNoAnimateInlineProps);
    });
};

const guardedNoAnimateNodes = new WeakSet();

const installNoAnimateGuard = (root = document) => {
    sanitizeNoAnimateTree(root);

    if (typeof MutationObserver !== 'function' || !root || typeof root.querySelectorAll !== 'function') {
        return;
    }

    const targets = [];
    if (root instanceof HTMLElement && root.matches(NO_ANIMATE_SELECTOR)) {
        targets.push(root);
    }
    root.querySelectorAll(NO_ANIMATE_SELECTOR).forEach((el) => targets.push(el));

    targets.forEach((target) => {
        if (!(target instanceof HTMLElement) || guardedNoAnimateNodes.has(target)) {
            return;
        }
        guardedNoAnimateNodes.add(target);

        let isSanitizing = false;
        const observer = new MutationObserver(() => {
            if (isSanitizing) {
                return;
            }
            isSanitizing = true;
            try {
                sanitizeNoAnimateTree(target);
            } finally {
                isSanitizing = false;
            }
        });
        observer.observe(target, {
            attributes: true,
            attributeFilter: ['style', 'data-admin-motion-stage', 'class'],
            childList: true,
            subtree: true,
        });
    });
};

const safeAnimate = (element, keyframes, options) => {
    if (!(element instanceof HTMLElement) || isNoAnimateElement(element) || typeof element.animate !== 'function') {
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
    if (!(element instanceof HTMLElement) || isNoAnimateElement(element) || element.dataset.countAnimated === '1') {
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
        if (!(el instanceof HTMLElement) || isNoAnimateElement(el) || el.dataset.kpiObserved === '1') {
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
        window.setTimeout(runOnce, 80);
        vt.finished.then(
            () => window.requestAnimationFrame(runOnce),
            () => window.requestAnimationFrame(runOnce),
        ).finally(() => {
            if (window.__empiriseViewTransition === vt) {
                window.__empiriseViewTransition = null;
            }
        });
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
        if (!(el instanceof HTMLElement) || isNoAnimateElement(el) || seen.has(el)) {
            return;
        }
        if (containsNoAnimate(el)) {
            getVisibleChildren(el).forEach(pushUnique);
            return;
        }
        seen.add(el);
        sections.push(el);
    };

    nodes.forEach((node) => {
        if (isNoAnimateElement(node)) {
            return;
        }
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

const clearAdminStageAttrs = (el, markSettled = false) => {
    if (!(el instanceof HTMLElement)) {
        return;
    }
    delete el.dataset.adminMotionStage;
    el.style.removeProperty('--admin-stage-delay');
    if (markSettled) {
        el.classList.add('is-settled');
    }
};

const clearAllAdminStages = (root, markSettled = true) => {
    if (!(root instanceof HTMLElement)) {
        return;
    }
    root.querySelectorAll('[data-admin-motion-stage]').forEach((el) => clearAdminStageAttrs(el, markSettled));
    if (root.hasAttribute('data-admin-motion-stage')) {
        clearAdminStageAttrs(root, markSettled);
    }
};

/**
 * Sort elements in visual reading order: top row to bottom row, left to right within each row.
 */
const sortElementsReadingOrder = (elements, tolerancePx = 18) =>
    elements
        .filter((el) => el instanceof HTMLElement)
        .map((el, domIndex) => {
            const rect = el.getBoundingClientRect();
            return { el, top: rect.top, left: rect.left, domIndex };
        })
        .sort((a, b) => {
            if (Math.abs(a.top - b.top) > tolerancePx) {
                return a.top - b.top;
            }
            if (Math.abs(a.left - b.left) > 4) {
                return a.left - b.left;
            }
            return a.domIndex - b.domIndex;
        })
        .map((item) => item.el);

const waitForStageElement = (el, totalWaitMs) =>
    new Promise((resolve) => {
        let settled = false;
        let timerId = 0;

        const finish = () => {
            if (settled) {
                return;
            }
            settled = true;
            window.clearTimeout(timerId);
            el.removeEventListener('transitionend', onEnd);
            el.removeEventListener('transitioncancel', onCancel);
            clearAdminStageAttrs(el, true);
            resolve();
        };

        const onEnd = (event) => {
            if (event.target === el && event.propertyName === 'transform') {
                finish();
            }
        };

        const onCancel = (event) => {
            if (event.target === el && event.propertyName === 'transform') {
                finish();
            }
        };

        el.addEventListener('transitionend', onEnd);
        el.addEventListener('transitioncancel', onCancel);
        timerId = window.setTimeout(finish, totalWaitMs + MOTION_DURATIONS_MS.stageSafetyBuffer);
    });

/**
 * Scale-up stagger reveal (left-to-right, then next row) for /admin and sub-pages.
 * scale(0.86) -> scale(1), 520ms, cubic-bezier(0.16, 1, 0.3, 1), stagger 45ms (cap 420ms).
 */
const playAdminEditorialChain = async (contentRoot, reduced, countTargets = []) => {
    const clearEnteringFlag = () => {
        delete document.documentElement.dataset.dashboardEntering;
    };

    installNoAnimateGuard(contentRoot);

    const sections = collectTopToBottomSections(contentRoot).filter(
        (el) => !isNoAnimateElement(el) && !containsNoAnimate(el),
    );
    const filteredCounts = countTargets.filter((el) => !isNoAnimateElement(el));

    if (sections.length === 0) {
        clearAllAdminStages(contentRoot, true);
        clearEnteringFlag();
        if (!containsNoAnimate(contentRoot) && !isNoAnimateElement(contentRoot)) {
            filteredCounts.forEach((el) => animateCountUp(el, 0));
        }
        return;
    }

    const targets = sortElementsReadingOrder(sections);

    if (reduced) {
        clearAllAdminStages(contentRoot, true);
        targets.forEach((el) => el.classList.add('is-settled'));
        clearEnteringFlag();
        filteredCounts.forEach((el) => animateCountUp(el, 0));
        return;
    }

    // Synchronously mark non-excluded cards pending (opacity: 0, scale(0.86)) before clearing parent flag
    targets.forEach((el) => {
        if (isNoAnimateElement(el) || containsNoAnimate(el)) {
            return;
        }
        el.classList.remove('is-settled');
        el.dataset.adminMotionStage = 'pending';
    });

    clearEnteringFlag();
    // Flush styles so pending state commits before transitioning to scale(1)
    void contentRoot.offsetWidth;

    const triggeredCounts = new WeakSet();
    const waiters = [];

    targets.forEach((el, idx) => {
        if (isNoAnimateElement(el) || containsNoAnimate(el)) {
            return;
        }
        const delayMs = Math.min(idx * MOTION_DURATIONS_MS.cardStagger, MOTION_DURATIONS_MS.maxStagger);
        el.style.setProperty('--admin-stage-delay', `${delayMs}ms`);
        el.dataset.adminMotionStage = 'entering';
        waiters.push(waitForStageElement(el, delayMs + MOTION_DURATIONS_MS.stage));

        filteredCounts.forEach((countEl) => {
            if (!triggeredCounts.has(countEl) && (el === countEl || el.contains(countEl))) {
                triggeredCounts.add(countEl);
                animateCountUp(countEl, delayMs);
            }
        });
    });

    await Promise.all(waiters);

    // Re-sanitize excluded elements after entrance completes & animate remaining valid counters
    sanitizeNoAnimateTree(contentRoot);
    filteredCounts.forEach((countEl) => {
        if (!triggeredCounts.has(countEl)) {
            triggeredCounts.add(countEl);
            animateCountUp(countEl, 0);
        }
    });
};

/**
 * Animate main content sections one by one from top to bottom (account layout).
 */
const animateSectionsTopToBottom = (contentRoot, reduced) => {
    const clearEnteringFlag = () => {
        delete document.documentElement.dataset.dashboardEntering;
    };

    if (reduced) {
        clearEnteringFlag();
        safeAnimate(contentRoot, [{ opacity: 0 }, { opacity: 1 }], {
            duration: 160,
            easing: EASE_EDITORIAL_CSS,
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
                { opacity: 0, transform: `scale(${EDITORIAL_SCALE_FROM})` },
                { opacity: 1, transform: 'scale(1)' },
            ],
            {
                delay: MOTION_DURATIONS_MS.delayChildren,
                duration: MOTION_DURATIONS_MS.page,
                easing: EASE_EDITORIAL_CSS,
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
                { opacity: 0, transform: `scale(${EDITORIAL_SCALE_FROM})` },
                { opacity: 1, transform: 'scale(1)' },
            ],
            {
                delay: MOTION_DURATIONS_MS.delayChildren + idx * MOTION_DURATIONS_MS.staggerChildren,
                duration: MOTION_DURATIONS_MS.page,
                easing: EASE_EDITORIAL_CSS,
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
 * Zero-Bounce Dashboard Entrance & Sidebar-Locked Transition.
 */
const runDashboardEntrance = ({ isPageNavigation = false } = {}) => {
    const reduced = isReducedMotion();
    const isAdminLayout = document.body.classList.contains('admin-layout');
    const main = document.querySelector('.admin-layout main#konten, .account-layout .account-main-panel');

    if (!(main instanceof HTMLElement)) {
        return;
    }

    const contentRoot = main.querySelector('[data-dashboard-content]') ?? main;
    if (!(contentRoot instanceof HTMLElement)) {
        return;
    }

    const countTargets = Array.from(
        contentRoot.querySelectorAll(
            '.admin-stat-card strong, .account-stat-card strong, .account-project-metric strong, [data-anim-count]',
        ),
    ).filter((el) => !isNoAnimateElement(el));
    const progressTargets = Array.from(
        contentRoot.querySelectorAll('.account-progress-segment.is-filled, [data-anim-progress]'),
    ).filter((el) => !isNoAnimateElement(el));

    installNoAnimateGuard(contentRoot);

    const playMainContent = () => {
        if (!isAdminLayout) {
            runTweenPillGlide({
                storageKey: NAV_FLIP_KEY,
                containerSelector: '.account-navigation',
                activeSelector: '.account-navigation-link-active, a[aria-current="page"]',
                layoutId: ADMIN_RAIL_ACTIVE_LAYOUT_ID,
            });
        }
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

        if (isAdminLayout) {
            void playAdminEditorialChain(contentRoot, reduced, countTargets);
            observeKpiLiveUpdates(countTargets);
        } else {
            animateSectionsTopToBottom(contentRoot, reduced);

            countTargets.forEach((el, idx) => {
                animateCountUp(
                    el,
                    MOTION_DURATIONS_MS.delayChildren + Math.min(165, idx * MOTION_DURATIONS_MS.staggerChildren),
                );
            });
            observeKpiLiveUpdates(countTargets);
        }

        progressTargets.forEach((bar, idx) => {
            if (!(bar instanceof HTMLElement)) {
                return;
            }
            if (reduced) {
                safeAnimate(bar, [{ opacity: 0 }, { opacity: 1 }], { duration: 160, easing: EASE_EDITORIAL_CSS });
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
                        easing: EASE_EDITORIAL_CSS,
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
                        easing: EASE_EDITORIAL_CSS,
                    },
                );
            }
        });
    };

    if (isPageNavigation && !isAdminLayout) {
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

    let navigationInFlight = false;
    let navigationResetTimer = 0;
    window.addEventListener('pageshow', () => {
        navigationInFlight = false;
        window.clearTimeout(navigationResetTimer);
    });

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

        if (targetUrl.origin !== window.location.origin) {
            return;
        }

        const isSidebarNavLink = Boolean(
            link.closest('.admin-sidebar-navigation, .admin-sidebar-messages, .account-navigation'),
        );
        const isSameRoute =
            targetUrl.pathname === window.location.pathname &&
            targetUrl.search === window.location.search;

        if (isSameRoute) {
            if (isSidebarNavLink && !targetUrl.hash) {
                event.preventDefault();
            }
            return;
        }

        if (isSidebarNavLink) {
            if (navigationInFlight) {
                event.preventDefault();
                return;
            }
            navigationInFlight = true;
            window.clearTimeout(navigationResetTimer);
            navigationResetTimer = window.setTimeout(() => {
                navigationInFlight = false;
            }, 2500);
        }

        const isTabLink = link.hasAttribute('data-content-tab-link');
        const isAccountNavPillLink = !isTabLink && Boolean(link.closest('.account-navigation'));
        const container = isTabLink
            ? link.closest('nav[aria-label="Kategori konten"]')
            : (isAccountNavPillLink ? link.closest('.account-navigation') : null);
        const currentActive = isTabLink
            ? container?.querySelector('[aria-current="page"]')
            : container?.querySelector('.account-navigation-link-active, a[aria-current="page"]');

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
        sanitizeNoAnimateTree(contentRoot);
        if (event.persisted) {
            delete document.documentElement.dataset.dashboardEntering;
            if (contentRoot instanceof HTMLElement) {
                clearAllAdminStages(contentRoot);
                contentRoot.getAnimations?.().forEach((a) => a.cancel());
                contentRoot.style.opacity = '';
                contentRoot.style.transform = '';
            }
        }
    });
};

const syncThemeToggleButtons = (isDark) => {
    document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
        if (!(btn instanceof HTMLElement)) {
            return;
        }
        btn.setAttribute('aria-pressed', String(isDark));
        btn.setAttribute('aria-label', isDark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap');
        btn.title = isDark ? 'Mode terang' : 'Mode gelap';
        btn.querySelector('[data-theme-icon-moon]')?.classList.toggle('hidden', isDark);
        btn.querySelector('[data-theme-icon-sun]')?.classList.toggle('hidden', !isDark);
    });
};

const getThemeToggleOrigin = (toggleEl, clickEvent) => {
    if (
        clickEvent &&
        typeof clickEvent.clientX === 'number' &&
        typeof clickEvent.clientY === 'number' &&
        (clickEvent.clientX !== 0 || clickEvent.clientY !== 0)
    ) {
        return { x: clickEvent.clientX, y: clickEvent.clientY };
    }

    const rect = toggleEl.getBoundingClientRect();
    return {
        x: rect.left + rect.width / 2,
        y: rect.top + rect.height / 2,
    };
};

const buildLiquidSpreadPathKeyframes = (originX, originY, width, height) => {
    const pointCount = 12;
    const endRadius = Math.max(
        1,
        Math.hypot(Math.max(originX, width - originX), Math.max(originY, height - originY)),
    );
    const stages = [
        { p: 0, rRatio: 0, amp: 0 },
        { p: 0.14, rRatio: 0.16, amp: 0.24 },
        { p: 0.34, rRatio: 0.42, amp: 0.22 },
        { p: 0.58, rRatio: 0.72, amp: 0.16 },
        { p: 0.82, rRatio: 1.0, amp: 0.08 },
        { p: 1, rRatio: 1.24, amp: 0 },
    ];
    const fmt = (n) => Number(n.toFixed(1));
    const tension = 1 / 6;

    return stages.map(({ p, rRatio, amp }) => {
        const baseRadius = Math.max(1, endRadius * rRatio);
        const pts = [];

        for (let i = 0; i < pointCount; i += 1) {
            const theta = (Math.PI * 2 * i) / pointCount;
            const organicWave =
                0.46 * Math.sin(3 * theta + 0.5 + p * 1.4) +
                0.34 * Math.cos(5 * theta - 0.9 - p * 0.9) +
                0.2 * Math.sin(2 * theta + 1.1);
            const r = Math.max(1, baseRadius * (1 + amp * organicWave));
            pts.push({
                x: originX + r * Math.cos(theta),
                y: originY + r * Math.sin(theta),
            });
        }

        const segs = [`M ${fmt(pts[0].x)} ${fmt(pts[0].y)}`];
        for (let i = 0; i < pointCount; i += 1) {
            const p0 = pts[(i - 1 + pointCount) % pointCount];
            const p1 = pts[i];
            const p2 = pts[(i + 1) % pointCount];
            const p3 = pts[(i + 2) % pointCount];

            const c1x = p1.x + (p2.x - p0.x) * tension;
            const c1y = p1.y + (p2.y - p0.y) * tension;
            const c2x = p2.x - (p3.x - p1.x) * tension;
            const c2y = p2.y - (p3.y - p1.y) * tension;

            segs.push(
                `C ${fmt(c1x)} ${fmt(c1y)}, ${fmt(c2x)} ${fmt(c2y)}, ${fmt(p2.x)} ${fmt(p2.y)}`,
            );
        }
        segs.push('Z');

        return { clipPath: `path("${segs.join(' ')}")` };
    });
};

let activeCalendarSpreadCleanup = null;

/**
 * Kalender Kegiatan spread layer: expands clip-path: circle(...) (620ms, cubic-bezier(0.16, 1, 0.3, 1))
 * from toggle click coordinates inside the card (#0d0e11 Light <-> color-mix(--admin-red) Dark),
 * then clears will-change and helper classes on transitionend.
 */
export const triggerCalendarThemeSpread = (toggleEl, clickEvent = null, wasDark = false) => {
    const card = document.querySelector('[data-calendar-card]');
    const spreadLayer = card?.querySelector('[data-calendar-spread]');

    if (!(card instanceof HTMLElement) || !(spreadLayer instanceof HTMLElement)) {
        return;
    }

    if (typeof activeCalendarSpreadCleanup === 'function') {
        activeCalendarSpreadCleanup();
        activeCalendarSpreadCleanup = null;
    }

    if (isReducedMotion()) {
        card.classList.remove('is-cal-spreading-init', 'is-cal-spreading');
        spreadLayer.style.willChange = '';
        return;
    }

    const origin =
        toggleEl instanceof HTMLElement
            ? getThemeToggleOrigin(toggleEl, clickEvent)
            : { x: card.getBoundingClientRect().left + card.getBoundingClientRect().width / 2, y: card.getBoundingClientRect().top };
    const cardRect = card.getBoundingClientRect();
    const localX = origin.x - cardRect.left;
    const localY = origin.y - cardRect.top;
    const maxRadius = Math.max(
        1,
        Math.ceil(
            Math.hypot(
                Math.max(Math.abs(localX), Math.abs(cardRect.width - localX)),
                Math.max(Math.abs(localY), Math.abs(cardRect.height - localY)),
            ),
        ),
    );

    card.style.setProperty('--cal-spread-x', `${localX.toFixed(1)}px`);
    card.style.setProperty('--cal-spread-y', `${localY.toFixed(1)}px`);
    card.style.setProperty('--cal-spread-r', `${maxRadius}px`);
    card.style.setProperty(
        '--cal-prev-bg',
        wasDark
            ? 'linear-gradient(155deg, color-mix(in srgb, var(--admin-red) 74%, #000000) 0%, color-mix(in srgb, var(--admin-red) 58%, #000000) 100%)'
            : '#0d0e11',
    );

    card.classList.remove('is-cal-spreading');
    card.classList.add('is-cal-spreading-init');
    spreadLayer.style.willChange = 'clip-path';
    void spreadLayer.offsetWidth;

    card.classList.remove('is-cal-spreading-init');
    card.classList.add('is-cal-spreading');

    let settled = false;
    let fallbackTimer = 0;

    const cleanup = () => {
        if (settled) {
            return;
        }
        settled = true;
        window.clearTimeout(fallbackTimer);
        spreadLayer.removeEventListener('transitionend', handleTransitionEnd);
        card.classList.remove('is-cal-spreading-init', 'is-cal-spreading');
        card.style.removeProperty('--cal-spread-x');
        card.style.removeProperty('--cal-spread-y');
        card.style.removeProperty('--cal-spread-r');
        card.style.removeProperty('--cal-prev-bg');
        spreadLayer.style.willChange = '';
        if (activeCalendarSpreadCleanup === cleanup) {
            activeCalendarSpreadCleanup = null;
        }
    };

    const handleTransitionEnd = (event) => {
        if (event.target === spreadLayer && event.propertyName === 'clip-path') {
            cleanup();
        }
    };

    activeCalendarSpreadCleanup = cleanup;
    spreadLayer.addEventListener('transitionend', handleTransitionEnd);
    fallbackTimer = window.setTimeout(cleanup, calendarSpreadConfig.durationMs + 80);
};

/**
 * Organic Liquid Spread: SVG blob clip-path morph (0.65s, cubic-bezier(0.22, 1, 0.36, 1))
 * expanding from click coordinates using View Transition API, with circle() & instant fallback.
 */
export const runThemeLiquidSpread = (toggleEl, applyThemeFn, clickEvent = null, onReadyFn = null) => {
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
        if (typeof onReadyFn === 'function') {
            onReadyFn();
        }
        return;
    }

    const { x, y } = getThemeToggleOrigin(toggleEl, clickEvent);
    const width = window.innerWidth || document.documentElement.clientWidth || 1280;
    const height = window.innerHeight || document.documentElement.clientHeight || 800;
    const endRadius = Math.hypot(Math.max(x, width - x), Math.max(y, height - y));

    let transition;
    try {
        document.documentElement.dataset.themeTransition = 'wipe';
        transition = document.startViewTransition(() => {
            applyThemeFn();
        });
    } catch {
        delete document.documentElement.dataset.themeTransition;
        applyThemeFn();
        if (typeof onReadyFn === 'function') {
            onReadyFn();
        }
        return;
    }

    transition.ready
        .then(() => {
            if (typeof onReadyFn === 'function') {
                onReadyFn();
            }

            const supportsPath =
                typeof window.CSS?.supports === 'function' &&
                window.CSS.supports('clip-path', 'path("M 0 0 L 1 0 L 1 1 Z")');
            const circleFallback = [
                { clipPath: `circle(0px at ${x}px ${y}px)` },
                { clipPath: `circle(${endRadius}px at ${x}px ${y}px)` },
            ];
            const keyframes = supportsPath
                ? buildLiquidSpreadPathKeyframes(x, y, width, height)
                : circleFallback;

            const animOptions = {
                duration: themeLiquidSpreadConfig.durationMs,
                easing: themeLiquidSpreadConfig.ease,
                pseudoElement: '::view-transition-new(root)',
                fill: 'both',
            };

            try {
                document.documentElement.animate(keyframes, animOptions);
            } catch {
                document.documentElement.animate(circleFallback, animOptions);
            }
        })
        .catch(() => {
            // Fallback already applied inside startViewTransition callback.
        });

    transition.finished
        .catch(() => {
            // Ignore interruption.
        })
        .finally(() => {
            delete document.documentElement.dataset.themeTransition;
        });
};

export const runThemeCircleWipe = runThemeLiquidSpread;

const wireOptionalThemeToggle = () => {
    const applyTheme = (isDark, persist = true) => {
        document.documentElement.classList.toggle('dark', isDark);
        syncThemeToggleButtons(isDark);
        if (persist) {
            try {
                window.localStorage.setItem(THEME_STORAGE_KEY, isDark ? 'dark' : 'light');
            } catch {
                // Ignore storage errors.
            }
        }
    };

    syncThemeToggleButtons(document.documentElement.classList.contains('dark'));

    document.querySelectorAll('[data-theme-toggle]').forEach((btn) => {
        if (!(btn instanceof HTMLElement) || btn.dataset.themeToggleBound === '1') {
            return;
        }
        btn.dataset.themeToggleBound = '1';
        btn.addEventListener('click', (event) => {
            const wasDark = document.documentElement.classList.contains('dark');
            const nextDark = !wasDark;
            runThemeLiquidSpread(
                btn,
                () => applyTheme(nextDark, true),
                event,
                () => triggerCalendarThemeSpread(btn, event, wasDark),
            );
        });
    });

    window.addEventListener('storage', (event) => {
        if (event.key === THEME_STORAGE_KEY) {
            const nextDark = event.newValue === 'dark';
            const wasDark = document.documentElement.classList.contains('dark');
            applyTheme(nextDark, false);
            if (nextDark !== wasDark) {
                triggerCalendarThemeSpread(null, null, wasDark);
            }
        }
    });
};

const SIDEBAR_PILL_DURATION_MS = 360;

/**
 * Shared-element sliding active indicator ([data-sidebar-pill]) for admin sidebar.
 * Moves strictly via transform: translate3d(0, var(--active-y), 0) (360ms, cubic-bezier(0.22, 1, 0.36, 1))
 * with zero scale and never animates the sidebar shell or avatar.
 */
const initAdminSidebarPill = () => {
    const sidebar = document.querySelector('aside[data-admin-sidebar]');
    const nav = sidebar?.querySelector('.admin-sidebar-navigation');
    if (!(sidebar instanceof HTMLElement) || !(nav instanceof HTMLElement)) {
        return;
    }

    const isStaticSidebar = sidebar.dataset.adminSidebarStatic === 'true';

    const getIsCollapsed = () =>
        document.documentElement.dataset.adminSidebarInitiallyCollapsed === 'true' ||
        sidebar.classList.contains('admin-sidebar-collapsed');

    const measureActive = () => {
        const active = nav.querySelector('a[aria-current="page"]');
        if (!(active instanceof HTMLElement)) {
            return null;
        }
        const navRect = nav.getBoundingClientRect();
        const activeRect = active.getBoundingClientRect();
        if (activeRect.height === 0) {
            return null;
        }
        return {
            y: activeRect.top - navRect.top,
            x: activeRect.left - navRect.left,
            w: activeRect.width,
            h: activeRect.height,
        };
    };

    // Always capture active Y on nav click so switching away from static Dashboard still glides smoothly
    nav.addEventListener('click', (event) => {
        const target = event.target instanceof Element ? event.target.closest('a[href]') : null;
        if (
            !(target instanceof HTMLAnchorElement) ||
            event.defaultPrevented ||
            event.button !== 0 ||
            event.metaKey ||
            event.ctrlKey ||
            event.shiftKey ||
            event.altKey ||
            target.target === '_blank'
        ) {
            return;
        }

        try {
            const targetUrl = new URL(target.href, window.location.origin);
            if (
                targetUrl.origin === window.location.origin &&
                targetUrl.pathname === window.location.pathname &&
                targetUrl.search === window.location.search &&
                !targetUrl.hash
            ) {
                event.preventDefault();
                return;
            }
        } catch {
            // Fall through if URL parsing fails.
        }

        const currentRect = measureActive();
        if (!currentRect) {
            return;
        }
        try {
            window.sessionStorage.setItem(
                SIDEBAR_PILL_Y_KEY,
                JSON.stringify({ y: currentRect.y, collapsed: getIsCollapsed() }),
            );
        } catch {
            // Ignore storage errors.
        }
    });

    const pill = nav.querySelector('[data-sidebar-pill]');
    if (!(pill instanceof HTMLElement) || isStaticSidebar) {
        return;
    }

    let settleTimer = 0;
    let activePillAnimation = null;

    const clearMoving = () => {
        window.clearTimeout(settleTimer);
        if (activePillAnimation) {
            try {
                activePillAnimation.cancel();
            } catch {
                // Ignore if detached.
            }
            activePillAnimation = null;
        }
        delete pill.dataset.pillMoving;
    };

    let isGlideScheduled = false;

    const syncSidebarPill = ({ instant = false, fromPrevY = null } = {}) => {
        const rect = measureActive();
        if (!rect) {
            isGlideScheduled = false;
            return;
        }

        const shouldInstant = instant || isStaticSidebar || isReducedMotion();
        clearMoving();

        if (shouldInstant) {
            isGlideScheduled = false;
            pill.dataset.pillInstant = 'true';
            pill.style.setProperty('--pill-x', `${rect.x.toFixed(2)}px`);
            pill.style.setProperty('--pill-w', `${rect.w.toFixed(2)}px`);
            pill.style.setProperty('--pill-h', `${rect.h.toFixed(2)}px`);
            pill.style.setProperty('--active-y', `${rect.y.toFixed(2)}px`);
            nav.dataset.sidebarPillReady = 'true';
            pill.getBoundingClientRect();
            return;
        }

        if (typeof fromPrevY === 'number' && Number.isFinite(fromPrevY) && typeof pill.animate === 'function') {
            isGlideScheduled = false;
            pill.dataset.pillInstant = 'true';
            pill.dataset.pillMoving = 'true';
            pill.style.setProperty('--pill-x', `${rect.x.toFixed(2)}px`);
            pill.style.setProperty('--pill-w', `${rect.w.toFixed(2)}px`);
            pill.style.setProperty('--pill-h', `${rect.h.toFixed(2)}px`);
            pill.style.setProperty('--active-y', `${rect.y.toFixed(2)}px`);
            nav.dataset.sidebarPillReady = 'true';

            const anim = pill.animate(
                [
                    { transform: `translate3d(0, ${fromPrevY.toFixed(2)}px, 0)` },
                    { transform: `translate3d(0, ${rect.y.toFixed(2)}px, 0)` },
                ],
                {
                    duration: SIDEBAR_PILL_DURATION_MS,
                    easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
                    fill: 'both',
                },
            );
            activePillAnimation = anim;

            const finishGlide = () => {
                if (activePillAnimation !== anim) {
                    return;
                }
                pill.style.setProperty('--active-y', `${rect.y.toFixed(2)}px`);
                clearMoving();
                pill.getBoundingClientRect();
                delete pill.dataset.pillInstant;
            };

            anim.onfinish = finishGlide;
            anim.oncancel = () => {
                if (activePillAnimation === anim) {
                    activePillAnimation = null;
                    delete pill.dataset.pillMoving;
                }
            };
            settleTimer = window.setTimeout(finishGlide, SIDEBAR_PILL_DURATION_MS + 120);
            return;
        }

        // Fallback if WAAPI is unavailable: wait a painted frame before CSS transition
        if (typeof fromPrevY === 'number' && Number.isFinite(fromPrevY)) {
            pill.dataset.pillInstant = 'true';
            pill.style.setProperty('--pill-x', `${rect.x.toFixed(2)}px`);
            pill.style.setProperty('--pill-w', `${rect.w.toFixed(2)}px`);
            pill.style.setProperty('--pill-h', `${rect.h.toFixed(2)}px`);
            pill.style.setProperty('--active-y', `${fromPrevY.toFixed(2)}px`);
            nav.dataset.sidebarPillReady = 'true';
            pill.getBoundingClientRect();
        }

        isGlideScheduled = true;

        window.requestAnimationFrame(() => {
            window.requestAnimationFrame(() => {
                isGlideScheduled = false;
                pill.dataset.pillMoving = 'true';
                delete pill.dataset.pillInstant;
                pill.getBoundingClientRect();
                pill.style.setProperty('--active-y', `${rect.y.toFixed(2)}px`);

                const onEnd = (event) => {
                    if (event.target === pill && event.propertyName === 'transform') {
                        pill.removeEventListener('transitionend', onEnd);
                        clearMoving();
                    }
                };
                pill.addEventListener('transitionend', onEnd);
                settleTimer = window.setTimeout(() => {
                    pill.removeEventListener('transitionend', onEnd);
                    clearMoving();
                }, SIDEBAR_PILL_DURATION_MS + 120);
            });
        });
    };

    const pendingPrevY = isStaticSidebar ? null : window.__empiriseSidebarPillPending;
    window.__empiriseSidebarPillPending = null;

    if (typeof pendingPrevY === 'number' && Number.isFinite(pendingPrevY)) {
        syncSidebarPill({ instant: false, fromPrevY: pendingPrevY });
    } else {
        syncSidebarPill({ instant: true });
    }

    window.addEventListener('resize', () => {
        isGlideScheduled = false;
        syncSidebarPill({ instant: true });
    });
    window.addEventListener('pageshow', (event) => {
        if (!event.persisted) {
            return;
        }
        isGlideScheduled = false;
        syncSidebarPill({ instant: true });
    });

    if (typeof ResizeObserver === 'function') {
        let initialObserve = true;
        const resizeObserver = new ResizeObserver(() => {
            if (initialObserve) {
                initialObserve = false;
                return;
            }
            if (isGlideScheduled || pill.dataset.pillMoving === 'true') {
                return;
            }
            syncSidebarPill({ instant: true });
        });
        resizeObserver.observe(nav);
    }

    if (typeof MutationObserver === 'function') {
        let lastCollapsed = getIsCollapsed();
        const classObserver = new MutationObserver(() => {
            const nextCollapsed = getIsCollapsed();
            if (nextCollapsed === lastCollapsed) {
                return;
            }
            lastCollapsed = nextCollapsed;
            isGlideScheduled = false;
            window.requestAnimationFrame(() => syncSidebarPill({ instant: true }));
        });
        classObserver.observe(sidebar, { attributes: true, attributeFilter: ['class'] });
    }
};

export const initDashboardAnimations = () => {
    const isDashboard =
        document.body.classList.contains('admin-layout') ||
        document.body.classList.contains('account-layout');

    if (!isDashboard) {
        return;
    }

    if (document.body.classList.contains('admin-layout')) {
        installNoAnimateGuard(document);
        initAdminSidebarPill();
        window.requestAnimationFrame(() => sanitizeNoAnimateTree(document));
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
            window.requestAnimationFrame(() => runDashboardEntrance({ isPageNavigation: false }));
        });
        return;
    }

    if (isPageNavigation) {
        runDashboardEntrance({ isPageNavigation: true });
        return;
    }

    window.requestAnimationFrame(() => runDashboardEntrance({ isPageNavigation: false }));
};
