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

type ReportRow = {
    id: number;
    created_at: string | null;
    category: string | null;
    description: string;
    resolution: string | null;
    user: { id: number; name: string; phone?: string | null } | null;
    job: { id: number; uuid: string; title: string | null; status: string } | null;
};

type Filters = Record<string, string | number | null | undefined>;

export default function Index({
    reportsPaginator,
    filters,
}: {
    reportsPaginator: LaravelPaginator<ReportRow>;
    filters: Filters;
}) {
    const applyFilters = (patch: Filters) => {
        const merged = { ...filters, ...patch };
        const trimmed: Record<string, string | number> = {};
        for (const [key, raw] of Object.entries(merged)) {
            if (raw === '' || raw === null || typeof raw === 'undefined') {
                continue;
            }
            trimmed[key] = raw as never;
        }
        router.get('/admin/reported-issues', trimmed, { preserveScroll: true, replace: true });
    };

    const preview = (text: string, max = 160) =>
        text.length <= max ? text : `${text.slice(0, max).trim()}…`;

    return (
        <AdminLayout title="Reported issues">
            <p className="mb-6 text-sm text-neutral-600">
                Customer-submitted reports from{' '}
                <span className="font-semibold text-neutral-800">Report an issue</span> on job detail. Formal disputes
                stay on <Link className="font-semibold text-brand underline" href="/admin/disputes">Disputes</Link>.
            </p>

            <form onSubmit={(e) => e.preventDefault()}>
                <FilterToolbar>
                    <div className="flex min-w-[200px] flex-1 flex-col gap-1">
                        <label className="text-xs font-medium uppercase text-neutral-600">Search</label>
                        <input
                            defaultValue={(filters.search as string) ?? ''}
                            className="rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                            placeholder="Description, category, customer, job…"
                            onBlur={(e) => applyFilters({ ...filters, search: e.target.value })}
                        />
                    </div>
                </FilterToolbar>
            </form>

            <div className="overflow-auto rounded-xl border border-neutral-200 bg-white shadow-sm">
                <table className="min-w-full divide-y text-sm">
                    <thead className="bg-neutral-50 text-left text-[11px] font-semibold uppercase tracking-wide text-neutral-600">
                        <tr>
                            <th className="px-4 py-3">Reported</th>
                            <th className="px-4 py-3">Customer</th>
                            <th className="px-4 py-3">Job</th>
                            <th className="px-4 py-3">Category</th>
                            <th className="px-4 py-3">Description</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-neutral-100">
                        {reportsPaginator.data.length === 0 ? (
                            <tr>
                                <td colSpan={5} className="px-4 py-10 text-center text-sm text-neutral-600">
                                    No issue reports yet.
                                </td>
                            </tr>
                        ) : (
                            reportsPaginator.data.map((row) => (
                                <tr key={row.id} className="hover:bg-neutral-50">
                                    <td className="whitespace-nowrap px-4 py-3 text-xs text-neutral-600">
                                        {row.created_at ? new Date(row.created_at).toLocaleString() : '—'}
                                    </td>
                                    <td className="max-w-[200px] px-4 py-3 align-top">
                                        {row.user ? (
                                            <>
                                                <Link
                                                    href={`/admin/users/${row.user.id}`}
                                                    prefetch
                                                    className="font-semibold text-brand hover:underline"
                                                >
                                                    {row.user.name}
                                                </Link>
                                                <p className="truncate text-xs text-neutral-600">{row.user.phone ?? ''}</p>
                                            </>
                                        ) : (
                                            '—'
                                        )}
                                    </td>
                                    <td className="max-w-[220px] px-4 py-3 align-top">
                                        {row.job ? (
                                            <>
                                                <Link
                                                    href={`/admin/jobs/${row.job.id}`}
                                                    prefetch
                                                    className="font-semibold text-brand hover:underline"
                                                >
                                                    {row.job.title ?? `#${row.job.id}`}
                                                </Link>
                                                <div className="mt-1">
                                                    <StatusBadge raw={row.job.status} />
                                                </div>
                                            </>
                                        ) : (
                                            '—'
                                        )}
                                    </td>
                                    <td className="max-w-[140px] px-4 py-3 align-top text-neutral-800">
                                        {row.category?.trim() || '—'}
                                    </td>
                                    <td className="max-w-md px-4 py-3 align-top text-neutral-700">
                                        <p className="whitespace-pre-wrap text-sm leading-relaxed">{preview(row.description)}</p>
                                        {row.resolution?.trim() ? (
                                            <p className="mt-2 border-t border-neutral-100 pt-2 text-xs text-neutral-500">
                                                Resolution hint: {row.resolution}
                                            </p>
                                        ) : null}
                                    </td>
                                </tr>
                            ))
                        )}
                    </tbody>
                </table>
            </div>

            <PaginatorControls paginator={reportsPaginator} />
        </AdminLayout>
    );
}

function PaginatorControls<T>({ paginator }: { paginator: LaravelPaginator<T> }) {
    return (
        <div className="mt-4 flex items-center justify-between text-xs text-neutral-600">
            <span>
                Page {paginator.current_page}/{paginator.last_page} ({paginator.total} total)
            </span>
            <div className="flex gap-2">
                <button
                    type="button"
                    className="rounded border bg-white px-3 py-1 disabled:opacity-40"
                    disabled={!paginator.prev_page_url}
                    onClick={() => paginator.prev_page_url && router.get(paginator.prev_page_url!, {}, { preserveScroll: true })}
                >
                    Previous
                </button>
                <button
                    type="button"
                    className="rounded border bg-white px-3 py-1 disabled:opacity-40"
                    disabled={!paginator.next_page_url}
                    onClick={() => paginator.next_page_url && router.get(paginator.next_page_url!, {}, { preserveScroll: true })}
                >
                    Next
                </button>
            </div>
        </div>
    );
}
