import { router } from '@inertiajs/react';
import posthog from 'posthog-js';

import {
    resolvePostHogApiKey,
    resolvePostHogEnabled,
    resolvePostHogHost,
} from '@/lib/posthogConfig';

let initialized = false;
let listenersRegistered = false;

/** Public marketing Inertia pages only — admin and error screens are excluded. */
export function isPublicInertiaPage(component?: string | null): boolean {
    if (!component) {
        return false;
    }

    return !component.startsWith('Admin/') && component !== 'Errors/Unauthorized';
}

function capturePageView(page?: { url?: string; component?: string }): void {
    if (!isPublicInertiaPage(page?.component)) {
        return;
    }

    try {
        posthog.capture('$pageview', {
            $current_url: window.location.href,
            inertia_component: page?.component,
            path: page?.url ?? window.location.pathname,
        });
    } catch {
        // Analytics must never break the marketing site.
    }
}

export function registerPostHogNavigationListeners(): void {
    if (listenersRegistered || typeof window === 'undefined') {
        return;
    }

    listenersRegistered = true;

    router.on('navigate', (page) => {
        if (!isPublicInertiaPage(page.component)) {
            return;
        }

        if (!resolvePostHogEnabled() || !initialized) {
            return;
        }

        capturePageView({ url: page.url, component: page.component });
    });
}

export function initPostHogWeb(): typeof posthog | null {
    if (typeof window === 'undefined') {
        return null;
    }

    if (!resolvePostHogEnabled()) {
        return null;
    }

    const apiKey = resolvePostHogApiKey();
    if (!apiKey) {
        return null;
    }

    if (!initialized) {
        try {
            posthog.init(apiKey, {
                api_host: resolvePostHogHost(),
                capture_pageview: false,
                capture_pageleave: true,
                persistence: 'localStorage+cookie',
            });
            initialized = true;
            capturePageView();
        } catch {
            return null;
        }
    }

    return posthog;
}

export function captureWebAnalyticsEvent(
    event: string,
    props?: Record<string, string | number | boolean | null | undefined>,
): void {
    if (!resolvePostHogEnabled() || !initialized) {
        return;
    }

    try {
        const cleaned = props
            ? Object.fromEntries(
                  Object.entries(props).filter(([, value]) => value !== undefined && value !== null),
              )
            : undefined;

        posthog.capture(event, cleaned);
    } catch {
        // Analytics must never break the marketing site.
    }
}
