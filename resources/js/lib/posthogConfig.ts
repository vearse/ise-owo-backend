const DEFAULT_HOST = 'https://us.i.posthog.com';

function resolveAppEnv(): string {
    return (import.meta.env.VITE_APP_ENV ?? import.meta.env.MODE ?? 'development').trim().toLowerCase();
}

export function resolvePostHogApiKey(): string | null {
    const key = import.meta.env.VITE_POSTHOG_KEY?.trim();
    return key || null;
}

export function resolvePostHogHost(): string {
    const host = import.meta.env.VITE_POSTHOG_HOST?.trim().replace(/\/+$/, '');
    return host || DEFAULT_HOST;
}

/** Analytics only on production builds with a key configured (off on staging/local). */
export function resolvePostHogEnabled(): boolean {
    if (resolveAppEnv() !== 'production') {
        return false;
    }

    return Boolean(resolvePostHogApiKey());
}
