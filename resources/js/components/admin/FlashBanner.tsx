import { usePage } from '@inertiajs/react';

import type { AppSharedProps } from '@/types/admin';

export default function FlashBanner() {
    const { flash } = usePage<AppSharedProps>().props;

    const success = flash?.success ?? null;
    const error = flash?.error ?? null;

    if (success) {
        return (
            <div className="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
                {success}
            </div>
        );
    }

    if (error) {
        return (
            <div className="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">{error}</div>
        );
    }

    return null;
}
