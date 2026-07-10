import { Link, usePage } from '@inertiajs/react';
import type { PageProps } from '@inertiajs/core';
import { ChevronDown, LogOut, ScrollText, Settings2 } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';

import type { AppSharedProps } from '@/types/admin';

import RoleBadge from './RoleBadge';
import {
    adminIconProps,
    adminNavigationSections,
    type AdminNavCollapsible,
} from './nav.config';

function normalizePath(raw: string): string {
    if (raw === '' || raw === '/') {
        return '/admin';
    }
    return raw.length > 1 && raw.endsWith('/') ? raw.slice(0, -1) : raw;
}

/** Matches Inertia router path + query (`page.url`). */
function matchesNavHref(pageUrl: string, href: string): boolean {
    const rawPath = pageUrl.split('?')[0] ?? pageUrl;
    const currentQsParts = pageUrl.includes('?') ? pageUrl.split('?', 2)[1] : '';
    const currentQs = currentQsParts !== '' ? `?${currentQsParts.split('#')[0] ?? ''}` : '';

    const [hrefPathRaw, hrefQsJoined] = href.split('?', 2);
    const targetQs = href.includes('?') ? `?${(hrefQsJoined ?? '').split('#')[0] ?? ''}` : '';

    const currentPath = normalizePath(rawPath.startsWith('/') ? rawPath : `/${rawPath}`);
    const targetPath = normalizePath(hrefPathRaw.startsWith('/') ? hrefPathRaw : `/${hrefPathRaw}`);

    if (!href.includes('?')) {
        if (targetPath === '/admin/jobs' && currentPath === '/admin/jobs') {
            const qp = pageUrl.includes('?') ? pageUrl.split('?', 2)[1] : '';
            const qs = qp.split('#')[0] ?? qp;
            const params = new URLSearchParams(qs);
            const hasStructured = ['status', 'assignment', 'publication_status'].some((k) => params.has(k));

            return !hasStructured;
        }

        if (targetPath === '/admin') {
            return currentPath === '/admin';
        }

        return currentPath === targetPath || currentPath.startsWith(`${targetPath}/`);
    }

    const currentFull = `${currentPath}${currentQs}`;
    const targetFull = `${targetPath}${targetQs}`;
    return currentFull === targetFull;
}

function CollapsibleNavGroup({
    collapsed,
    sectionTitle,
    item,
    pageUrl,
    iconProps,
}: {
    collapsed: boolean;
    sectionTitle: string;
    item: AdminNavCollapsible;
    pageUrl: string;
    iconProps: typeof adminIconProps;
}) {
    const anyActive = item.children.some((c) => matchesNavHref(pageUrl, c.href));
    const [open, setOpen] = useState(anyActive || item.defaultOpen === true);

    useEffect(() => {
        if (anyActive) {
            setOpen(true);
        }
    }, [anyActive]);

    const HeaderIcon = item.Icon;

    if (collapsed) {
        return (
            <div className="group relative flex justify-center outline-none focus-within:ring-2 focus-within:ring-brand-light/70" tabIndex={-1}>
                <button
                    type="button"
                    className={`flex h-11 w-11 shrink-0 items-center justify-center rounded-xl transition hover:bg-white/5 ${
                        anyActive ? 'bg-[#1A6B4A]/95 text-white' : ''
                    }`}
                    title={item.label}
                    aria-label={item.label}
                    aria-expanded={false}
                >
                    <HeaderIcon {...iconProps} />
                </button>
                <div
                    className="pointer-events-none absolute left-[calc(100%+6px)] top-1/2 z-[200] hidden min-w-[220px] max-w-[calc(100vw-6rem)] -translate-y-1/2 translate-x-px flex-col gap-0.5 rounded-xl border border-white/10 bg-[#0c3827] px-2 py-2 text-[rgba(232,245,238,0.92)] shadow-[0_10px_30px_rgba(0,0,0,0.35)] opacity-0 transition-opacity duration-100 group-hover:pointer-events-auto group-hover:flex group-hover:opacity-100 group-focus-within:pointer-events-auto group-focus-within:flex group-focus-within:opacity-100"
                    tabIndex={-1}
                    role="menu"
                >
                    <p className="px-2 pb-1 pt-0.5 text-[10px] font-semibold tracking-wider text-white/40">{item.label}</p>
                    {item.children.map((child) => {
                        const ChildIcon = child.Icon;
                        const active = matchesNavHref(pageUrl, child.href);

                        return (
                            <Link
                                key={`${sectionTitle}-${child.href}-flyout`}
                                href={child.href}
                                prefetch
                                className={`flex items-center gap-3 rounded-lg px-3 py-2 font-medium transition hover:bg-white/5 ${
                                    active ? 'bg-[#1A6B4A] text-white' : ''
                                }`}
                                style={{ color: active ? '#fff' : 'rgba(232,245,238,0.65)' }}
                            >
                                <ChildIcon {...iconProps} />
                                <span className="text-sm">{child.label}</span>
                            </Link>
                        );
                    })}
                </div>
            </div>
        );
    }

    return (
        <div className="flex flex-col gap-0.5">
            <button
                type="button"
                onClick={() => setOpen((o) => !o)}
                className={`flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left font-medium transition hover:bg-white/5 ${
                    anyActive ? 'bg-[#1A6B4A]/90 text-white' : ''
                }`}
                style={{ color: anyActive ? '#fff' : 'rgba(232,245,238,0.7)' }}
                aria-expanded={open}
            >
                <HeaderIcon {...iconProps} />
                <span className="min-w-0 flex-1 text-sm">{item.label}</span>
                <ChevronDown className={`h-4 w-4 shrink-0 transition-transform ${open ? 'rotate-180' : ''}`} strokeWidth={2} />
            </button>
            {open ? (
                <div className="ml-2 flex flex-col gap-0.5 border-l border-white/15 pl-2">
                    {item.children.map((child) => {
                        const ChildIcon = child.Icon;
                        const active = matchesNavHref(pageUrl, child.href);

                        return (
                            <Link
                                key={`${sectionTitle}-${child.href}`}
                                href={child.href}
                                prefetch
                                className={`flex items-center gap-3 rounded-lg px-3 py-2 font-medium transition hover:bg-white/5 ${
                                    active ? 'bg-[#1A6B4A] text-white' : ''
                                }`}
                                style={{ color: active ? '#fff' : 'rgba(232,245,238,0.65)' }}
                            >
                                <ChildIcon {...iconProps} />
                                <span className="text-sm">{child.label}</span>
                            </Link>
                        );
                    })}
                </div>
            ) : null}
        </div>
    );
}

