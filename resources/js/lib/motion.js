/**
 * Shared EASE_SILK Zero-Bounce Motion Tokens
 * Single source of truth for easing, durations, and Framer Motion-compatible
 * configuration across admin & account dashboards (Laravel Blade + WAAPI/CSS).
 */

export const EASE_SILK = [0.16, 1, 0.3, 1];
export const EASE_SILK_CSS = 'cubic-bezier(0.16, 1, 0.3, 1)';

export const MOTION_DURATIONS = {
    page: 0.42,
    staggerChildren: 0.055,
    delayChildren: 0.02,
    drawer: 0.36,
    accordion: 0.36,
    sidebarPill: 0.3,
    dropdown: 0.24,
    calendar: 0.24,
    micro: 0.22,
};

export const MOTION_DURATIONS_MS = {
    page: 420,
    staggerChildren: 55,
    delayChildren: 20,
    drawer: 360,
    accordion: 360,
    sidebarPill: 300,
    dropdown: 240,
    calendar: 240,
    micro: 220,
};

export const ADMIN_RAIL_ACTIVE_LAYOUT_ID = 'admin-rail-active';

export const motionConfig = {
    reducedMotion: 'user',
    transition: { type: 'tween', duration: MOTION_DURATIONS.drawer, ease: EASE_SILK },
};

export const sharedPillTransition = {
    layoutId: ADMIN_RAIL_ACTIVE_LAYOUT_ID,
    type: 'tween',
    duration: MOTION_DURATIONS.sidebarPill,
    ease: EASE_SILK,
};

export const pageTransitionVariants = {
    mode: 'enter-only',
    transformOrigin: 'top left',
    initial: { opacity: 0, scale: 0.975 },
    animate: {
        opacity: 1,
        scale: 1,
        transition: { type: 'tween', duration: MOTION_DURATIONS.page, ease: EASE_SILK },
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
        initial: { opacity: 0, scale: 0.975 },
        animate: {
            opacity: 1,
            scale: 1,
            transition: { type: 'tween', duration: MOTION_DURATIONS.page, ease: EASE_SILK },
        },
    },
};

export const panelTransitionVariants = {
    drawer: {
        initial: { opacity: 0, x: 28 },
        animate: { opacity: 1, x: 0 },
        exit: { opacity: 0, x: 24 },
        transition: { type: 'tween', duration: MOTION_DURATIONS.drawer, ease: EASE_SILK },
    },
    accordion: {
        initial: { opacity: 0, height: 0 },
        animate: { opacity: 1, height: 'auto' },
        exit: { opacity: 0, height: 0 },
        transition: { type: 'tween', duration: MOTION_DURATIONS.accordion, ease: EASE_SILK },
    },
    dropdown: {
        transformOrigin: 'top center',
        initial: { opacity: 0, scale: 0.97 },
        animate: { opacity: 1, scale: 1 },
        exit: { opacity: 0, scale: 0.97 },
        transition: { type: 'tween', duration: MOTION_DURATIONS.dropdown, ease: EASE_SILK },
    },
};

export const interactionVariants = {
    cardHover: { y: -4, transition: { type: 'tween', duration: MOTION_DURATIONS.micro, ease: EASE_SILK } },
    sidebarIconHover: { scale: 1.08, transition: { type: 'tween', duration: MOTION_DURATIONS.micro, ease: EASE_SILK } },
    buttonTap: { scale: 0.98, transition: { type: 'tween', duration: 0.12, ease: EASE_SILK } },
    videoThumbHover: { scale: 1.05, transition: { type: 'tween', duration: MOTION_DURATIONS.sidebarPill, ease: EASE_SILK } },
};
