import { createColumnHelper, flexRender, getCoreRowModel, useReactTable } from '@tanstack/react-table';
import { Link, router } from '@inertiajs/react';
import { type FormEvent, useMemo } from 'react';

import EntityAvatar from '@/components/admin/EntityAvatar';
import FilterToolbar from '@/components/admin/FilterToolbar';
import StatusBadge from '@/components/admin/StatusBadge';
import AdminLayout from '@/Layouts/AdminLayout';
import { useAdminCan, useAdminCanAny } from '@/hooks/useAdminCan';

type LaravelPaginator<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    links: Array<{ url: string | null; label: string; active: boolean }>;
    prev_page_url: string | null;
    next_page_url: string | null;
};

type LocationSlice = {
    is_default?: boolean;
    state?: { name?: string | null };
    lga?: { name?: string | null };
    address_verified?: boolean;
    address_verification_status?: string | null;
};

type PanelUserRow = {
    id: number;
    name: string;
    phone: string | null;
    email?: string | null;
    username?: string | null;
    user_type: string;
    is_active: boolean;
    created_at: string;
    last_seen_at?: string | null;
    is_phone_verified?: boolean;
    whatsapp_number?: string | null;
    kyc_summary?: string | null;
    kyc_needs_review?: boolean;
    artisan_profile_status?: string | null;
    default_address_verified?: boolean | null;
    default_address_verification_status?: string | null;
    avatar_url?: string | null;
    primary_label?: string;
    secondary_line?: string;
    status?: string;
    status_label?: string;
    locations?: LocationSlice[];
};

type StateOption = { id: number; name: string };

type Filters = Record<string, string | number | null | undefined>;

function defaultPlace(locations?: LocationSlice[]): string {
    if (!locations?.length) return '—';
    const loc = locations.find((entry) => entry.is_default) ?? locations[0];
    const bits = [loc.state?.name, loc.lga?.name].filter(Boolean);
    return bits.length ? bits.join(' · ') : '—';
}

const columnHelper = createColumnHelper<PanelUserRow>();

