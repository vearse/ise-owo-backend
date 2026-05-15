import { Link, usePage } from '@inertiajs/react';
import { ChevronDown, LogOut } from 'lucide-react';
import { useEffect, useState } from 'react';

import type { AppSharedProps } from '@/types/admin';

import RoleBadge from './RoleBadge';
import {
    adminFooterNav,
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
    sectionTitle,
    item,
    pageUrl,
    iconProps,
}: {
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
                <ChevronDown
                    className={`h-4 w-4 shrink-0 transition-transform ${open ? 'rotate-180' : ''}`}
                    strokeWidth={2}
                />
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

export default function Sidebar() {
    const page = usePage<AppSharedProps>();
    const { auth } = page.props;
    const admin = auth.admin;
    const prefixedUrl = page.url.startsWith('/') ? page.url : `/${page.url}`;

    if (!admin) {
        return null;
    }

    const sections = adminNavigationSections(admin);
    const footer = adminFooterNav();

    const isSuperAdmin = admin.role === 'super_admin';
    const can = (p: string | null | undefined) => !p || isSuperAdmin || admin.permissions.includes(p);

    const iconProps = adminIconProps;

    return (
        <aside className="flex h-full w-[264px] shrink-0 flex-col bg-[#0F3D2A] px-3 py-4 text-[rgba(232,245,238,0.92)]">
            <div className="mb-6 flex flex-col gap-3 px-2">
                <Link href="/admin" className="flex items-center gap-2 rounded-lg outline-none ring-brand-light/40 transition hover:opacity-95 focus-visible:ring-2">
                    <img src="/images/logo.png" alt="Ise Owo" className="h-9 w-auto max-w-[180px] object-contain object-left" />
                    <span
                        className="inline-flex shrink-0 rounded-full px-2 py-[1px] text-[10px] font-semibold tracking-wide uppercase"
                        style={{ backgroundColor: '#C9A84C', color: '#1c1917' }}
                    >
                        Admin
                    </span>
                </Link>
            </div>

            <nav className="flex flex-1 flex-col gap-1 overflow-y-auto text-sm">
                {sections.map((section) => (
                    <div key={section.title} className="mb-2 flex flex-col gap-1">
                        <p className="mt-2 mb-2 px-2 text-[10px] font-semibold tracking-wider uppercase text-white/35 first:mt-0">
                            {section.title}
                        </p>
                        <div className="flex flex-col gap-1">
                            {section.items.map((item) => {
                                if ('type' in item && item.type === 'collapsible') {
                                    return (
                                        <CollapsibleNavGroup
                                            key={`${section.title}-${item.label}`}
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
                                        className={`flex items-center gap-3 rounded-lg px-3 py-2 font-medium transition hover:bg-white/5 ${
                                            active ? 'bg-[#1A6B4A] text-white' : ''
                                        }`}
                                        style={{ color: active ? '#fff' : 'rgba(232,245,238,0.7)' }}
                                    >
                                        <Icon {...iconProps} />
                                        <span className="text-sm">{item.label}</span>
                                    </Link>
                                );
                            })}
                        </div>
                    </div>
                ))}
                <div className="my-6 border-t border-white/10" />
                <div className="flex flex-col gap-1">
                    {footer.map((item) => {
                        const Icon = item.Icon;
                        const active = matchesNavHref(prefixedUrl, item.href);

                        return can(item.permission ?? null) ? (
                            <Link
                                key={item.href}
                                href={item.href}
                                prefetch={item.href !== '/admin/settings'}
                                className={`flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition hover:bg-white/5 ${
                                    active ? 'bg-[#1A6B4A] text-white' : ''
                                }`}
                                style={{ color: active ? '#fff' : 'rgba(232,245,238,0.7)' }}
                            >
                                <Icon {...iconProps} />
                                <span>{item.label}</span>
                            </Link>
                        ) : null;
                    })}
                </div>
            </nav>

            <div className="mt-auto flex flex-col gap-2 border-t border-white/10 pt-4">
                <div className="flex items-start gap-2 px-2">
                    <div className="flex h-9 w-9 items-center justify-center rounded-full bg-white/15 text-[11px] font-bold text-brand-light">
                        {admin.name
                            .split(' ')
                            .map((x) => x[0])
                            .join('')
                            .slice(0, 2)
                            .toUpperCase()}
                    </div>
                    <div className="min-w-0 flex-1">
                        <p className="truncate text-sm font-medium text-brand-light">{admin.name}</p>
                        <div className="mt-1">
                            <RoleBadge role={admin.role} />
                        </div>
                    </div>
                </div>
                <Link
                    href="/admin/logout"
                    method="post"
                    className="flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-brand-light hover:bg-white/5"
                    as="button"
                    type="button"
                    prefetch={false}
                >
                    <LogOut {...iconProps} />
                    Sign out
                </Link>
            </div>
        </aside>
    );
}
