import { Link, router } from '@inertiajs/react';

import FilterToolbar from '@/components/admin/FilterToolbar';
import StatusBadge from '@/components/admin/StatusBadge';
import AdminLayout from '@/Layouts/AdminLayout';

type LaravelPaginator<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

type PlanRow = {
    uuid: string;
    status: string;
    status_label: string;
    frequency: string;
    agreed_price: string;
    next_occurrence_date: string | null;
    customer?: { name?: string | null };
    service?: { name?: string | null };
    preferred_artisan?: { name?: string | null };
    original_job?: { id: number; title?: string | null } | null;
    created_at?: string | null;
};

type StatusOpt = { value: string; label: string };

export default function Index({
    plansPaginator,
    filters,
    statusOptions,
}: {
    plansPaginator: LaravelPaginator<PlanRow>;
    filters: { status: string; search: string };
    statusOptions: StatusOpt[];
}) {
    const applyFilters = (patch: Partial<typeof filters>) => {
        router.get(
            '/admin/collections/recurring-bookings',
            { ...filters, ...patch },
            { preserveScroll: true, replace: true },
        );
    };

    return (
        <AdminLayout title="Recurring bookings">
            <FilterToolbar>
                <div className="flex min-w-[180px] flex-1 flex-col gap-1">
                    <label className="text-xs font-medium uppercase text-neutral-600">Search</label>
                    <input
                        className="rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                        defaultValue={filters.search}
                        placeholder="Customer, service, UUID…"
                        onBlur={(e) => applyFilters({ search: e.target.value })}
                    />
                </div>
                <div className="flex flex-col gap-1">
                    <label className="text-xs font-medium uppercase text-neutral-600">Status</label>
                    <select
                        className="rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                        value={filters.status}
                        onChange={(e) => applyFilters({ status: e.target.value })}
                    >
                        <option value="">All</option>
                        {statusOptions.map((s) => (
                            <option key={s.value} value={s.value}>
                                {s.label}
                            </option>
                        ))}
                    </select>
                </div>
            </FilterToolbar>

            <div className="overflow-auto rounded-xl border border-neutral-200 bg-white shadow-sm">
                <table className="min-w-full divide-y divide-neutral-100 text-sm">
                    <thead className="sticky top-0 bg-neutral-50 text-left text-[11px] font-semibold uppercase tracking-wide text-neutral-600">
                        <tr>
                            <th className="px-4 py-3">Customer · service</th>
                            <th className="px-4 py-3">Frequency</th>
                            <th className="px-4 py-3">Price</th>
                            <th className="px-4 py-3">Next visit</th>
                            <th className="px-4 py-3">Status</th>
                            <th className="px-4 py-3 text-right"></th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-neutral-100">
                        {plansPaginator.data.map((row) => (
                            <tr key={row.uuid} className="hover:bg-neutral-50/70">
                                <td className="px-4 py-3">
                                    <p className="font-semibold text-neutral-900">{row.customer?.name ?? '—'}</p>
                                    <p className="text-xs text-neutral-600">{row.service?.name ?? '—'}</p>
                                    {row.original_job ? (
                                        <p className="mt-1 text-[11px] text-neutral-500">From job #{row.original_job.id}</p>
                                    ) : null}
                                </td>
                                <td className="px-4 py-3 text-xs capitalize text-neutral-700">{row.frequency.replace(/_/g, ' ')}</td>
                                <td className="px-4 py-3 text-xs text-neutral-800">₦{Number(row.agreed_price).toLocaleString()}</td>
                                <td className="px-4 py-3 text-xs text-neutral-700">{row.next_occurrence_date ?? '—'}</td>
                                <td className="px-4 py-3">
                                    <StatusBadge raw={row.status} />
                                </td>
                                <td className="whitespace-nowrap px-4 py-3 text-right">
                                    <Link href={`/admin/collections/recurring-bookings/${row.uuid}`} className="text-xs font-semibold text-brand hover:underline">
                                        View
                                    </Link>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>

            <Pagination paginator={plansPaginator} />
        </AdminLayout>
    );
}

function Pagination({ paginator }: { paginator: LaravelPaginator<unknown> }) {
    return (
        <div className="mt-4 flex items-center justify-between text-xs text-neutral-600">
            <span>
                Page {paginator.current_page}/{paginator.last_page} ({paginator.total})
            </span>
            <div className="flex gap-2">
                <button
                    type="button"
                    className="rounded border bg-white px-3 py-1 disabled:opacity-40"
                    disabled={!paginator.prev_page_url}
                    onClick={() => paginator.prev_page_url && router.get(paginator.prev_page_url, {}, { preserveScroll: true })}
                >
                    Previous
                </button>
                <button
                    type="button"
                    className="rounded border bg-white px-3 py-1 disabled:opacity-40"
                    disabled={!paginator.next_page_url}
                    onClick={() => paginator.next_page_url && router.get(paginator.next_page_url, {}, { preserveScroll: true })}
                >
                    Next
                </button>
            </div>
        </div>
    );
}
