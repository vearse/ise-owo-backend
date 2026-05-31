import type { ReactNode } from 'react';

type Props = {
    open: boolean;
    title: string;
    children: ReactNode;
    confirmLabel?: string;
    cancelLabel?: string;
    confirmClassName?: string;
    processing?: boolean;
    /** Use a higher z-index when stacking above another modal (e.g. z-[60]). */
    overlayClassName?: string;
    onConfirm: () => void;
    onCancel: () => void;
};

export default function ConfirmDialog({
    open,
    title,
    children,
    confirmLabel = 'Confirm',
    cancelLabel = 'Cancel',
    confirmClassName = 'rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white hover:opacity-90 disabled:opacity-40',
    processing = false,
    overlayClassName = 'z-50',
    onConfirm,
    onCancel,
}: Props) {
    if (!open) {
        return null;
    }

    return (
        <div
            className={`fixed inset-0 flex items-end justify-center bg-black/40 p-4 sm:items-center ${overlayClassName}`}
            role="dialog"
            aria-modal="true"
            aria-labelledby="confirm-dialog-title"
        >
            <div className="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h3 id="confirm-dialog-title" className="text-lg font-semibold text-neutral-900">
                    {title}
                </h3>
                <div className="mt-2 text-sm text-neutral-600">{children}</div>
                <div className="mt-6 flex justify-end gap-2">
                    <button
                        type="button"
                        className="rounded-lg border border-neutral-300 px-4 py-2 text-sm font-semibold text-neutral-800 hover:bg-neutral-50"
                        onClick={onCancel}
                        disabled={processing}
                    >
                        {cancelLabel}
                    </button>
                    <button type="button" className={confirmClassName} onClick={onConfirm} disabled={processing}>
                        {confirmLabel}
                    </button>
                </div>
            </div>
        </div>
    );
}
