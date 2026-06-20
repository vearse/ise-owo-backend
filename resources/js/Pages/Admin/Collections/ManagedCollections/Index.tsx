import { router } from '@inertiajs/react';

import FilterToolbar from '@/components/admin/FilterToolbar';
import AdminLayout from '@/Layouts/AdminLayout';

import { BundleTable } from '../UserBundles/Index';

type LaravelPaginator<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

type BundleRow = {
    uuid: string;
    name: string;
    status: string;
    status_label: string;
    event_scheduled_date: string | null;
    event_scheduled_time: string | null;
    customer?: { name?: string | null };
    template?: { name?: string | null };
    tier?: { name?: string | null };
    items_count: number;
    jobs_count: number;
};

type StatusOpt = { value: string; label: string };

export default function Index({
    bundlesPaginator,
    filters,
    statusOptions,
}: {
    bundlesPaginator: LaravelPaginator<BundleRow>;
    filters: { status: string; search: string };
    statusOptions: StatusOpt[];
}) {
    const applyFilters = (patch: Partial<typeof filters>) => {
        router.get('/admin/collections/managed', { ...filters, ...patch }, { preserveScroll: true, replace: true });
    };

    return (
        <AdminLayout title="Ise Owo managed collections">
            <p className="mb-4 text-sm text-neutral-600">
                Collections where the customer asked Ise Owo to manage coordination on their behalf.
            </p>
            <FilterToolbar>
                <div className="flex min-w-[180px] flex-1 flex-col gap-1">
                    <label className="text-xs font-medium uppercase text-neutral-600">Search</label>
                    <input
                        className="rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                        defaultValue={filters.search}
                        placeholder="Name, customer, UUID…"
                        onBlur={(e) => applyFilters({ search: e.target.value })}
                    />
                </div>
                <div className="flex flex-col gap-1">
                    <label className="text-xs font-medium uppercase text-neutral-600">Status</label>
                    <select className="rounded-lg border border-neutral-300 px-3 py-2 text-sm" value={filters.status} onChange={(e) => applyFilters({ status: e.target.value })}>
                        <option value="">All</option>
                        {statusOptions.map((s) => (
                            <option key={s.value} value={s.value}>
                                {s.label}
                            </option>
                        ))}
                    </select>
                </div>
            </FilterToolbar>

            <BundleTable paginator={bundlesPaginator} detailHref={(uuid) => `/admin/collections/managed/${uuid}`} />
        </AdminLayout>
    );
}
