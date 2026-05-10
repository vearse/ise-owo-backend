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

type TicketRow = {
    uuid: string;
    category?: string | null;
    subject: string | null;
    status?: string;
    updated_at?: string | null;
    user?: { name?: string | null };
};

export default function Index({
    ticketsPaginator,
    filters,
}: {
    ticketsPaginator: LaravelPaginator<TicketRow>;
    filters: { status: string };
}) {
    const applyFilters = (status: string) => {
        router.get(
            '/admin/support/tickets',
            { status: status || undefined },
            { preserveScroll: true, replace: true },
        );
    };

    return (
        <AdminLayout title="Support tickets">
            <FilterToolbar>
                <div className="flex flex-col gap-1">
                    <label className="text-xs font-medium uppercase text-neutral-600">Status filter</label>
                    <select
                        className="rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                        value={(filters.status as string) ?? ''}
                        onChange={(e) => applyFilters(e.target.value)}
                    >
                        <option value="">All</option>
                        <option value="open">Open</option>
                        <option value="in_progress">In progress</option>
                        <option value="resolved">Resolved</option>
                        <option value="closed">Closed</option>
                    </select>
                </div>
            </FilterToolbar>

            <div className="overflow-auto rounded-xl border border-neutral-200 bg-white shadow-sm">
                <table className="min-w-full divide-y divide-neutral-100 text-sm">
                    <thead className="sticky top-0 bg-neutral-50 text-left text-[11px] font-semibold uppercase tracking-wide text-neutral-600">
                        <tr>
                            <th className="px-4 py-3">Subject</th>
                            <th className="px-4 py-3">User</th>
                            <th className="px-4 py-3">Status</th>
                            <th className="px-4 py-3 text-right"></th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-neutral-100">
                        {ticketsPaginator.data.map((row) => (
                            <tr key={row.uuid} className="hover:bg-neutral-50/70">
                                <td className="max-w-[320px] px-4 py-3">
                                    <p className="line-clamp-2 font-semibold text-neutral-900">{row.subject}</p>
                                    <p className="text-[11px] capitalize text-neutral-500">{row.category}</p>
                                </td>
                                <td className="px-4 py-3 text-xs">{row.user?.name ?? '—'}</td>
                                <td className="px-4 py-3">
                                    <StatusBadge raw={row.status} />
                                </td>
                                <td className="whitespace-nowrap px-4 py-3 text-right">
                                    <Link
                                        prefetch
                                        href={`/admin/support/tickets/${row.uuid}`}
                                        className="text-xs font-semibold text-brand hover:underline"
                                    >
                                        View
                                    </Link>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>

            <div className="mt-4 flex items-center justify-between text-xs text-neutral-600">
                <span>
                    Page {ticketsPaginator.current_page}/{ticketsPaginator.last_page} ({ticketsPaginator.total})
                </span>
                <div className="flex gap-2">
                    <button
                        type="button"
                        disabled={!ticketsPaginator.prev_page_url}
                        className="rounded border bg-white px-3 py-1 disabled:opacity-40"
                        onClick={() =>
                            ticketsPaginator.prev_page_url &&
                            router.get(ticketsPaginator.prev_page_url!, {}, { preserveScroll: true })
                        }
                    >
                        Previous
                    </button>
                    <button
                        type="button"
                        disabled={!ticketsPaginator.next_page_url}
                        className="rounded border bg-white px-3 py-1 disabled:opacity-40"
                        onClick={() =>
                            ticketsPaginator.next_page_url &&
                            router.get(ticketsPaginator.next_page_url!, {}, { preserveScroll: true })
                        }
                    >
                        Next
                    </button>
                </div>
            </div>
        </AdminLayout>
    );
}
