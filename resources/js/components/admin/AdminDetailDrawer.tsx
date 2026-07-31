import { ReactNode, useEffect } from 'react';

type Props = {
    open: boolean;
    title: string;
    eyebrow?: string;
    onClose: () => void;
    children: ReactNode;
    /** Tighter panel (default) — use max-w-md for compact detail */
    widthClassName?: string;
};

/**
 * Right-side detail drawer matching the audit “View full details” panel.
 */
export default function AdminDetailDrawer({
    open,
    title,
    eyebrow = 'Full details',
    onClose,
    children,
    widthClassName = 'max-w-md',
}: Props) {
    useEffect(() => {
        if (!open) {
            return;
        }

        const onKey = (e: KeyboardEvent) => {
            if (e.key === 'Escape') {
                onClose();
            }
        };
        window.addEventListener('keydown', onKey);
        return () => window.removeEventListener('keydown', onKey);
    }, [open, onClose]);

    if (!open) {
        return null;
    }

    return (
        <div className="fixed inset-0 z-[60] flex justify-end bg-black/40" onClick={onClose} role="presentation">
            <div
                className={`h-full w-full ${widthClassName} overflow-y-auto bg-white p-5 shadow-2xl`}
                onClick={(e) => e.stopPropagation()}
                role="dialog"
                aria-modal="true"
                aria-label={title}
            >
                <div className="flex items-start justify-between gap-3">
                    <div className="min-w-0">
                        <p className="text-[11px] font-semibold uppercase tracking-wide text-neutral-500">{eyebrow}</p>
                        <h3 className="mt-1 truncate text-lg font-semibold text-neutral-900">{title}</h3>
                    </div>
                    <button
                        type="button"
                        onClick={onClose}
                        className="shrink-0 rounded border border-neutral-200 px-3 py-1 text-sm font-semibold text-neutral-700 hover:bg-neutral-50"
                    >
                        Close
                    </button>
                </div>
                <div className="mt-4 space-y-3 text-sm text-neutral-700">{children}</div>
            </div>
        </div>
    );
}

export function AdminDetailSection({
    title,
    children,
}: {
    title: string;
    children: ReactNode;
}) {
    return (
        <div className="rounded-lg border border-neutral-100 bg-neutral-50/70 p-3">
            <p className="text-[10px] font-semibold uppercase tracking-wide text-neutral-500">{title}</p>
            <div className="mt-2 text-neutral-800">{children}</div>
        </div>
    );
}

export function AdminDetailJson({ value }: { value: unknown }) {
    if (value === null || value === undefined || value === '') {
        return <span className="text-neutral-500">—</span>;
    }

    if (typeof value === 'object' && !Array.isArray(value) && Object.keys(value as Record<string, unknown>).length === 0) {
        return <span className="text-neutral-500">—</span>;
    }

    if (typeof value === 'string' || typeof value === 'number' || typeof value === 'boolean') {
        return <p className="break-words text-sm font-medium text-neutral-900">{String(value)}</p>;
    }

    return (
        <pre className="max-h-72 overflow-auto whitespace-pre-wrap break-words font-mono text-[11px] text-neutral-800">
            {JSON.stringify(value, null, 2)}
        </pre>
    );
}
