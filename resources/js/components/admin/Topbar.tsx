import { PanelLeftClose, PanelRightOpen } from 'lucide-react';

export default function Topbar({
    title,
    collapsed,
    onSidebarToggle,
}: {
    title: string;
    collapsed: boolean;
    onSidebarToggle: () => void;
}) {
    return (
        <header className="flex h-14 items-center border-b border-neutral-200 bg-white px-6">
            <button
                type="button"
                aria-label={collapsed ? 'Expand sidebar' : 'Collapse sidebar'}
                title={collapsed ? 'Expand sidebar' : 'Collapse sidebar'}
                onClick={onSidebarToggle}
                className="-ml-1 mr-3 inline-flex shrink-0 items-center justify-center rounded-lg p-2 text-neutral-600 transition hover:bg-neutral-100"
            >
                {collapsed ? <PanelRightOpen className="h-5 w-5" strokeWidth={2} /> : <PanelLeftClose className="h-5 w-5" strokeWidth={2} />}
            </button>
            <h1 className="min-w-0 flex-1 truncate text-lg font-semibold tracking-tight text-neutral-900">{title}</h1>
        </header>
    );
}
