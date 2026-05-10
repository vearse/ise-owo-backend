import { Head, PropsWithChildren } from '@inertiajs/react';

import FlashBanner from '@/components/admin/FlashBanner';
import Sidebar from '@/components/admin/Sidebar';
import Topbar from '@/components/admin/Topbar';

type Props = PropsWithChildren<{
    title: string;
}>;

export default function AdminLayout({ title, children }: Props) {
    return (
        <>
            <Head title={title} />
            <div className="flex min-h-screen bg-neutral-50">
                <Sidebar />
                <div className="flex min-w-0 flex-1 flex-col">
                    <Topbar title={title} />
                    <main className="flex-1 px-6 pb-6 pt-4">
                        <FlashBanner />
                        {children}
                    </main>
                </div>
            </div>
        </>
    );
}