type SidebarProps = {
    collapsed: boolean;
    onToggleCollapsed: () => void;
};

export default function Sidebar({ collapsed, onToggleCollapsed }: SidebarProps) {
    const page = usePage<AppSharedProps & PageProps>();
    const { auth } = page.props;
    const admin = auth.admin;
    const prefixedUrl = page.url.startsWith('/') ? page.url : `/${page.url}`;

    if (!admin) {
        return null;
    }

    const sections = adminNavigationSections(admin);

    const isSuperAdmin = admin.role === 'super_admin';
    const can = (p: string | null | undefined) => !p || isSuperAdmin || admin.permissions.includes(p);
    const canActivity = can('activity_logs.view');
    const canSettings = can('platform_settings.view');

    const iconProps = adminIconProps;

    return (
        <aside
            className={`flex h-full shrink-0 flex-col overflow-x-visible bg-[#0F3D2A] px-3 py-4 text-[rgba(232,245,238,0.92)] transition-[width,padding] duration-200 ease-out ${
                collapsed ? 'w-[76px]' : 'w-[264px]'
            }`}
        >
            <div className={`mb-4 flex shrink-0 items-center px-2 ${collapsed ? 'flex-col gap-3' : 'flex-col gap-3'}`}>
                <Link
                    href="/admin"
                    prefetch
                    className={`flex items-center rounded-lg outline-none ring-brand-light/40 transition hover:opacity-95 focus-visible:ring-2 ${
                        collapsed ? 'justify-center' : 'gap-2'
                    }`}
                    title={collapsed ? 'Dashboard' : undefined}
                >
                    <img
                        src="/images/logo.png"
                        alt="Ise Owo"
                        className={`object-contain object-left ${collapsed ? 'h-9 w-9 rounded-lg' : 'h-9 w-auto max-w-[180px]'}`}
                    />
                    {!collapsed ? (
                        <span
                            className="inline-flex shrink-0 rounded-full px-2 py-[1px] text-[10px] font-semibold tracking-wide uppercase"
                            style={{ backgroundColor: '#C9A84C', color: '#1c1917' }}
                        >
                            Admin
                        </span>
                    ) : null}
                </Link>
                <button
                    type="button"
                    aria-label={collapsed ? 'Expand navigation' : 'Collapse navigation'}
                    title={collapsed ? 'Expand sidebar' : 'Collapse sidebar'}
                    onClick={onToggleCollapsed}
                    className={`flex rounded-lg px-3 py-1.5 text-[11px] font-semibold text-white/50 transition hover:bg-white/10 hover:text-white ${
                        collapsed ? 'justify-center px-2' : 'w-full justify-center'
                    }`}
                >
                    {collapsed ? '»' : '« Collapse'}
                </button>
            </div>

            <nav className="flex min-h-0 flex-1 flex-col gap-1 overflow-y-auto overflow-x-visible text-sm">
                {sections.map((section) => (
                    <div key={section.title} className={`mb-2 flex flex-col gap-1 ${collapsed ? 'items-stretch' : ''}`}>
                        {!collapsed ? (
                            <p className="mt-2 mb-2 px-2 text-[10px] font-semibold tracking-wider uppercase text-white/35 first:mt-0">
                                {section.title}
                            </p>
                        ) : null}
                        <div className="flex flex-col gap-1">
                            {section.items.map((item) => {
                                if ('type' in item && item.type === 'collapsible') {
                                    return (
                                        <CollapsibleNavGroup
                                            key={`${section.title}-${item.label}`}
                                            collapsed={collapsed}
                                            sectionTitle={section.title}
                                            item={item}
                                            pageUrl={prefixedUrl}
                                            iconProps={iconProps}
                                        />
                                    );
                                }

                                if (!('href' in item)) {
                                    return null;
                                }

                                const Icon = item.Icon;
                                const active = matchesNavHref(prefixedUrl, item.href);

                                return (
                                    <Link
                                        key={`${section.title}-${item.href}`}
                                        href={item.href}
                                        prefetch
                                        title={collapsed ? item.label : undefined}
                                        className={`flex items-center rounded-lg py-2 font-medium transition hover:bg-white/5 ${
                                            active ? 'bg-[#1A6B4A] text-white' : ''
                                        } ${collapsed ? 'justify-center px-0' : 'gap-3 px-3'}`}
                                        style={{ color: active ? '#fff' : 'rgba(232,245,238,0.7)' }}
                                    >
                                        <Icon {...iconProps} />
                                        {!collapsed ? <span className="text-sm">{item.label}</span> : null}
                                    </Link>
                                );
                            })}
                        </div>
                    </div>
                ))}
            </nav>

            <div className="mt-auto flex flex-col gap-2 border-t border-white/10 pt-4">
                <AdminAccountMenu
                    admin={admin}
                    collapsed={collapsed}
                    canSettings={canSettings}
                    iconProps={iconProps}
                />
                {canActivity ? (
                    <Link
                        href="/admin/activity"
                        prefetch
                        title={collapsed ? 'Activity' : undefined}
                        className={`flex items-center rounded-lg text-sm font-medium transition hover:bg-white/5 ${
                            matchesNavHref(prefixedUrl, '/admin/activity')
                                ? 'bg-[#1A6B4A] text-white'
                                : 'text-brand-light'
                        } ${collapsed ? 'justify-center px-0 py-2' : 'gap-3 px-3 py-2'}`}
                    >
                        <ScrollText {...iconProps} />
                        {!collapsed ? <span>Activity</span> : null}
                    </Link>
                ) : null}
            </div>
        </aside>
    );
}