export default function Index({
    filters,
    states,
    usersPaginator,
}: {
    filters: Filters;
    states: StateOption[];
    usersPaginator: LaravelPaginator<PanelUserRow>;
}) {
    const canSuspend = useAdminCan('users.suspend');
    const canApproveKyc = useAdminCanAny(['users.kyc_approve', 'artisans.verify']);
    const canJobs = useAdminCan('jobs.view');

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
        router.get('/admin/users', trimmed, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const columns = useMemo(
        () => [
            columnHelper.accessor('name', {
                header: 'Name',
                cell: ({ row }) => (
                    <div className="flex items-start gap-3">
                        <EntityAvatar url={row.original.avatar_url ?? null} fallback={row.original.name.charAt(0)} />
                        <div className="flex min-w-0 flex-col gap-0.5">
                            <Link
                                href={`/admin/users/${row.original.id}`}
                                className="font-medium text-brand hover:underline underline-offset-2"
                            >
                                {row.original.primary_label ?? row.original.name}
                            </Link>
                            <span className="truncate text-xs text-neutral-600">
                                {(row.original.secondary_line ?? '').trim() || (row.original.username ?? '—')}
                            </span>
                        </div>
                    </div>
                ),
            }),
            columnHelper.accessor('phone', {
                header: 'Phone',
                cell: ({ getValue }) => <span className="tabular-nums text-neutral-800">{getValue() ?? '—'}</span>,
            }),
            columnHelper.display({
                id: 'geo',
                header: 'State / LGA',
                cell: ({ row }) => (
                    <span className="text-sm text-neutral-700">{defaultPlace(row.original.locations)}</span>
                ),
            }),
            columnHelper.accessor('user_type', {
                header: 'Type',
                cell: ({ getValue }) => (
                    <span className="rounded-full bg-neutral-100 px-2 py-0.5 text-xs font-semibold capitalize text-neutral-800">
                        {String(getValue()).replace('_', ' ')}
                    </span>
                ),
            }),
            columnHelper.display({
                id: 'verify_hints',
                header: 'Verification',
                cell: ({ row }) => {
                    const r = row.original;
                    const parts: string[] = [];
                    if (r.kyc_summary) {
                        parts.push(`NIN: ${r.kyc_summary}`);
                    }
                    if (r.artisan_profile_status) {
                        parts.push(`Artisan: ${r.artisan_profile_status.replace(/_/g, ' ')}`);
                    }
                    if (r.default_address_verification_status && r.default_address_verified === false) {
                        parts.push(`Addr: ${r.default_address_verification_status}`);
                    }
                    return (
                        <div className="flex max-w-[220px] flex-col gap-1">
                            <span className="text-xs text-neutral-600">{parts.length ? parts.join(' · ') : '—'}</span>
                            {r.kyc_needs_review && canApproveKyc ? (
                                <Link
                                    href={`/admin/users/${r.id}`}
                                    className="text-xs font-semibold text-amber-800 underline-offset-2 hover:underline"
                                >
                                    KYC review → Approve on profile
                                </Link>
                            ) : null}
                        </div>
                    );
                },
            }),
            columnHelper.display({
                id: 'last_seen',
                header: 'Last used',
                cell: ({ row }) => (
                    <span className="text-xs text-neutral-600">
                        {row.original.last_seen_at ? new Date(row.original.last_seen_at).toLocaleString() : '—'}
                    </span>
                ),
            }),
            columnHelper.accessor('created_at', {
                header: 'Joined',
                cell: ({ row }) => <span className="text-xs text-neutral-600">{new Date(row.original.created_at).toLocaleString()}</span>,
            }),
            columnHelper.display({
                id: 'status_kind',
                header: 'Account',
                cell: ({ row }) => (
                    <StatusBadge raw={row.original.status ?? (row.original.is_active ? 'active' : 'suspended')} />
                ),
            }),
            columnHelper.display({
                id: 'actions',
                header: '',
                cell: ({ row }) => (
                    <div className="flex flex-wrap gap-2">
                        <Link
                            href={`/admin/users/${row.original.id}`}
                            className="text-xs font-semibold text-brand hover:underline"
                        >
                            View
                        </Link>
                        {canJobs ? (
                            <Link
                                href={`/admin/users/${row.original.id}/jobs`}
                                className="text-xs font-semibold text-neutral-700 hover:underline"
                            >
                                Jobs
                            </Link>
                        ) : null}
                        {canSuspend && row.original.is_active ? (
                            <button
                                type="button"
                                className="text-xs font-semibold text-red-700 hover:underline"
                                onClick={() => {
                                    if (
                                        typeof window !== 'undefined' &&
                                        window.confirm(`Suspend ${row.original.name}? They will lose access immediately.`)
                                    ) {
                                        router.patch(
                                            `/admin/users/${row.original.id}/suspend`,
                                            {},
                                            { preserveScroll: true },
                                        );
                                    }
                                }}
                            >
                                Suspend
                            </button>
                        ) : null}
                        {canSuspend && !row.original.is_active ? (
                            <button
                                type="button"
                                className="text-xs font-semibold text-emerald-700 hover:underline"
                                onClick={() => {
                                    if (typeof window !== 'undefined' && window.confirm(`Reinstate ${row.original.name}?`)) {
                                        router.patch(
                                            `/admin/users/${row.original.id}/reinstate`,
                                            {},
                                            { preserveScroll: true },
                                        );
                                    }
                                }}
                            >
                                Reinstate
                            </button>
                        ) : null}
                    </div>
                ),
            }),
        ],
        [canSuspend, canApproveKyc, canJobs],
    );

    const table = useReactTable({
        data: usersPaginator.data,
        columns,
        getCoreRowModel: getCoreRowModel(),
    });

    return (
        <AdminLayout title="Users">
            <form onSubmit={submitFilters}>
                <FilterToolbar>
                    <div className="flex min-w-[180px] flex-1 flex-col gap-1">
                        <label className="text-xs font-medium uppercase text-neutral-600" htmlFor="users-search">
                            Search
                        </label>
                        <input
                            id="users-search"
                            name="search"
                            className="rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                            defaultValue={(filters.search as string) ?? ''}
                            placeholder="Name, phone, email…"
                        />
                    </div>
                    <div className="flex flex-col gap-1">
                        <label className="text-xs font-medium uppercase text-neutral-600" htmlFor="users-status">
                            Status
                        </label>
                        <select
                            id="users-status"
                            name="status"
                            className="rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                            defaultValue={(filters.status as string) ?? ''}
                        >
                            <option value="">Any</option>
                            <option value="active">Active</option>
                            <option value="suspended">Suspended</option>
                        </select>
                    </div>
                    <div className="flex flex-col gap-1">
                        <label className="text-xs font-medium uppercase text-neutral-600" htmlFor="users-type">
                            User type
                        </label>
                        <select
                            id="users-type"
                            name="user_type"
                            className="rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                            defaultValue={(filters.user_type as string) ?? ''}
                        >
                            <option value="">Any</option>
                            <option value="user">Customer</option>
                            <option value="artisan">Artisan</option>
                            <option value="admin">Admin (legacy)</option>
                        </select>
                    </div>
                    <div className="flex flex-col gap-1">
                        <label className="text-xs font-medium uppercase text-neutral-600" htmlFor="users-state">
                            State
                        </label>
                        <select
                            id="users-state"
                            name="state_id"
                            className="rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                            defaultValue={(filters.state_id as string) ?? ''}
                        >
                            <option value="">Any</option>
                            {states.map((st) => (
                                <option key={st.id} value={String(st.id)}>
                                    {st.name}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div className="flex flex-col gap-1">
                        <label className="text-xs font-medium uppercase text-neutral-600" htmlFor="users-from">
                            From
                        </label>
                        <input
                            id="users-from"
                            name="date_from"
                            type="date"
                            className="rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                            defaultValue={(filters.date_from as string) ?? ''}
                        />
                    </div>
                    <div className="flex flex-col gap-1">
                        <label className="text-xs font-medium uppercase text-neutral-600" htmlFor="users-to">
                            To
                        </label>
                        <input
                            id="users-to"
                            name="date_to"
                            type="date"
                            className="rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                            defaultValue={(filters.date_to as string) ?? ''}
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
                <table className="min-w-full divide-y divide-neutral-200 text-sm">
                    <thead className="sticky top-0 bg-neutral-50">
                        {table.getHeaderGroups().map((headerGroup) => (
                            <tr key={headerGroup.id}>
                                {headerGroup.headers.map((header) => (
                                    <th
                                        key={header.id}
                                        className="px-4 py-3 text-left text-xs font-semibold tracking-wide uppercase text-neutral-600"
                                    >
                                        {flexRender(header.column.columnDef.header, header.getContext())}
                                    </th>
                                ))}
                            </tr>
                        ))}
                    </thead>
                    <tbody className="divide-y divide-neutral-100">
                        {table.getRowModel().rows.map((row) => (
                            <tr key={row.id} className="hover:bg-neutral-50/70">
                                {row.getVisibleCells().map((cell) => (
                                    <td key={cell.id} className="max-w-[220px] px-4 py-3 align-middle text-neutral-800">
                                        {flexRender(cell.column.columnDef.cell, cell.getContext())}
                                    </td>
                                ))}
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>

            <div className="mt-4 flex items-center justify-between text-xs text-neutral-600">
                <span>
                    Page {usersPaginator.current_page} of {usersPaginator.last_page} ({usersPaginator.total} total)
                </span>
                <div className="flex gap-2">
                    <button
                        type="button"
                        disabled={!usersPaginator.prev_page_url}
                        onClick={() => usersPaginator.prev_page_url && router.get(usersPaginator.prev_page_url!, {}, { preserveScroll: true })}
                        className="rounded border border-neutral-300 bg-white px-3 py-1 font-semibold text-neutral-800 disabled:cursor-not-allowed disabled:opacity-40"
                    >
                        Previous
                    </button>
                    <button
                        type="button"
                        disabled={!usersPaginator.next_page_url}
                        onClick={() => usersPaginator.next_page_url && router.get(usersPaginator.next_page_url!, {}, { preserveScroll: true })}
                        className="rounded border border-neutral-300 bg-white px-3 py-1 font-semibold text-neutral-800 disabled:cursor-not-allowed disabled:opacity-40"
                    >
                        Next
                    </button>
                </div>
            </div>
        </AdminLayout>
    );
}
