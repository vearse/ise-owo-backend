import type { LucideIcon } from 'lucide-react';
import {
    BadgeAlert,
    Banknote,
    BarChart3,
    Briefcase,
    CalendarCheck,
    CalendarDays,
    CircleCheck,
    Clock,
    CreditCard,
    Flag,
    FolderTree,
    Globe2,
    Headphones,
    LayoutDashboard,
    Layers2,
    Layers3,
    ListChecks,
    MapPin,
    MessageSquare,
    Package,
    Repeat,
    Route,
    ScrollText,
    Settings2,
    ShieldCheck,
    Sparkles,
    UserCog,
    Users,
    Wrench,
    XCircle,
    Award,
} from 'lucide-react';

export const adminIconProps = {
    strokeWidth: 1.8,
    className: 'h-5 w-5 shrink-0',
};

export type AdminNavLeaf = {
    label: string;
    href: string;
    Icon: LucideIcon;
    permission?: string | null;
    /** Visible if the admin has any of these permissions (OR). */
    permissionsAny?: string[];
};

export type AdminNavCollapsible = {
    type: 'collapsible';
    label: string;
    Icon: LucideIcon;
    defaultOpen?: boolean;
    children: AdminNavLeaf[];
};

export type AdminNavItem = AdminNavLeaf | AdminNavCollapsible;

export type AdminNavSection = {
    title: string;
    items: AdminNavItem[];
};

function filterLeaf(
    item: AdminNavLeaf,
    admin: { permissions: string[]; role: string | null },
    isSuper: boolean,
): boolean {
    if (item.permission === '__super_admin__') {
        return isSuper;
    }

    if (isSuper) {
        return true;
    }

    if (item.permissionsAny?.length) {
        return item.permissionsAny.some((p) => admin.permissions.includes(p));
    }

    return item.permission === null || item.permission === undefined || admin.permissions.includes(item.permission);
}

function filterItem(
    item: AdminNavItem,
    admin: { permissions: string[]; role: string | null },
    isSuper: boolean,
): AdminNavItem | null {
    if ('type' in item && item.type === 'collapsible') {
        const children = item.children.filter((c) => filterLeaf(c, admin, isSuper));
        if (children.length === 0) {
            return null;
        }

        return { ...item, children };
    }

    if ('href' in item) {
        return filterLeaf(item, admin, isSuper) ? item : null;
    }

    return null;
}