function AdminAccountMenu({
    admin,
    collapsed,
    canSettings,
    iconProps,
}: {
    admin: NonNullable<AppSharedProps['auth']['admin']>;
    collapsed: boolean;
    canSettings: boolean;
    iconProps: typeof adminIconProps;
}) {
    const [open, setOpen] = useState(false);
    const rootRef = useRef<HTMLDivElement>(null);

    useEffect(() => {
        if (!open) {
            return undefined;
        }

        const onPointerDown = (event: MouseEvent) => {
            if (rootRef.current && !rootRef.current.contains(event.target as Node)) {
                setOpen(false);
            }
        };

        document.addEventListener('mousedown', onPointerDown);

        return () => document.removeEventListener('mousedown', onPointerDown);
    }, [open]);

    const initials = admin.name
        .split(' ')
        .map((x) => x[0])
        .join('')
        .slice(0, 2)
        .toUpperCase();

    return (
        <div ref={rootRef} className="relative">
            <button
                type="button"
                onClick={() => setOpen((value) => !value)}
                className={`flex w-full items-start gap-2 rounded-lg px-2 py-2 text-left transition hover:bg-white/5 ${
                    collapsed ? 'flex-col items-center gap-3' : ''
                }`}
                aria-expanded={open}
                aria-haspopup="menu"
            >
                <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white/15 text-[11px] font-bold text-brand-light">
                    {initials}
                </div>
                {!collapsed ? (
                    <div className="min-w-0 flex-1">
                        <p className="truncate text-sm font-medium text-brand-light">{admin.name}</p>
                        <div className="mt-1">
                            <RoleBadge role={admin.role} />
                        </div>
                    </div>
                ) : null}
                {!collapsed ? (
                    <ChevronDown className={`mt-1 h-4 w-4 shrink-0 text-white/50 transition ${open ? 'rotate-180' : ''}`} />
                ) : null}
            </button>

            {open ? (
                <div
                    role="menu"
                    className={`absolute z-50 flex min-w-[180px] flex-col gap-1 rounded-xl border border-white/10 bg-[#0c3827] p-2 shadow-[0_10px_30px_rgba(0,0,0,0.35)] ${
                        collapsed ? 'bottom-full left-1/2 mb-2 -translate-x-1/2' : 'bottom-full left-0 right-0 mb-2'
                    }`}
                >
                    {canSettings ? (
                        <Link
                            href="/admin/settings"
                            prefetch={false}
                            role="menuitem"
                            className="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-brand-light transition hover:bg-white/5"
                            onClick={() => setOpen(false)}
                        >
                            <Settings2 {...iconProps} />
                            Settings
                        </Link>
                    ) : null}
                    <Link
                        href="/admin/logout"
                        method="post"
                        as="button"
                        type="button"
                        prefetch={false}
                        role="menuitem"
                        className="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-left text-sm font-medium text-brand-light transition hover:bg-white/5"
                        onClick={() => setOpen(false)}
                    >
                        <LogOut {...iconProps} />
                        Sign out
                    </Link>
                </div>
            ) : null}
        </div>
    );
}
