import { Head, PropsWithChildren } from '@inertiajs/react';
import { useState } from 'react';

import FlashBanner from '@/components/admin/FlashBanner';
import Sidebar from '@/components/admin/Sidebar';
import Topbar from '@/components/admin/Topbar';

type Props = PropsWithChildren<{
    title: string;
}>;

export default function AdminLayout({ title, children }: Props) {
    const [sidebarCollapsed, setSidebarCollapsed] = useState(false);

    return (
        <>
            <Head title={title} />
            <div className="flex min-h-screen bg-neutral-50">
                <Sidebar collapsed={sidebarCollapsed} onToggleCollapsed={() => setSidebarCollapsed((c) => !c)} />
                <div className="flex min-w-0 flex-1 flex-col">
                    <Topbar title={title} collapsed={sidebarCollapsed} onSidebarToggle={() => setSidebarCollapsed((c) => !c)} />
                    <main className="flex-1 px-6 pb-6 pt-4">
                        <FlashBanner />
                        {children}
                    </main>
                </div>
            </div>
        </>
    );
}
