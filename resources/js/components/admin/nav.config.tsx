import type { LucideIcon } from 'lucide-react';
import {
    Banknote,
    BarChart3,
    Briefcase,
    CalendarCheck,
    CreditCard,
    Headphones,
    LayoutDashboard,
    Layers,
    Layers2,
    ListChecks,
    Route,
    ScrollText,
    Settings2,
    ShieldCheck,
    Sparkles,
    UserCog,
    Users,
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
};

export type AdminNavSection = {
    title: string;
    items: AdminNavLeaf[];
};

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
            ],
        },
        {
            title: 'Marketplace',
            items: [
                { label: 'Users', href: '/admin/users', Icon: Users, permission: 'users.view' },
                { label: 'Artisans', href: '/admin/artisans', Icon: Briefcase, permission: 'artisans.view' },
                {
                    label: 'Verification',
                    href: '/admin/verification',
                    Icon: ShieldCheck,
                    permission: 'artisans.verify',
                },
            ],
        },
        {
            title: 'Job management',
            items: [
                { label: 'All jobs', href: '/admin/jobs', Icon: CalendarCheck, permission: 'jobs.view' },
                { label: 'Pending', href: '/admin/jobs?status=pending', Icon: ListChecks, permission: 'jobs.view' },
                {
                    label: 'Active',
                    href: '/admin/jobs?status=active',
                    Icon: Sparkles,
                    permission: 'jobs.view',
                },
                {
                    label: 'Completed',
                    href: '/admin/jobs?status=completed',
                    Icon: ListChecks,
                    permission: 'jobs.view',
                },
                { label: 'Unassigned', href: '/admin/jobs?assignment=unassigned', Icon: Layers2, permission: 'jobs.view' },
                { label: 'Dispatch', href: '/admin/dispatch', Icon: Route, permission: 'jobs.dispatch' },
            ],
        },
        {
            title: 'Services',
            items: [
                {
                    label: 'Categories',
                    href: '/admin/service-categories',
                    Icon: Layers,
                    permission: 'services.categories.view',
                },
                {
                    label: 'Services',
                    href: '/admin/services',
                    Icon: Layers2,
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
                    Icon: Sparkles,
                    permission: 'support.suggestions.view',
                },
            ],
        },
        {
            title: 'Platform',
            items: [
                { label: 'Reports', href: '/admin/reports', Icon: BarChart3, permission: 'reports.view' },
                {
                    label: 'Admin accounts',
                    href: '/admin/admins',
                    Icon: UserCog,
                    permission: '__super_admin__',
                },
            ],
        },
    ];

    const filterLeaf = (item: AdminNavLeaf): boolean => {
        if (item.permission === '__super_admin__') {
            return isSuper;
        }

        return item.permission === null || item.permission === undefined || admin.permissions.includes(item.permission);
    };

    const out: AdminNavSection[] = [];

    for (const section of sections) {
        const items = section.items.filter(filterLeaf);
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
