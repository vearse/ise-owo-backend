import type { PageProps } from '@inertiajs/core';

export type AdminRole =
    | 'super_admin'
    | 'operations_admin'
    | 'verification_admin'
    | 'support_admin'
    | 'finance_admin';

export interface AuthAdmin {
    id: number;
    name: string;
    email: string;
    role: string | null;
    permissions: string[];
}

export type AppSharedProps = PageProps & {
    auth: { admin: AuthAdmin | null };
    adminSession?: {
        idle_minutes: number;
        idle_warning_minutes: number;
        dashboard_refresh_seconds: number;
    };
    flash: {
        success?: string | null;
        error?: string | null;
    };
};

export type PanelPageProps<T extends object = object> = T & AppSharedProps;
