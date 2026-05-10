import { usePage } from '@inertiajs/react';

import type { AppSharedProps } from '@/types/admin';

export function useAdminCan(permission: string): boolean {
    const page = usePage<AppSharedProps>();
    const admin = page.props.auth.admin;
    if (admin?.role === 'super_admin') {
        return true;
    }
    const perms = admin?.permissions;
    if (!perms) return false;

    return perms.includes(permission);
}

/** True if the signed-in admin has any of the listed permissions (SPA nav / gated UI). */
export function useAdminCanAny(permissions: string[]): boolean {
    const page = usePage<AppSharedProps>();
    const admin = page.props.auth.admin;
    if (admin?.role === 'super_admin') {
        return true;
    }
    const perms = admin?.permissions;
    if (!perms || permissions.length === 0) return false;

    return permissions.some((p) => perms.includes(p));
}

export function useIsSuperRole(): boolean {
    const page = usePage<AppSharedProps>();
    return page.props.auth.admin?.role === 'super_admin';
}
