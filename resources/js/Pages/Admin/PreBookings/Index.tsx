import { Link, router } from '@inertiajs/react';
import { type FormEvent } from 'react';

import FilterToolbar from '@/components/admin/FilterToolbar';
import StatusBadge from '@/components/admin/StatusBadge';
import AdminLayout from '@/Layouts/AdminLayout';

type Row = {
    id: number;
    uuid: string;
    status: string;
    customer_name: string;
    artisan_name: string;
    service_name: string;
    customer_area: string | null;
    customer_exchange_count: number;
    artisan_reply_count: number;
    created_at: string | null;
    expires_at: string | null;
    converted_job_id: number | null;
};

type Paginator = {
    data: Row[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

type Filters = Record<string, string>;

export default function Index({
    inquiriesPaginator,
    filters,
}: {
    inquiriesPaginator: Paginator;
    filters: Filters;
}) {
    const submitFilters = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const fd = new FormData(event.currentTarget);
        const trimmed: Record<string, string> = {};
        fd.forEach((value, key) => {
            if (typeof value === 'string' && value.trim() !== '') {
                trimmed[key] = value;
            }
        });
        router.get('/admin/pre-bookings', trimmed, { preserveScroll: true, replace: true });
    };

    return (
        <AdminLayout title="Pre-bookings">
            <p className="mb-6 max-w-3xl text-sm text-neutral-700">
                Customer–artisan chat inquiries before a job is published. Filter by date to match daily review drill-downs.
            </p>

            <form onSubmit={submitFilters}>
                <FilterToolbar>
                    <div className="flex min-w-[180px] flex-1 flex-col gap-1">
                        <label className="text-xs font-medium uppercase text-neutral-600" htmlFor="pre-search">
                            Search
                        </label>
                        <input
                            id="pre-search"
                            name="search"
                            defaultValue={filters.search ?? ''}
                            placeholder="Customer, artisan, UUID…"
                            className="rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                        />
                    </div>
                    <div className="flex flex-col gap-1">
                        <label className="text-xs font-medium uppercase text-neutral-600" htmlFor="pre-status">
                            Status
                        </label>
                        <select
                            id="pre-status"
                            name="status"
                            defaultValue={filters.status ?? ''}
                            className="rounded-lg border border-neutral-300 px-3 py-2 text-sm capitalize"
                        >
                            <option value="">Any</option>
                            <option value="active">Active</option>
                            <option value="exhausted">Exhausted</option>
                            <option value="expired">Expired</option>
                            <option value="converted">Converted</option>
                            <option value="closed">Closed</option>
                        </select>
                    </div>
                    <div className="flex flex-col gap-1">
                        <label className="text-xs font-medium uppercase text-neutral-600" htmlFor="pre-from">
                            From
                        </label>
                        <input
                            id="pre-from"
                            name="date_from"
                            type="date"
                            defaultValue={filters.date_from ?? ''}
                            className="rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                        />
                    </div>
                    <div className="flex flex-col gap-1">
                        <label className="text-xs font-medium uppercase text-neutral-600" htmlFor="pre-to">
                            To
                        </label>
                        <input
                            id="pre-to"
                            name="date_to"
                            type="date"
                            defaultValue={filters.date_to ?? ''}
                            className="rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                        />
                    </div>
                    <button
                        type="submit"
                        className="rounded-lg bg-brand px-4 py-2 text-sm font-medium text-white hover:opacity-95"
                    >
                        Apply filters
                    </button>
                </FilterToolbar>
            </form>

            <div className="overflow-auto rounded-xl border border-neutral-200 bg-white shadow-sm">
                <table className="min-w-full divide-y text-sm">
                    <thead className="bg-neutral-50 text-left text-[11px] font-semibold uppercase tracking-wide text-neutral-600">
                        <tr>
                            <th className="px-4 py-3">Started</th>
                            <th className="px-4 py-3">Customer</th>
                            <th className="px-4 py-3">Artisan</th>
                            <th className="px-4 py-3">Service</th>
                            <th className="px-4 py-3">Status</th>
                            <th className="px-4 py-3">Exchanges</th>
                            <th className="px-4 py-3">Converted job</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-neutral-100">
                        {inquiriesPaginator.data.map((row) => (
                            <tr key={row.id} className="hover:bg-neutral-50">
                                <td className="whitespace-nowrap px-4 py-3 text-xs text-neutral-700">
                                    {row.created_at ? new Date(row.created_at).toLocaleString() : '—'}
                                </td>
                                <td className="px-4 py-3 text-sm text-neutral-900">{row.customer_name}</td>
                                <td className="px-4 py-3 text-sm text-neutral-900">{row.artisan_name}</td>
                                <td className="px-4 py-3 text-sm text-neutral-700">
                                    {row.service_name}
                                    {row.customer_area ? (
                                        <span className="mt-1 block text-xs text-neutral-500">{row.customer_area}</span>
                                    ) : null}
                                </td>
                                <td className="px-4 py-3">
                                    <StatusBadge raw={row.status} />
                                </td>
                                <td className="px-4 py-3 text-xs text-neutral-700">
                                    C {row.customer_exchange_count} · A {row.artisan_reply_count}
                                </td>
                                <td className="px-4 py-3 text-xs">
                                    {row.converted_job_id ? (
                                        <Link href={`/admin/jobs/${row.converted_job_id}`} className="font-semibold text-brand hover:underline">
                                            Job #{row.converted_job_id}
                                        </Link>
                                    ) : (
                                        '—'
                                    )}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>

            <div className="mt-4 flex items-center justify-between text-xs text-neutral-600">
                <span>
                    Page {inquiriesPaginator.current_page}/{inquiriesPaginator.last_page} ({inquiriesPaginator.total} total)
                </span>
                <div className="flex gap-2">
                    <button
                        type="button"
                        className="rounded border bg-white px-3 py-1 disabled:opacity-40"
                        disabled={!inquiriesPaginator.prev_page_url}
                        onClick={() =>
                            inquiriesPaginator.prev_page_url &&
                            router.get(inquiriesPaginator.prev_page_url!, {}, { preserveScroll: true })
                        }
                    >
                        Previous
                    </button>
                    <button
                        type="button"
                        className="rounded border bg-white px-3 py-1 disabled:opacity-40"
                        disabled={!inquiriesPaginator.next_page_url}
                        onClick={() =>
                            inquiriesPaginator.next_page_url &&
                            router.get(inquiriesPaginator.next_page_url!, {}, { preserveScroll: true })
                        }
                    >
                        Next
                    </button>
                </div>
            </div>
        </AdminLayout>
    );
}
