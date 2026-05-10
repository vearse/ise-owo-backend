import type { ReactNode } from 'react';

/**
 * Shared surface for listing filters across admin indexes (sticky-friendly layout).
 */
export default function FilterToolbar({ children }: { children: ReactNode }) {
    return (
        <div className="mb-6 flex flex-col gap-4 rounded-xl border border-neutral-200 bg-white p-4 shadow-sm md:flex-row md:flex-wrap md:items-end">
            {children}
        </div>
    );
}