export function adminNavigationSections(admin: {
    permissions: string[];
    role: string | null;
}): AdminNavSection[] {
    const isSuper = admin.role === 'super_admin';

    const sections: AdminNavSection[] = [
        {
            title: 'Overview',
            items: [
                {
                    label: 'Dashboard',
                    href: '/admin',
                    Icon: LayoutDashboard,
                    permission: null,
                },
                {
                    label: 'Daily review',
                    href: '/admin/daily-review',
                    Icon: CalendarDays,
                    permissionsAny: ['jobs.view', 'users.view'],
                },
                { label: 'SOS alerts', href: '/admin/sos', Icon: BadgeAlert, permission: 'jobs.view' },
            ],
        },
        {
            title: 'Marketplace',
            items: [
                { label: 'Users', href: '/admin/users', Icon: Users, permission: 'users.view' },
                { label: 'Artisans', href: '/admin/artisans', Icon: Briefcase, permission: 'artisans.view' },
                {
                    type: 'collapsible',
                    label: 'Verification',
                    Icon: ShieldCheck,
                    defaultOpen: true,
                    children: [
                        {
                            label: 'Artisan',
                            href: '/admin/verification',
                            Icon: ShieldCheck,
                            permission: 'artisans.verify',
                        },
                        {
                            label: 'Certifications',
                            href: '/admin/verification/certifications',
                            Icon: Award,
                            permissionsAny: ['artisans.verify', 'artisans.certificates'],
                        },
                        {
                            label: 'Address verification',
                            href: '/admin/verification/addresses',
                            Icon: MapPin,
                            permissionsAny: ['identity.address_verify', 'artisans.verify'],
                        },
                    ],
                },
            ],
        },
        {
            title: 'Job management',
            items: [
                { label: 'All jobs', href: '/admin/jobs', Icon: CalendarCheck, permission: 'jobs.view' },

                {
                    label: 'Active',
                    href: '/admin/jobs?status=active',
                    Icon: Sparkles,
                    permission: 'jobs.view',
                },
                {
                    label: 'Completed',
                    href: '/admin/jobs?status=completed',
                    Icon: CircleCheck,
                    permission: 'jobs.view',
                },

                { label: 'Cancelled', href: '/admin/jobs?status=cancelled', Icon: XCircle, permission: 'jobs.view' },

                {
                    type: 'collapsible',
                    label: 'Pending & Dispatching',
                    Icon: Clock,
                    children: [
                        {
                            label: 'Pending + dispatching',
                            href: '/admin/jobs?status=pending',
                            Icon: Clock,
                            permission: 'jobs.view',
                        },
                        { label: 'Unassigned', href: '/admin/jobs?assignment=unassigned', Icon: Layers2, permission: 'jobs.view' },
                        { label: 'Dispatch desk', href: '/admin/dispatch', Icon: Route, permission: 'jobs.dispatch' },
                    ],
                },
                {
                    type: 'collapsible',
                    label: 'Disputes',
                    Icon: ListChecks,
                    children: [
                        { label: 'Disputed jobs', href: '/admin/jobs?status=disputed', Icon: BadgeAlert, permission: 'jobs.view' },
                        { label: 'Disputes', href: '/admin/disputes', Icon: ListChecks, permission: 'jobs.view' },
                        { label: 'Reported issues', href: '/admin/reported-issues', Icon: Flag, permission: 'jobs.view' },
                    ],
                },
            ],
        },
        {
            title: 'Collection',
            items: [
                {
                    label: 'Recurring bookings',
                    href: '/admin/collections/recurring-bookings',
                    Icon: Repeat,
                    permissionsAny: ['collections.view', 'jobs.view'],
                },
                {
                    label: 'User bundles',
                    href: '/admin/collections/user-bundles',
                    Icon: Package,
                    permissionsAny: ['collections.view', 'jobs.view'],
                },
                {
                    label: 'Ise Owo managed',
                    href: '/admin/collections/managed',
                    Icon: Layers3,
                    permissionsAny: ['collections.view', 'jobs.view'],
                },
            ],
        },
        {
            title: 'Catalog',
            items: [
                {
                    label: 'Catalog',
                    href: '/admin/catalog',
                    Icon: FolderTree,
                    permissionsAny: ['services.view', 'services.categories.view'],
                },
                {
                    label: 'Ise Owo bundles',
                    href: '/admin/catalog/ise-owo-bundles',
                    Icon: Package,
                    permission: 'services.view',
                },
                {
                    label: 'Tools',
                    href: '/admin/tools',
                    Icon: Wrench,
                    permission: 'services.view',
                },
            ],
        },
        {
            title: 'Reports',
            items: [
                {
                    label: 'CSV exports',
                    href: '/admin/reports',
                    Icon: BarChart3,
                    permission: 'reports.view',
                },
                {
                    label: 'Marketplace coverage',
                    href: '/admin/marketplace-coverage',
                    Icon: Globe2,
                    permission: 'services.view',
                },
            ],
        },
        {
            title: 'Finance',
            items: [
                { label: 'Payments', href: '/admin/payments', Icon: CreditCard, permission: 'payments.view' },
                { label: 'Payouts', href: '/admin/payments/payouts', Icon: Banknote, permission: 'payments.view' },
            ],
        },
        {
            title: 'Support',
            items: [
                {
                    label: 'Tickets',
                    href: '/admin/support/tickets',
                    Icon: Headphones,
                    permission: 'support.tickets.view',
                },
                {
                    label: 'Suggestions',
                    href: '/admin/support/suggestions',
                    Icon: MessageSquare,
                    permission: 'support.suggestions.view',
                },
            ],
        },
        {
            title: 'Platform',
            items: [
                {
                    label: 'Admin accounts',
                    href: '/admin/admins',
                    Icon: UserCog,
                    permission: '__super_admin__',
                },
            ],
        },
    ];

    const out: AdminNavSection[] = [];

    for (const section of sections) {
        const items = section.items.map((i) => filterItem(i, admin, isSuper)).filter(Boolean) as AdminNavItem[];
        if (items.length > 0) {
            out.push({ title: section.title, items });
        }
    }

    return out;
}

export type AdminFooterNavLeaf = Omit<AdminNavLeaf, 'permission'> & {
    permission?: string | null;
};

export function adminFooterNav(): AdminFooterNavLeaf[] {
    return [
        { label: 'Activity log', href: '/admin/activity', Icon: ScrollText, permission: 'activity_logs.view' },
        {
            label: 'Settings',
            href: '/admin/settings',
            Icon: Settings2,
            permission: 'platform_settings.view',
        },
    ];
}
