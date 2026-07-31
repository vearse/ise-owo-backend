/** PostHog config shared by Laravel on public Inertia pages only. */
export type PostHogSharedConfig = {
    enabled: boolean;
    api_key: string | null;
    host: string;
    app_env: string;
};
