import { usePage } from '@inertiajs/react';

import type { AppSharedProps } from '@/types/admin';

export function useAdminCan(permission: string): boolean {
    const page = usePage<AppSharedProps>();
    const perms = page.props.auth.admin?.permissions;
    if (!perms) return false;

    return perms.includes(permission);
}

export function useIsSuperRole(): boolean {
    const page = usePage<AppSharedProps>();
    return page.props.auth.admin?.role === 'super_admin';
}
