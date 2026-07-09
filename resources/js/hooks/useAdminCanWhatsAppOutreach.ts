import { usePage } from '@inertiajs/react';

import type { AppSharedProps } from '@/types/admin';

const OUTREACH_ROLES = new Set(['super_admin', 'verification_admin', 'support_admin']);

export function useAdminCanWhatsAppOutreach(): boolean {
    const page = usePage<AppSharedProps>();
    const role = page.props.auth.admin?.role;

    return role != null && OUTREACH_ROLES.has(role);
}
