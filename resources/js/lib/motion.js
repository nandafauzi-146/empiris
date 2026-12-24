/**
 * Shared Zero-Bounce Editorial Motion Tokens
 * Single source of truth for easing, durations, and Framer Motion-compatible
 * configuration across admin & account dashboards (Laravel Blade + WAAPI/CSS).
 */

export const EASE_EDITORIAL = [0.16, 1, 0.3, 1];
export const EASE_EDITORIAL_CSS = 'cubic-bezier(0.16, 1, 0.3, 1)';
export const EDITORIAL_SCALE_FROM = 0.86;

export const EASE_SILK = EASE_EDITORIAL;
export const EASE_SILK_CSS = EASE_EDITORIAL_CSS;

export const MOTION_DURATIONS = {
    header: 0.52,
    page: 0.52,
    stage: 0.52,
    opacity: 0.36,
    cardStagger: 0.045,
    maxStagger: 0.42,
    rowDelay: 0.045,
    staggerChildren: 0.045,
    delayChildren: 0.02,
    drawer: 0.36,
    accordion: 0.36,
    sidebarPill: 0.3,
    dropdown: 0.24,
    calendar: 0.24,
    micro: 0.18,
};

export const MOTION_DURATIONS_MS = {
    header: 520,
    page: 520,
    stage: 520,
    opacity: 360,
    cardStagger: 45,
    maxStagger: 420,
    rowDelay: 45,
    stageSafetyBuffer: 140,
    staggerChildren: 45,
    delayChildren: 20,
    drawer: 360,
    accordion: 360,
    sidebarPill: 300,
    dropdown: 240,
    calendar: 240,
    micro: 180,
};

export const ADMIN_RAIL_ACTIVE_LAYOUT_ID = 'admin-rail-active';

export const motionConfig = {
    reducedMotion: 'user',
    transition: { type: 'tween', duration: MOTION_DURATIONS.drawer, ease: EASE_EDITORIAL },
};

export const sharedPillTransition = {
    layoutId: ADMIN_RAIL_ACTIVE_LAYOUT_ID,
    type: 'tween',
    duration: MOTION_DURATIONS.sidebarPill,
    ease: EASE_EDITORIAL,
};

export const pageTransitionVariants = {
    mode: 'enter-only',
    transformOrigin: 'top left',
    initial: { opacity: 0, scale: EDITORIAL_SCALE_FROM },
    animate: {
        opacity: 1,
        scale: 1,
        transition: { type: 'tween', duration: MOTION_DURATIONS.page, ease: EASE_EDITORIAL },
    },
};

export const staggeredSectionVariants = {
    container: {
        initial: {},
        animate: {
            transition: {
                staggerChildren: MOTION_DURATIONS.staggerChildren,
                delayChildren: MOTION_DURATIONS.delayChildren,
            },
        },
    },
    item: {
        transformOrigin: 'top left',
        initial: { opacity: 0, scale: EDITORIAL_SCALE_FROM },
        animate: {
            opacity: 1,
            scale: 1,
            transition: { type: 'tween', duration: MOTION_DURATIONS.stage, ease: EASE_EDITORIAL },
        },
    },
};

export const panelTransitionVariants = {
    drawer: {
        initial: { opacity: 0, x: 28 },
        animate: { opacity: 1, x: 0 },
        exit: { opacity: 0, x: 24 },
        transition: { type: 'tween', duration: MOTION_DURATIONS.drawer, ease: EASE_EDITORIAL },
    },
    accordion: {
        initial: { opacity: 0, height: 0 },
        animate: { opacity: 1, height: 'auto' },
        exit: { opacity: 0, height: 0 },
        transition: { type: 'tween', duration: MOTION_DURATIONS.accordion, ease: EASE_EDITORIAL },
    },
    dropdown: {
        transformOrigin: 'top center',
        initial: { opacity: 0, scale: 0.97 },
        animate: { opacity: 1, scale: 1 },
        exit: { opacity: 0, scale: 0.97 },
        transition: { type: 'tween', duration: MOTION_DURATIONS.dropdown, ease: EASE_EDITORIAL },
    },
};

export const interactionVariants = {
    cardHover: { y: -2, transition: { type: 'tween', duration: MOTION_DURATIONS.micro, ease: EASE_EDITORIAL } },
    sidebarIconHover: { scale: 1, transition: { type: 'tween', duration: MOTION_DURATIONS.micro, ease: EASE_EDITORIAL } },
    buttonTap: { scale: 1, transition: { type: 'tween', duration: 0.12, ease: EASE_EDITORIAL } },
    videoThumbHover: { scale: 1.05, transition: { type: 'tween', duration: MOTION_DURATIONS.sidebarPill, ease: EASE_EDITORIAL } },
};
