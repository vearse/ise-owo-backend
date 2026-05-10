import { Link, router } from '@inertiajs/react';

import AdminLayout from '@/Layouts/AdminLayout';
import FilterToolbar from '@/components/admin/FilterToolbar';
import StatusBadge from '@/components/admin/StatusBadge';
import { useAdminCan } from '@/hooks/useAdminCan';

type LaravelPaginator<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

type DisputeRow = {
    uuid: string;
    status?: string | { value?: string } | null;
    title: string | null;
    category: string | null;
    created_at: string | null;
    job: {
        id: number;
        uuid: string | null;
        title: string | null;
        status?: string | { value?: string } | null;
    } | null;
};

function rawStatus(raw: unknown): string {
    if (raw && typeof raw === 'object' && 'value' in raw) {
        return String((raw as { value?: unknown }).value ?? '');
    }

    return String(raw ?? '');
}

export default function Index({
    disputesPaginator,
    filters,
    statusLabels,
}: {
    disputesPaginator: LaravelPaginator<DisputeRow>;
    filters: { status?: string; per_page?: number };
    statusLabels: Record<string, string>;
}) {
    const canJobs = useAdminCan('jobs.view');
    const applyFilters = (status: string) => {
        const q: Record<string, string | number> = {};

        if (status) q.status = status;

        router.get('/admin/disputes', q, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    return (
        <AdminLayout title="Disputes">
            <div className="mb-4 flex items-center gap-3 text-sm">
                {canJobs ? (
                    <Link href="/admin/jobs" className="font-semibold text-brand underline">
                        ← Jobs
                    </Link>
                ) : null}
            </div>

            <FilterToolbar>
                <div className="flex flex-col gap-1">
                    <label className="text-xs font-medium uppercase text-neutral-600">Status</label>
                    <select
                        className="rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                        value={filters.status ?? ''}
                        onChange={(e) => applyFilters(e.target.value)}
                    >
                        <option value="">Any</option>
                        {Object.entries(statusLabels).map(([val, lab]) => (
                            <option key={val} value={val}>
                                {lab}
                            </option>
                        ))}
                    </select>
                </div>
            </FilterToolbar>

            <div className="overflow-auto rounded-xl border border-neutral-200 bg-white shadow-sm">
                <table className="min-w-full divide-y text-sm">
                    <thead className="bg-neutral-50 text-left text-[11px] font-semibold uppercase tracking-wide text-neutral-600">
                        <tr>
                            <th className="px-4 py-3">Dispute</th>
                            <th className="px-4 py-3">Job</th>
                            <th className="px-4 py-3">Created</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {disputesPaginator.data.map((row) => (
                            <tr key={row.uuid} className="hover:bg-neutral-50/60">
                                <td className="px-4 py-3">
                                    <Link href={`/admin/disputes/${row.uuid}`} className="font-semibold text-brand hover:underline">
                                        {row.title ?? row.uuid.slice(0, 8)}
                                    </Link>
                                    <div className="mt-1">
                                        <StatusBadge raw={rawStatus(row.status)} />
                                    </div>
                                    {row.category ? <p className="mt-1 text-[11px] text-neutral-500">{row.category}</p> : null}
                                </td>
                                <td className="px-4 py-3 text-xs">
                                    {row.job ? (
                                        <>
                                            {canJobs ? (
                                                <Link href={`/admin/jobs/${row.job?.id ?? ''}`} prefetch className="font-medium hover:underline">
                                                    {row.job.title ?? row.job.uuid}
                                                </Link>
                                            ) : (
                                                <span className="font-medium text-neutral-800">{row.job.title ?? row.job.uuid}</span>
                                            )}
                                            <div className="mt-1 text-neutral-500">Job status: {rawStatus(row.job.status)}</div>
                                        </>
                                    ) : (
                                        '—'
                                    )}
                                </td>
                                <td className="whitespace-nowrap px-4 py-3 text-xs text-neutral-700">
                                    {row.created_at ? new Date(row.created_at).toLocaleString() : '—'}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>

            <div className="mt-4 flex items-center justify-between text-xs text-neutral-600">
                <span>
                    Page {disputesPaginator.current_page}/{disputesPaginator.last_page} ({disputesPaginator.total})
                </span>
                <div className="flex gap-2">
                    <button
                        type="button"
                        disabled={!disputesPaginator.prev_page_url}
                        className="rounded border px-3 py-1 disabled:opacity-40"
                        onClick={() =>
                            disputesPaginator.prev_page_url && router.get(disputesPaginator.prev_page_url!, {}, { preserveScroll: true })
                        }
                    >
                        Previous
                    </button>
                    <button
                        type="button"
                        disabled={!disputesPaginator.next_page_url}
                        className="rounded border px-3 py-1 disabled:opacity-40"
                        onClick={() =>
                            disputesPaginator.next_page_url && router.get(disputesPaginator.next_page_url!, {}, { preserveScroll: true })
                        }
                    >
                        Next
                    </button>
                </div>
            </div>
        </AdminLayout>
    );
}
