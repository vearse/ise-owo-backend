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
    customer?: { id?: number; name?: string };
    artisan?: { id?: number | null; name?: string | null };
    artisan_profile_id?: number | null;
    assigned?: boolean;
    service?: { name?: string };
    service_category?: { name?: string | null };
    state_label?: string | null;
    scheduled_summary?: string | null;
    status?: string;
    publication_status?: string;
    created_at?: string | null;
    updated_at?: string | null;
    has_open_sos?: boolean;
    open_sos_started_at?: string | null;
    has_recurring_booking?: boolean;
    recurring_plan_uuid?: string | null;
};

type Category = { id: number; name: string };

type Filters = Record<string, string | number | null | undefined>;

function formatUpdated(iso: string | null | undefined): string {
    if (!iso) {
        return '—';
    }
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) {
        return '—';
    }
    const diffMs = Date.now() - d.getTime();
    const mins = Math.round(diffMs / 60000);

    const rtf = new Intl.RelativeTimeFormat(undefined, { numeric: 'auto' });

    const absMin = Math.abs(mins);
    if (absMin < 90) {
        return rtf.format(-mins, 'minute');
    }
    const hours = Math.round(mins / 60);
    const absHr = Math.abs(hours);
    if (absHr < 72) {
        return rtf.format(-hours, 'hour');
    }
    const days = Math.round(diffMs / 86400000);

    return rtf.format(-days, 'day');
}

