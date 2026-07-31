import { Link, router } from '@inertiajs/react';
import { type FormEvent } from 'react';

import EntityAvatar from '@/components/admin/EntityAvatar';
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

type Row = {
    id: number;
    profile_status: string | null;
    tier?: string | null;
    average_rating?: string | null;
    total_jobs?: number | null;
    completed_jobs_count?: number;
    services_count?: number;
    service_names?: string[];
    assigned_jobs_count?: number;
    job_completion_rate_percent?: number;
    is_available?: boolean;
    suspended_until?: string | null;
    avatar_url?: string | null;
    primary_label?: string | null;
    secondary_line?: string | null;
    status_label?: string | null;
    created_at?: string | null;
    updated_at?: string | null;
    user?: { id: number; name?: string | null; phone?: string | null; username?: string | null };
};

type FiltersState = Record<string, string | number | null | undefined>;

export default function Index({
    profilesPaginator,
    filters,
    filter_labels,
}: {
    profilesPaginator: LaravelPaginator<Row>;
    filters: FiltersState;
    filter_labels?: { service_name?: string | null; service_category_name?: string | null; state_name?: string | null; lga_name?: string | null };
}) {
    const applyFilters = (patch: FiltersState) => {
        const merged = { ...filters, ...patch };
        const trimmed: Record<string, string | number> = {};
        for (const [key, raw] of Object.entries(merged)) {
            if (raw === '' || raw === null || typeof raw === 'undefined') {
                continue;
            }

            trimmed[key] = raw as never;
        }

        router.get('/admin/artisans', trimmed, { preserveScroll: true, replace: true });
    };

    const submitFilters = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const fd = new FormData(event.currentTarget);
        const trimmed: Record<string, string | number> = {};
        fd.forEach((value, key) => {
            if (typeof value !== 'string' || value.trim() === '') {
                return;
            }
            trimmed[key] = value;
        });
        router.get('/admin/artisans', trimmed, { preserveScroll: true, replace: true });
    };

    return (
        <AdminLayout title="Artisans">
            <form onSubmit={submitFilters}>
                <FilterToolbar>
                    {filters.service_category_id ? (
                        <input type="hidden" name="service_category_id" value={String(filters.service_category_id)} />
                    ) : null}
                    {filters.service_id ? (
                        <input type="hidden" name="service_id" value={String(filters.service_id)} />
                    ) : null}
                    {filters.base_state_id ? (
                        <input type="hidden" name="base_state_id" value={String(filters.base_state_id)} />
                    ) : null}
                    <div className="flex min-w-[160px] flex-1 flex-col gap-1">
                        <label className="text-xs font-medium uppercase text-neutral-600" htmlFor="artisans-search">
                            Search
                        </label>
                        <input
                            id="artisans-search"
                            name="search"
                            defaultValue={(filters.search as string) ?? ''}
                            className="rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                            placeholder="Name or phone…"
                        />
                    </div>
                    <div className="flex flex-col gap-1">
                        <label className="text-xs font-medium uppercase text-neutral-600" htmlFor="artisans-status">
                            Profile status
                        </label>
                        <select
                            id="artisans-status"
                            name="profile_status"
                            defaultValue={(filters.profile_status as string) ?? ''}
                            className="rounded-lg border border-neutral-300 px-3 py-2 text-sm capitalize"
                        >
                            <option value="">Any</option>
                            <option value="draft">Draft</option>
                            <option value="pending_review">Pending review</option>
                            <option value="approved">Verified</option>
                            <option value="rejected">Rejected</option>
                            <option value="incomplete">Incomplete</option>
                            <option value="suspended">Suspended</option>
                        </select>
                    </div>
                    <button
                        type="submit"
                        className="rounded-lg bg-brand px-4 py-2 text-sm font-medium text-white hover:opacity-95"
                    >
                        Apply filters
                    </button>
                </FilterToolbar>
            </form>

            {filter_labels?.service_name || filter_labels?.service_category_name || filter_labels?.state_name ? (
                <div className="mb-4 flex flex-wrap gap-2">
                    {filter_labels.service_category_name ? (
                        <ActiveFilterPill
                            label={`Category: ${filter_labels.service_category_name}`}
                            onClear={() => applyFilters({ ...filters, service_category_id: '' })}
                        />
                    ) : null}
                    {filter_labels.service_name ? (
                        <ActiveFilterPill
                            label={`Service: ${filter_labels.service_name}`}
                            onClear={() => applyFilters({ ...filters, service_id: '' })}
                        />
                    ) : null}
                    {filter_labels.state_name ? (
                        <ActiveFilterPill
                            label={`State: ${filter_labels.state_name}`}
                            onClear={() => applyFilters({ ...filters, base_state_id: '', base_lga_id: '' })}
                        />
                    ) : null}
                    {filter_labels.lga_name ? (
                        <ActiveFilterPill
                            label={`LGA: ${filter_labels.lga_name}`}
                            onClear={() => applyFilters({ ...filters, base_lga_id: '' })}
                        />
                    ) : null}
                </div>
            ) : null}

            <div className="overflow-auto rounded-xl border border-neutral-200 bg-white shadow-sm">
                <table className="min-w-full divide-y text-sm">
                    <thead className="bg-neutral-50 text-left text-[11px] font-semibold uppercase tracking-wide text-neutral-600">
                        <tr>
                            <th className="px-4 py-3">Artisan</th>
                            <th className="px-4 py-3">Status</th>
                            <th className="px-4 py-3 whitespace-nowrap">Suspended until</th>
                            <th className="px-4 py-3">Stats</th>
                            <th className="px-4 py-3 whitespace-nowrap">Services</th>
                            <th className="px-4 py-3">Dates</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-neutral-100">
                        {profilesPaginator.data.map((row) => (
                            <tr key={row.id} className="hover:bg-neutral-50">
                                <td className="px-4 py-3">
                                    <div className="flex items-start gap-3">
                                        <EntityAvatar
                                            url={row.avatar_url ?? null}
                                            fallback={row.primary_label?.charAt(0) ?? 'A'}
                                            sizeClassName="h-10 w-10"
                                        />
                                        <div className="min-w-0">
                                            <Link
                                                href={`/admin/artisans/${row.id}`}
                                                prefetch
                                                className="font-semibold text-brand hover:underline"
                                            >
                                                {row.primary_label ?? row.user?.name ?? 'Artisan'}
                                            </Link>
                                            <p className="truncate text-xs text-neutral-600">{row.secondary_line}</p>
                                        </div>
                                    </div>
                                </td>
                                <td className="max-w-[200px] px-4 py-3 align-middle">
                                    <StatusBadge raw={row.profile_status} labelOverride={row.status_label} />
                                    <p className="mt-1 text-[11px] text-neutral-600">
                                        {row.is_available ? 'available' : 'unavailable'}
                                    </p>
                                </td>
                                <td className="whitespace-nowrap px-4 py-3 text-xs text-neutral-700">
                                    {row.suspended_until ? new Date(row.suspended_until).toLocaleString() : '—'}
                                </td>
                                <td className="px-4 py-3 align-top text-xs text-neutral-700">
                                    <p>
                                        <span className="text-neutral-500">Tier:</span> {row.tier ?? '—'}
                                    </p>
                                    <p className="mt-1">
                                        <span className="text-neutral-500">Rating:</span> {row.average_rating ?? '—'} ·{' '}
                                        <span className="text-neutral-500">Completions:</span>{' '}
                                        {row.completed_jobs_count ?? row.total_jobs ?? 0}
                                    </p>
                                    <p className="mt-1 text-[11px] text-neutral-600">
                                        <span className="text-neutral-500">Assigned</span> {row.assigned_jobs_count ?? 0}
                                        {row.job_completion_rate_percent != null ? (
                                            <>
                                                {' '}
                                                · <span className="text-neutral-500">Completion</span>{' '}
                                                {row.job_completion_rate_percent}%
                                            </>
                                        ) : null}
                                    </p>
                                </td>
                                <td className="px-4 py-3 align-top">
                                    <div className="flex max-w-xs flex-wrap gap-1.5">
                                        {(row.service_names ?? []).map((name, index) => (
                                            <span
                                                key={`${row.id}-${index}-${name}`}
                                                className="inline-flex rounded-full border border-neutral-200 bg-neutral-50 px-2 py-0.5 text-[11px] font-medium text-neutral-700"
                                            >
                                                {name}
                                            </span>
                                        ))}
                                        {(row.service_names ?? []).length === 0 ? (
                                            <span className="text-sm text-neutral-500">—</span>
                                        ) : null}
                                    </div>
                                    <p className="mt-1 text-[11px] font-medium text-neutral-600">
                                        Total: {row.services_count ?? row.service_names?.length ?? 0}
                                    </p>
                                </td>
                                <td className="whitespace-nowrap px-4 py-3 text-xs text-neutral-600">
                                    <span className="block">Created</span>
                                    <span>{row.created_at ? new Date(row.created_at).toLocaleDateString() : '—'}</span>
                                    <span className="mt-1 block font-semibold uppercase text-[10px] text-neutral-500">Updated</span>
                                    <span>{row.updated_at ? new Date(row.updated_at).toLocaleDateString() : '—'}</span>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
            <PaginatorControls paginator={profilesPaginator} />
        </AdminLayout>
    );
}

function ActiveFilterPill({ label, onClear }: { label: string; onClear: () => void }) {
    return (
        <span className="inline-flex items-center gap-2 rounded-full border border-brand/30 bg-brand/5 px-3 py-1 text-xs font-medium text-brand">
            {label}
            <button type="button" className="text-brand/80 hover:text-brand" onClick={onClear} aria-label={`Clear ${label}`}>
                ×
            </button>
        </span>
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
