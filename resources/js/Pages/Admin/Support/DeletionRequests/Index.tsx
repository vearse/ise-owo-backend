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

type DeletionRow = {
    id: number;
    phone: string;
    email?: string | null;
    reason_label: string;
    status: string;
    created_at?: string | null;
    user?: { id: number; name?: string | null; phone?: string | null } | null;
};

export default function Index({
    requestsPaginator,
    filters,
}: {
    requestsPaginator: LaravelPaginator<DeletionRow>;
    filters: { status: string };
}) {
    const applyFilters = (status: string) => {
        router.get(
            '/admin/support/deletion-requests',
            { status: status || undefined },
            { preserveScroll: true, replace: true },
        );
    };

    return (
        <AdminLayout title="Deletion Requests">
            <FilterToolbar>
                <div className="flex flex-col gap-1">
                    <label className="text-xs font-medium uppercase text-neutral-600">Status filter</label>
                    <select
                        className="rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                        value={filters.status ?? ''}
                        onChange={(e) => applyFilters(e.target.value)}
                    >
                        <option value="">All</option>
                        <option value="pending">Pending</option>
                        <option value="processed">Processed</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
            </FilterToolbar>

            <div className="overflow-auto rounded-xl border border-neutral-200 bg-white shadow-sm">
                <table className="min-w-full divide-y divide-neutral-100 text-sm">
                    <thead className="sticky top-0 bg-neutral-50 text-left text-[11px] font-semibold uppercase tracking-wide text-neutral-600">
                        <tr>
                            <th className="px-4 py-3">Phone</th>
                            <th className="px-4 py-3">User</th>
                            <th className="px-4 py-3">Reason</th>
                            <th className="px-4 py-3">Status</th>
                            <th className="px-4 py-3">Requested</th>
                            <th className="px-4 py-3 text-right"></th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-neutral-100">
                        {requestsPaginator.data.map((row) => (
                            <tr key={row.id} className="hover:bg-neutral-50/70">
                                <td className="px-4 py-3 font-medium text-neutral-900">{row.phone}</td>
                                <td className="px-4 py-3 text-xs">{row.user?.name ?? '—'}</td>
                                <td className="px-4 py-3 text-xs text-neutral-700">{row.reason_label}</td>
                                <td className="px-4 py-3">
                                    <StatusBadge raw={row.status} />
                                </td>
                                <td className="whitespace-nowrap px-4 py-3 text-xs text-neutral-500">
                                    {row.created_at ? new Date(row.created_at).toLocaleString() : '—'}
                                </td>
                                <td className="whitespace-nowrap px-4 py-3 text-right">
                                    <Link
                                        prefetch
                                        href={`/admin/support/deletion-requests/${row.id}`}
                                        className="text-xs font-semibold text-brand hover:underline"
                                    >
                                        View
                                    </Link>
                                </td>
                            </tr>
                        ))}
                        {requestsPaginator.data.length === 0 ? (
                            <tr>
                                <td colSpan={6} className="px-4 py-10 text-center text-sm text-neutral-500">
                                    No deletion requests found.
                                </td>
                            </tr>
                        ) : null}
                    </tbody>
                </table>
            </div>

            <div className="mt-4 flex items-center justify-between text-xs text-neutral-600">
                <span>
                    Page {requestsPaginator.current_page}/{requestsPaginator.last_page} ({requestsPaginator.total})
                </span>
                <div className="flex gap-2">
                    <button
                        type="button"
                        disabled={!requestsPaginator.prev_page_url}
                        className="rounded-lg border border-neutral-300 px-3 py-1.5 disabled:opacity-40"
                        onClick={() =>
                            requestsPaginator.prev_page_url && router.get(requestsPaginator.prev_page_url)
                        }
                    >
                        Previous
                    </button>
                    <button
                        type="button"
                        disabled={!requestsPaginator.next_page_url}
                        className="rounded-lg border border-neutral-300 px-3 py-1.5 disabled:opacity-40"
                        onClick={() =>
                            requestsPaginator.next_page_url && router.get(requestsPaginator.next_page_url)
                        }
                    >
                        Next
                    </button>
                </div>
            </div>
        </AdminLayout>
    );
}