function shouldOfferDispatchShortcut(row: JobRow): boolean {
    if (row.assigned === true || row.artisan?.id != null) {
        return false;
    }
    const terminal = ['completed', 'cancelled', 'disputed'];
    return !terminal.includes((row.status as string) ?? '');
}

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
    const canViewUsers = useAdminCan('users.view');
    const canViewArtisans = useAdminCan('artisans.view');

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
                                active_scope: e.target.value === 'active' ? (filters.active_scope as string) || 'all' : '',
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
                {((filters.status as string) ?? '') === 'active' ? (
                    <div className="flex flex-col gap-1">
                        <label className="text-xs font-medium uppercase text-neutral-600">Active view</label>
                        <select
                            className="rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                            value={(filters.active_scope as string) || 'all'}
                            onChange={(e) =>
                                applyFilters({
                                    ...filters,
                                    status: 'active',
                                    active_scope: e.target.value,
                                })
                            }
                        >
                            <option value="all">All active jobs</option>
                            <option value="sos_open">SOS alerts (open only)</option>
                        </select>
                    </div>
                ) : null}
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
                    <label
                        className="text-xs font-medium uppercase text-neutral-600"
                        title="Empty selection matches published bookings only (ops default). Use “All statuses” to include drafts."
                    >
                        Publication
                    </label>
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
                        <option value="">Published</option>
                        <option value="all">All statuses (incl. drafts)</option>
                        <option value="published">Published only</option>
                        <option value="draft">Draft only</option>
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
                <div className="flex flex-col gap-1">
                    <label className="text-xs font-medium uppercase text-neutral-600">Created from</label>
                    <input
                        type="date"
                        className="rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                        value={(filters.date_from as string) ?? ''}
                        onChange={(e) =>
                            applyFilters({
                                ...filters,
                                date_from: e.target.value,
                            })
                        }
                    />
                </div>
                <div className="flex flex-col gap-1">
                    <label className="text-xs font-medium uppercase text-neutral-600">Created to</label>
                    <input
                        type="date"
                        className="rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                        value={(filters.date_to as string) ?? ''}
                        onChange={(e) =>
                            applyFilters({
                                ...filters,
                                date_to: e.target.value,
                            })
                        }
                    />
                </div>
            </FilterToolbar>

            <div className="overflow-auto rounded-xl border border-neutral-200 bg-white shadow-sm">
                <table className="min-w-[940px] w-full divide-y divide-neutral-100 text-sm">
                    <thead className="sticky top-0 z-[1] bg-neutral-50 text-left text-[11px] font-semibold uppercase tracking-wide text-neutral-600">
                        <tr>
                            <th className="px-4 py-3">Job</th>
                            <th className="px-4 py-3">Customer · service</th>
                            <th className="px-4 py-3">Category</th>
                            <th className="px-4 py-3">Region</th>
                            <th className="px-4 py-3 whitespace-nowrap">Scheduled</th>
                            <th className="px-4 py-3">Status</th>
                            <th className="px-4 py-3 whitespace-nowrap">Updated</th>
                            <th className="min-w-[120px] px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {jobsPaginator.data.map((row) => {
                            const cid = row.customer?.id;
                            const customerInner = row.customer?.name ?? '—';
                            const dispatchOk = canDispatch && shouldOfferDispatchShortcut(row);

                            return (
                                <tr key={row.id} className="hover:bg-neutral-50/70">
                                    <td className="max-w-[220px] px-4 py-3 align-top">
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
                                                <p className="mt-0.5 truncate font-mono text-[10px] text-neutral-400">{row.uuid ?? '—'}</p>
                                                {row.has_recurring_booking ? (
                                                    <Link
                                                        href={
                                                            row.recurring_plan_uuid
                                                                ? `/admin/collections/recurring-bookings/${row.recurring_plan_uuid}`
                                                                : '/admin/collections/recurring-bookings'
                                                        }
                                                        className="mt-1 inline-flex rounded bg-sky-100 px-2 py-0.5 text-[10px] font-bold uppercase text-sky-800 hover:bg-sky-200"
                                                        title="This job has a recurring booking plan"
                                                    >
                                                        Recurring
                                                    </Link>
                                                ) : null}
                                                <p className="mt-1 text-[11px] text-neutral-500">
                                                    Artisan: {(row.artisan?.name ?? '—') as string}
                                                    {typeof row.artisan_profile_id === 'number' ? (
                                                        canViewArtisans ? (
                                                            <Link
                                                                href={`/admin/artisans/${row.artisan_profile_id}`}
                                                                prefetch
                                                                className="ml-0.5 text-neutral-600 underline-offset-2 hover:text-brand hover:underline"
                                                                onClick={(e) => e.stopPropagation()}
                                                            >
                                                                #{row.artisan_profile_id}
                                                            </Link>
                                                        ) : (
                                                            <span className="text-neutral-400"> #{row.artisan_profile_id}</span>
                                                        )
                                                    ) : null}
                                                </p>
                                            </div>
                                        </div>
                                    </td>
                                    <td className="max-w-[200px] px-4 py-3 align-top text-xs">
                                        <p className="font-medium text-neutral-900">
                                            {cid != null && canViewUsers ? (
                                                <Link href={`/admin/users/${cid}`} prefetch className="text-brand hover:underline">
                                                    {customerInner}
                                                </Link>
                                            ) : (
                                                customerInner
                                            )}
                                        </p>
                                        <p className="truncate text-neutral-600">{row.service?.name ?? '—'}</p>
                                    </td>
                                    <td className="max-w-[120px] px-4 py-3 align-top text-xs text-neutral-800">{row.service_category?.name ?? '—'}</td>
                                    <td className="max-w-[120px] px-4 py-3 align-top text-xs text-neutral-800">{row.state_label ?? '—'}</td>
                                    <td className="px-4 py-3 align-top whitespace-nowrap text-xs text-neutral-800">{row.scheduled_summary ?? '—'}</td>
                                    <td className="align-top whitespace-nowrap px-4 py-3">
                                        <StatusBadge raw={row.status} />
                                        {row.has_open_sos ? (
                                            <div className="mt-2 inline-block rounded bg-rose-100 px-2 py-0.5 text-[10px] font-bold uppercase text-rose-800">
                                                SOS
                                            </div>
                                        ) : null}
                                        <div className="mt-2 text-[10px] capitalize text-neutral-500">pub: {row.publication_status ?? '—'}</div>
                                    </td>
                                    <td className="px-4 py-3 align-top whitespace-nowrap text-[11px] text-neutral-700" title={row.updated_at ?? ''}>
                                        {formatUpdated(row.updated_at)}
                                    </td>
                                    <td className="space-y-1 px-4 py-3 align-top text-right text-xs font-semibold">
                                        <Link href={`/admin/jobs/${row.id}`} prefetch className="block text-brand hover:underline">
                                            View
                                        </Link>
                                        {dispatchOk ? (
                                            <Link href={`/admin/dispatch?job_id=${row.id}`} prefetch className="block text-brand hover:underline">
                                                Dispatch this job
                                            </Link>
                                        ) : null}
                                    </td>
                                </tr>
                            );
                        })}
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
