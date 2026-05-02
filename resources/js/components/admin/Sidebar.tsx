import { Link, usePage } from '@inertiajs/react';
import { LogOut } from 'lucide-react';

import type { AppSharedProps } from '@/types/admin';

import RoleBadge from './RoleBadge';
import { adminFooterNav, adminIconProps, adminNavigationSections } from './nav.config';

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

    const can = (p: string | null | undefined) => !p || admin.permissions.includes(p);

    const iconProps = adminIconProps;

    return (
        <aside className="flex h-full w-[264px] shrink-0 flex-col bg-[#0F3D2A] px-3 py-4 text-[rgba(232,245,238,0.92)]">
            <div className="mb-6 flex flex-col gap-3 px-2">
                <div className="flex items-center gap-2">
                    <span className="flex h-9 w-9 items-center justify-center rounded-lg bg-[#1A6B4A] text-xs font-bold text-white">
                        IW
                    </span>
                    <div className="flex flex-col leading-tight">
                        <span className="text-sm font-semibold text-brand-light">Ise Owo</span>
                        <span
                            className="mt-0.5 inline-flex w-fit rounded-full px-2 py-[1px] text-[10px] font-semibold tracking-wide uppercase"
                            style={{ backgroundColor: '#C9A84C', color: '#1c1917' }}
                        >
                            Admin
                        </span>
                    </div>
                </div>
            </div>

            <nav className="flex flex-1 flex-col gap-1 overflow-y-auto text-sm">
                {sections.map((section) => (
                    <div key={section.title} className="mb-2 flex flex-col gap-1">
                        <p className="mt-2 mb-2 px-2 text-[10px] font-semibold tracking-wider uppercase text-white/35 first:mt-0">
                            {section.title}
                        </p>
                        <div className="flex flex-col gap-1">
                            {section.items.map((item) => {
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

                        return can(item.permission ?? null) ? (
                            <Link
                                key={item.href}
                                href={item.href}
                                prefetch={item.href !== '/admin/settings'}
                                className={`flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition hover:bg-white/5`}
                                style={{ color: 'rgba(232,245,238,0.7)' }}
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
