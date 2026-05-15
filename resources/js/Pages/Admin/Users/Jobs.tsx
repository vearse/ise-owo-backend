import { Link, router } from '@inertiajs/react';

import EntityAvatar from '@/components/admin/EntityAvatar';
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
    primary_label?: string | null;
    secondary_line?: string | null;
    avatar_url?: string | null;
    status?: string;
    agreed_price?: string | null;
    created_at?: string | null;
    counterparty?: { label: string; name: string; user_id?: number | null };
};

type Filters = { perspective: string; per_page: number };

export default function Jobs({
    user,
    perspective,
    has_artisan_profile,
    jobsPaginator,
    filters,
}: {
    user: { id: number; name: string };
    perspective: string;
    has_artisan_profile: boolean;
    jobsPaginator: LaravelPaginator<JobRow>;
    filters: Filters;
}) {
    const canViewUsers = useAdminCan('users.view');

    const setPerspective = (next: 'customer' | 'artisan') => {
        router.get(
            `/admin/users/${user.id}/jobs`,
            { perspective: next, per_page: filters.per_page },
            { preserveState: true, replace: true },
        );
    };

    const perspectiveSafe = perspective === 'artisan' ? 'artisan' : 'customer';
    const showArtisanEmpty = perspectiveSafe === 'artisan' && !has_artisan_profile;

    return (
        <AdminLayout title={`Jobs · ${user.name}`}>
            <div className="mb-6 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <Link href={`/admin/users/${user.id}`} prefetch className="text-sm font-semibold text-brand underline">
                        ← Back to profile
                    </Link>
                    <h1 className="mt-3 text-xl font-semibold text-neutral-900">{user.name}</h1>
                    <p className="mt-1 text-sm text-neutral-600">Jobs where this user is the customer or the assigned artisan.</p>
                </div>
            </div>

            <div className="mb-6 flex flex-wrap gap-2 rounded-xl border border-neutral-200 bg-white p-2 shadow-sm">
                <button
                    type="button"
                    onClick={() => setPerspective('customer')}
                    className={`rounded-lg px-4 py-2 text-sm font-semibold ${
                        perspectiveSafe === 'customer'
                            ? 'bg-brand text-white shadow-sm'
                            : 'text-neutral-700 hover:bg-neutral-50'
                    }`}
                >
                    As customer
                </button>
                <button
                    type="button"
                    onClick={() => setPerspective('artisan')}
                    disabled={!has_artisan_profile}
                    className={`rounded-lg px-4 py-2 text-sm font-semibold ${
                        perspectiveSafe === 'artisan'
                            ? 'bg-brand text-white shadow-sm'
                            : 'text-neutral-700 hover:bg-neutral-50'
                    } ${!has_artisan_profile ? 'cursor-not-allowed opacity-50' : ''}`}
                >
                    As artisan
                </button>
            </div>

            {showArtisanEmpty ? (
                <p className="mb-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-950">
                    This user does not have an artisan profile — nothing to show in artisan view.
                </p>
            ) : null}

            {!showArtisanEmpty ? (
                <div className="overflow-auto rounded-xl border border-neutral-200 bg-white shadow-sm">
                    <table className="min-w-full divide-y text-sm">
                        <thead className="bg-neutral-50 text-left text-[11px] font-semibold uppercase tracking-wide text-neutral-600">
                            <tr>
                                <th className="px-4 py-3">Job</th>
                                <th className="px-4 py-3">{perspectiveSafe === 'customer' ? 'Artisan' : 'Customer'}</th>
                                <th className="px-4 py-3">Status</th>
                                <th className="px-4 py-3">Created</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y divide-neutral-100">
                            {jobsPaginator.data.length === 0 ? (
                                <tr>
                                    <td colSpan={4} className="px-4 py-8 text-center text-sm text-neutral-600">
                                        No jobs in this view.
                                    </td>
                                </tr>
                            ) : (
                                jobsPaginator.data.map((row) => (
                                    <tr key={row.id} className="hover:bg-neutral-50">
                                        <td className="px-4 py-3">
                                            <div className="flex items-start gap-3">
                                                <EntityAvatar url={row.avatar_url ?? null} fallback="·" sizeClassName="h-9 w-9" />
                                                <div>
                                                    <Link
                                                        href={`/admin/jobs/${row.id}`}
                                                        prefetch
                                                        className="font-semibold text-brand hover:underline"
                                                    >
                                                        {row.primary_label ?? `#${row.id}`}
                                                    </Link>
                                                    <p className="text-xs text-neutral-600">{row.secondary_line}</p>
                                                    {row.uuid ? <p className="font-mono text-[10px] text-neutral-400">{row.uuid}</p> : null}
                                                </div>
                                            </div>
                                        </td>
                                        <td className="px-4 py-3 text-sm text-neutral-800">
                                            <span className="text-[10px] font-semibold uppercase text-neutral-500">
                                                {row.counterparty?.label ?? '—'}
                                            </span>
                                            <br />
                                            {canViewUsers && row.counterparty?.user_id != null ? (
                                                <Link
                                                    href={`/admin/users/${row.counterparty.user_id}`}
                                                    className="font-medium text-brand hover:underline"
                                                >
                                                    {row.counterparty.name}
                                                </Link>
                                            ) : (
                                                <span>{row.counterparty?.name ?? '—'}</span>
                                            )}
                                        </td>
                                        <td className="px-4 py-3">
                                            <StatusBadge raw={row.status} />
                                            {row.agreed_price ? (
                                                <p className="mt-1 text-xs text-neutral-600">Agreed ₦{row.agreed_price}</p>
                                            ) : null}
                                        </td>
                                        <td className="whitespace-nowrap px-4 py-3 text-xs text-neutral-600">
                                            {row.created_at ? new Date(row.created_at).toLocaleString() : '—'}
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
            ) : null}

            {!showArtisanEmpty ? <PaginatorControls paginator={jobsPaginator} /> : null}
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
