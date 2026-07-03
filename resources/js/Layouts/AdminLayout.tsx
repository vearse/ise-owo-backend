import { Head, PropsWithChildren, usePage } from '@inertiajs/react';
import { useState } from 'react';

import FlashBanner from '@/components/admin/FlashBanner';
import Sidebar from '@/components/admin/Sidebar';
import Topbar from '@/components/admin/Topbar';
import { useAdminIdleLogout } from '@/hooks/useAdminIdleLogout';
import type { AppSharedProps } from '@/types/admin';

type Props = PropsWithChildren<{
    title: string;
}>;

export default function AdminLayout({ title, children }: Props) {
    const [sidebarCollapsed, setSidebarCollapsed] = useState(false);
    const page = usePage<AppSharedProps>();
    const session = page.props.adminSession;

    const { showWarning, secondsUntilLogout, extendSession } = useAdminIdleLogout({
        idleMinutes: session?.idle_minutes ?? 30,
        warningMinutes: session?.idle_warning_minutes ?? 2,
    });

    return (
        <>
            <Head title={title} />
            {showWarning && secondsUntilLogout !== null ? (
                <div
                    className="fixed inset-x-0 top-0 z-[100] flex items-center justify-center gap-4 border-b border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950 shadow-md"
                    role="alert"
                >
                    <span>
                        You will be signed out in <strong>{secondsUntilLogout}s</strong> due to inactivity.
                    </span>
                    <button
                        type="button"
                        className="rounded-lg bg-amber-800 px-3 py-1.5 text-xs font-semibold text-white hover:opacity-90"
                        onClick={extendSession}
                    >
                        Stay signed in
                    </button>
                </div>
            ) : null}
            <div className={`flex h-screen overflow-hidden bg-neutral-50 ${showWarning ? 'pt-12' : ''}`}>
                <Sidebar collapsed={sidebarCollapsed} onToggleCollapsed={() => setSidebarCollapsed((c) => !c)} />
                <div className="flex min-w-0 flex-1 flex-col overflow-hidden">
                    <Topbar title={title} collapsed={sidebarCollapsed} onSidebarToggle={() => setSidebarCollapsed((c) => !c)} />
                    <main className="flex-1 overflow-y-auto px-6 pb-6 pt-4">
                        <FlashBanner />
                        {children}
                    </main>
                </div>
            </div>
        </>
    );
}
