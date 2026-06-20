import { router, usePage } from '@inertiajs/react';
import { useCallback, useEffect, useRef, useState } from 'react';

import type { AppSharedProps } from '@/types/admin';

type IdleConfig = {
    idleMinutes: number;
    warningMinutes: number;
};

const ACTIVITY_EVENTS = ['mousedown', 'mousemove', 'keydown', 'scroll', 'touchstart', 'click'] as const;

/**
 * Signs the admin out after a period of inactivity. Resets on user interaction.
 */
export function useAdminIdleLogout(config: IdleConfig) {
    const page = usePage<AppSharedProps>();
    const admin = page.props.auth.admin;
    const [secondsLeft, setSecondsLeft] = useState<number | null>(null);
    const idleTimer = useRef<ReturnType<typeof setTimeout> | null>(null);
    const warnTimer = useRef<ReturnType<typeof setTimeout> | null>(null);
    const tickTimer = useRef<ReturnType<typeof setInterval> | null>(null);
    const logoutAt = useRef<number | null>(null);

    const clearTimers = useCallback(() => {
        if (idleTimer.current) {
            clearTimeout(idleTimer.current);
            idleTimer.current = null;
        }
        if (warnTimer.current) {
            clearTimeout(warnTimer.current);
            warnTimer.current = null;
        }
        if (tickTimer.current) {
            clearInterval(tickTimer.current);
            tickTimer.current = null;
        }
        logoutAt.current = null;
        setSecondsLeft(null);
    }, []);

    const performLogout = useCallback(() => {
        clearTimers();
        router.post('/admin/logout', {}, { preserveState: false, replace: true });
    }, [clearTimers]);

    const scheduleIdleLogout = useCallback(() => {
        if (!admin || config.idleMinutes <= 0) {
            return;
        }

        clearTimers();

        const idleMs = config.idleMinutes * 60 * 1000;
        const warnMs = Math.min(config.warningMinutes * 60 * 1000, idleMs - 1000);
        const warnDelay = idleMs - warnMs;

        idleTimer.current = setTimeout(() => {
            logoutAt.current = Date.now() + warnMs;
            setSecondsLeft(Math.ceil(warnMs / 1000));
            tickTimer.current = setInterval(() => {
                if (logoutAt.current === null) {
                    return;
                }
                const left = Math.max(0, Math.ceil((logoutAt.current - Date.now()) / 1000));
                setSecondsLeft(left);
                if (left <= 0) {
                    performLogout();
                }
            }, 1000);

            warnTimer.current = setTimeout(performLogout, warnMs);
        }, warnDelay);
    }, [admin, config.idleMinutes, config.warningMinutes, clearTimers, performLogout]);

    useEffect(() => {
        if (!admin || config.idleMinutes <= 0) {
            return undefined;
        }

        const onActivity = () => {
            scheduleIdleLogout();
        };

        for (const event of ACTIVITY_EVENTS) {
            window.addEventListener(event, onActivity, { passive: true });
        }

        scheduleIdleLogout();

        return () => {
            for (const event of ACTIVITY_EVENTS) {
                window.removeEventListener(event, onActivity);
            }
            clearTimers();
        };
    }, [admin, config.idleMinutes, scheduleIdleLogout, clearTimers]);

    const dismissWarning = useCallback(() => {
        scheduleIdleLogout();
    }, [scheduleIdleLogout]);

    return {
        secondsUntilLogout: secondsLeft,
        showWarning: secondsLeft !== null && secondsLeft > 0,
        dismissWarning,
        extendSession: dismissWarning,
    };
}
