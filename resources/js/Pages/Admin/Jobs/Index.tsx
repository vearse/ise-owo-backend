import { Link, router } from '@inertiajs/react';

import EntityAvatar from '@/components/admin/EntityAvatar';
import FilterToolbar from '@/components/admin/FilterToolbar';
import StatusBadge from '@/components/admin/StatusBadge';
import AdminLayout from '@/Layouts/AdminLayout';
import { useAdminCan } from '@/hooks/useAdminCan';

type LaravelPaginator<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

type JobRow = {
    id: number;
    uuid?: string;
    avatar_url?: string | null;
    primary_label?: string | null;
    secondary_line?: string | null;
    customer?: { name?: string };
    artisan?: { name?: string | null };
    service?: { name?: string };
    status?: string;
    publication_status?: string;
};

type Category = { id: number; name: string };

type Filters = Record<string, string | number | null | undefined>;

export default function Index({
    jobsPaginator,
    filters,
    serviceCategories,
}: {
    jobsPaginator: LaravelPaginator<JobRow>;
    filters: Filters;
    serviceCategories: Category[];
}) {
    const canDispatch = useAdminCan('jobs.dispatch');

    const applyFilters = (patch: Filters) => {
        const merged = { ...filters, ...patch };
        const trimmed: Record<string, string | number> = {};
        for (const [key, raw] of Object.entries(merged)) {
            if (raw === '' || raw === null || typeof raw === 'undefined') {
                continue;
            }
            trimmed[key] = raw as never;
        }
        router.get('/admin/jobs', trimmed, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    return (
        <AdminLayout title="Jobs">
            <FilterToolbar>
                <div className="flex min-w-[180px] flex-1 flex-col gap-1">
                    <label className="text-xs font-medium uppercase text-neutral-600">Search</label>
                    <input
                        className="rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                        defaultValue={(filters.search as string) ?? ''}
                        placeholder="Title, UUID, customer…"
                        name="search"
                        onBlur={(e) =>
                            applyFilters({
                                ...filters,
                                search: e.target.value,
                            })
                        }
                    />
                </div>
                <div className="flex flex-col gap-1">
                    <label className="text-xs font-medium uppercase text-neutral-600">Status</label>
                    <select
                        className="rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                        value={(filters.status as string) ?? ''}
                        onChange={(e) =>
                            applyFilters({
                                ...filters,
                                status: e.target.value,
                            })
                        }
                    >
                        <option value="">Any</option>
                        <option value="pending">Pending (+ dispatch)</option>
                        <option value="active">Active (accepted → progress)</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                        <option value="disputed">Disputed</option>
                        <option value="dispatching">Dispatching only</option>
                        <option value="accepted">Accepted</option>
                    </select>
                </div>
                <div className="flex flex-col gap-1">
                    <label className="text-xs font-medium uppercase text-neutral-600">Assignment</label>
                    <select
                        className="rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                        value={(filters.assignment as string) ?? ''}
                        onChange={(e) =>
                            applyFilters({
                                ...filters,
                                assignment: e.target.value,
                            })
                        }
                    >
                        <option value="">Any</option>
                        <option value="assigned">Assigned</option>
                        <option value="unassigned">Unassigned</option>
                    </select>
                </div>
                <div className="flex flex-col gap-1">
                    <label className="text-xs font-medium uppercase text-neutral-600">Publication</label>
                    <select
                        className="rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                        value={(filters.publication_status as string) ?? ''}
                        onChange={(e) =>
                            applyFilters({
                                ...filters,
                                publication_status: e.target.value,
                            })
                        }
                    >
                        <option value="">Any</option>
                        <option value="published">Published</option>
                        <option value="draft">Draft</option>
                    </select>
                </div>
                <div className="flex flex-col gap-1">
                    <label className="text-xs font-medium uppercase text-neutral-600">Category</label>
                    <select
                        className="min-w-[160px] rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                        value={(filters.service_category_id as string) ?? ''}
                        onChange={(e) =>
                            applyFilters({
                                ...filters,
                                service_category_id: e.target.value,
                            })
                        }
                    >
                        <option value="">Any</option>
                        {serviceCategories.map((c) => (
                            <option key={c.id} value={String(c.id)}>
                                {c.name}
                            </option>
                        ))}
                    </select>
                </div>
            </FilterToolbar>

            <div className="overflow-auto rounded-xl border border-neutral-200 bg-white shadow-sm">
                <table className="min-w-full divide-y divide-neutral-100 text-sm">
                    <thead className="sticky top-0 bg-neutral-50 text-left text-[11px] font-semibold uppercase tracking-wide text-neutral-600">
                        <tr>
                            <th className="px-4 py-3">Job</th>
                            <th className="px-4 py-3">Status</th>
                            <th className="px-4 py-3 text-right">{canDispatch ? 'Actions' : ''}</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {jobsPaginator.data.map((row) => (
                            <tr key={row.id} className="hover:bg-neutral-50/70">
                                <td className="max-w-[360px] px-4 py-3">
                                    <div className="flex items-start gap-3">
                                        <EntityAvatar
                                            url={row.avatar_url ?? null}
                                            fallback={row.primary_label ?? `J${row.id}`}
                                            sizeClassName="h-9 w-9"
                                        />
                                        <div className="min-w-0">
                                            <Link href={`/admin/jobs/${row.id}`} className="font-semibold text-brand hover:underline">
                                                {row.primary_label ?? `#${row.id}`}
                                            </Link>
                                            <p className="truncate text-xs text-neutral-600">{row.secondary_line}</p>
                                            <p className="mt-1 text-[11px] text-neutral-500">
                                                Artisan: {(row.artisan?.name ?? '—') as string}
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td className="align-top whitespace-nowrap px-4 py-3">
                                    <StatusBadge raw={row.status} />
                                    <div className="mt-2 text-[10px] capitalize text-neutral-500">pub: {row.publication_status ?? '—'}</div>
                                </td>
                                <td className="align-top px-4 py-3 text-right text-xs font-semibold">
                                    {canDispatch ? (
                                        <Link href={`/admin/dispatch`} prefetch className="text-brand hover:underline">
                                            Dispatch desk
                                        </Link>
                                    ) : (
                                        ''
                                    )}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>

            <div className="mt-4 flex items-center justify-between text-xs text-neutral-600">
                <span>
                    Page {jobsPaginator.current_page}/{jobsPaginator.last_page} ({jobsPaginator.total} rows)
                </span>
                <div className="flex gap-2">
                    <button
                        type="button"
                        className="rounded border px-3 py-1 disabled:opacity-40"
                        disabled={!jobsPaginator.prev_page_url}
                        onClick={() => jobsPaginator.prev_page_url && router.get(jobsPaginator.prev_page_url!, {}, { preserveScroll: true })}
                    >
                        Previous
                    </button>
                    <button
                        type="button"
                        className="rounded border px-3 py-1 disabled:opacity-40"
                        disabled={!jobsPaginator.next_page_url}
                        onClick={() => jobsPaginator.next_page_url && router.get(jobsPaginator.next_page_url!, {}, { preserveScroll: true })}
                    >
                        Next
                    </button>
                </div>
            </div>
        </AdminLayout>
    );
}
