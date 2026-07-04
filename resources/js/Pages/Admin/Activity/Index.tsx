import { router } from '@inertiajs/react';
import { FormEvent, useState } from 'react';

import AuditLogTimeline, { type AuditLogRow } from '@/components/admin/AuditLogTimeline';
import AdminLayout from '@/Layouts/AdminLayout';

type LaravelPaginator<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

type Filters = {
    action?: string | null;
    actor_type?: string | null;
    from?: string | null;
    to?: string | null;
    search?: string | null;
};

export default function Index({
    activitiesPaginator,
    filters = {},
}: {
    activitiesPaginator: LaravelPaginator<AuditLogRow>;
    filters?: Filters;
}) {
    const [action, setAction] = useState(filters.action ?? '');
    const [actorType, setActorType] = useState(filters.actor_type ?? '');
    const [from, setFrom] = useState(filters.from ?? '');
    const [to, setTo] = useState(filters.to ?? '');
    const [search, setSearch] = useState(filters.search ?? '');

    const applyFilters = (event: FormEvent) => {
        event.preventDefault();
        router.get(
            '/admin/activity',
            {
                action: action || undefined,
                actor_type: actorType || undefined,
                from: from || undefined,
                to: to || undefined,
                search: search || undefined,
            },
            { preserveScroll: true },
        );
    };

    return (
        <AdminLayout title="Activity log">
            <form onSubmit={applyFilters} className="mb-4 grid gap-3 rounded-xl border border-neutral-200 bg-white p-4 md:grid-cols-6">
                <input
                    type="text"
                    placeholder="Action prefix"
                    value={action}
                    onChange={(e) => setAction(e.target.value)}
                    className="rounded border border-neutral-200 px-3 py-2 text-sm md:col-span-1"
                />
                <select
                    value={actorType}
                    onChange={(e) => setActorType(e.target.value)}
                    className="rounded border border-neutral-200 px-3 py-2 text-sm md:col-span-1"
                >
                    <option value="">All actors</option>
                    <option value="App\Models\User">User</option>
                    <option value="App\Models\Admin">Admin</option>
                    <option value="system">System</option>
                </select>
                <input
                    type="date"
                    value={from}
                    onChange={(e) => setFrom(e.target.value)}
                    className="rounded border border-neutral-200 px-3 py-2 text-sm md:col-span-1"
                />
                <input
                    type="date"
                    value={to}
                    onChange={(e) => setTo(e.target.value)}
                    className="rounded border border-neutral-200 px-3 py-2 text-sm md:col-span-1"
                />
                <input
                    type="text"
                    placeholder="Search action / IP"
                    value={search}
                    onChange={(e) => setSearch(e.target.value)}
                    className="rounded border border-neutral-200 px-3 py-2 text-sm md:col-span-1"
                />
                <button type="submit" className="rounded bg-neutral-900 px-4 py-2 text-sm font-medium text-white md:col-span-1">
                    Filter
                </button>
            </form>

            <AuditLogTimeline
                rows={activitiesPaginator.data}
                title="Platform audit log"
                description="Unified audit trail for user and admin actions."
                maxHeight="none"
                emptyMessage="No audit entries match your filters."
            />

            <div className="mt-4 flex justify-between text-[11px] text-neutral-600">
                <span>
                    Page {activitiesPaginator.current_page}/{activitiesPaginator.last_page}
                </span>
                <div className="flex gap-2">
                    <button
                        type="button"
                        className="rounded border px-2 py-1 disabled:opacity-40"
                        disabled={!activitiesPaginator.prev_page_url}
                        onClick={() =>
                            activitiesPaginator.prev_page_url &&
                            router.get(activitiesPaginator.prev_page_url!, {}, { preserveScroll: true })
                        }
                    >
                        Prev
                    </button>
                    <button
                        type="button"
                        className="rounded border px-2 py-1 disabled:opacity-40"
                        disabled={!activitiesPaginator.next_page_url}
                        onClick={() =>
                            activitiesPaginator.next_page_url &&
                            router.get(activitiesPaginator.next_page_url!, {}, { preserveScroll: true })
                        }
                    >
                        Next
                    </button>
                </div>
            </div>
        </AdminLayout>
    );
}
