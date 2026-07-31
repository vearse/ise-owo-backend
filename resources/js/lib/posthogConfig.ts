import type { PostHogSharedConfig } from '@/types/posthog';

const DEFAULT_HOST = 'https://us.i.posthog.com';

let laravelConfig: PostHogSharedConfig | null = null;

/** Called from PostHogPublicTracker with config shared by Laravel on public pages. */
export function configurePostHogFromLaravel(config: PostHogSharedConfig): void {
    laravelConfig = config;
}

export function resolvePostHogApiKey(): string | null {
    return laravelConfig?.api_key ?? null;
}

export function resolvePostHogHost(): string {
    const host = laravelConfig?.host?.trim().replace(/\/+$/, '');
    return host || DEFAULT_HOST;
}

export function resolvePostHogAppEnv(): string {
    return laravelConfig?.app_env?.trim().toLowerCase() ?? 'development';
}

/** Enabled when Laravel shares an active config (public site, non-staging, key set). */
export function resolvePostHogEnabled(): boolean {
    return Boolean(laravelConfig?.enabled && laravelConfig.api_key);
}

export function resolvePostHogSharedConfig(): PostHogSharedConfig | null {
    return laravelConfig;
}
