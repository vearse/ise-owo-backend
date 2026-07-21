import { Link, router } from '@inertiajs/react';
import { useMemo } from 'react';

import SimpleBarChart from '@/components/admin/SimpleBarChart';
import AdminLayout from '@/Layouts/AdminLayout';
import { useAdminCan } from '@/hooks/useAdminCan';

type StatRow = {
    id: number;
    name: string;
    total: number;
};

type ServiceRow = StatRow & {
    category_id: number;
    category_name: string;
};

type Props = {
    artisan_stats: {
        profile_status: string;
        by_category: StatRow[];
        by_service: ServiceRow[];
        by_state: StatRow[];
    };
};

const PROFILE_STATUS_OPTIONS: { value: string; label: string }[] = [
    { value: '', label: 'All' },
    { value: 'approved', label: 'Verified' },
    { value: 'pending_review', label: 'Pending review' },
    { value: 'draft', label: 'Draft' },
    { value: 'incomplete', label: 'Incomplete' },
    { value: 'rejected', label: 'Rejected' },
];

export default function Statistics({ artisan_stats }: Props) {
    const canViewArtisans = useAdminCan('artisans.view');

    const servicesByCategory = useMemo(() => {
        const map = new Map<number, { category: StatRow; services: ServiceRow[] }>();

        for (const row of artisan_stats.by_service) {
            const existing = map.get(row.category_id);
            if (existing) {
                existing.services.push(row);
            } else {
                map.set(row.category_id, {
                    category: { id: row.category_id, name: row.category_name, total: 0 },
                    services: [row],
                });
            }
        }

        for (const category of artisan_stats.by_category) {
            const entry = map.get(category.id);
            if (entry) {
                entry.category = category;
            } else {
                map.set(category.id, { category, services: [] });
            }
        }

        return Array.from(map.values()).sort((a, b) => b.category.total - a.category.total || a.category.name.localeCompare(b.category.name));
    }, [artisan_stats.by_category, artisan_stats.by_service]);

    const applyProfileStatus = (profileStatus: string) => {
        const trimmed: Record<string, string> = {};
        if (profileStatus) {
            trimmed.profile_status = profileStatus;
        }
        router.get('/admin/reports/statistics', trimmed, { preserveScroll: true, replace: true });
    };

    return (
        <AdminLayout title="Artisan statistics">
            <div className="mb-6">
                <Link href="/admin/reports" className="text-sm font-medium text-brand hover:underline">
                    ← Back to reports
                </Link>
            </div>

            <div className="mb-6 flex flex-wrap items-end justify-between gap-4 rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                <div>
                    <h2 className="text-lg font-semibold text-neutral-900">Filters</h2>
                    <p className="mt-1 text-sm text-neutral-600">Counts reflect distinct artisan profiles with at least one active service offering.</p>
                </div>
                <div className="flex flex-col gap-1">
                    <label className="text-xs font-medium uppercase text-neutral-600">Profile status</label>
                    <select
                        value={artisan_stats.profile_status}
                        className="rounded-lg border border-neutral-300 px-3 py-2 text-sm capitalize"
                        onChange={(e) => applyProfileStatus(e.target.value)}
                    >
                        {PROFILE_STATUS_OPTIONS.map((opt) => (
                            <option key={opt.value || 'all'} value={opt.value}>
                                {opt.label}
                            </option>
                        ))}
                    </select>
                </div>
            </div>

            <div className="mb-6 grid gap-6 lg:grid-cols-2">
                <section className="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm">
                    <h2 className="text-lg font-semibold text-neutral-900">Top categories</h2>
                    <p className="mt-1 text-sm text-neutral-600">Artisans grouped by service category.</p>
                    <div className="mt-4">
                        <SimpleBarChart rows={artisan_stats.by_category} barClassName="bg-brand" />
                    </div>
                </section>
                <section className="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm">
                    <h2 className="text-lg font-semibold text-neutral-900">Top states</h2>
                    <p className="mt-1 text-sm text-neutral-600">Artisans by base state on profile.</p>
                    <div className="mt-4">
                        <SimpleBarChart rows={artisan_stats.by_state} barClassName="bg-emerald-600" />
                    </div>
                </section>
            </div>

            <section className="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h2 className="text-lg font-semibold text-neutral-900">Artisans by category & service</h2>
                        <p className="mt-1 text-sm text-neutral-600">Services nested under their catalog category.</p>
                    </div>
                    <p className="text-sm font-medium text-neutral-800">
                        {artisan_stats.by_category.reduce((sum, row) => sum + row.total, 0).toLocaleString()} category assignments
                    </p>
                </div>

                {servicesByCategory.length === 0 ? (
                    <p className="mt-6 text-sm text-neutral-500">No artisans match this filter.</p>
                ) : (
                    <div className="mt-6 space-y-6">
                        {servicesByCategory.map(({ category, services }) => (
                            <CategoryBlock
                                key={category.id}
                                category={category}
                                services={services}
                                profileStatus={artisan_stats.profile_status}
                                canDrillDown={canViewArtisans}
                            />
                        ))}
                    </div>
                )}

                {!canViewArtisans ? (
                    <p className="mt-4 text-xs text-neutral-500">Drill-down to the artisan list requires the artisans view permission.</p>
                ) : null}
            </section>
        </AdminLayout>
    );
}

function CategoryBlock({
    category,
    services,
    profileStatus,
    canDrillDown,
}: {
    category: StatRow;
    services: ServiceRow[];
    profileStatus: string;
    canDrillDown: boolean;
}) {
    const categoryHref = artisansDrillHref({
        service_category_id: category.id,
        profile_status: profileStatus || undefined,
    });

    return (
        <div className="overflow-hidden rounded-lg border border-neutral-200">
            <div className="flex flex-wrap items-center justify-between gap-3 bg-neutral-50 px-4 py-3">
                <div className="min-w-0">
                    {canDrillDown ? (
                        <Link href={categoryHref} prefetch className="font-semibold text-brand hover:underline">
                            {category.name}
                        </Link>
                    ) : (
                        <span className="font-semibold text-neutral-900">{category.name}</span>
                    )}
                </div>
                <span className="shrink-0 tabular-nums text-sm font-semibold text-neutral-900">{category.total.toLocaleString()}</span>
            </div>
            {services.length > 0 ? (
                <table className="min-w-full divide-y text-sm">
                    <tbody className="divide-y divide-neutral-100">
                        {services.map((row) => (
                            <tr key={row.id} className="hover:bg-neutral-50/80">
                                <td className="px-4 py-2.5 pl-8 text-neutral-700">{row.name}</td>
                                <td className="px-4 py-2.5 text-right tabular-nums font-medium text-neutral-900">
                                    {canDrillDown ? (
                                        <Link
                                            href={artisansDrillHref({
                                                service_id: row.id,
                                                profile_status: profileStatus || undefined,
                                            })}
                                            prefetch
                                            className="text-brand hover:underline"
                                        >
                                            {row.total.toLocaleString()}
                                        </Link>
                                    ) : (
                                        row.total.toLocaleString()
                                    )}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            ) : (
                <p className="px-4 py-3 text-sm text-neutral-500">No active services in this category.</p>
            )}
        </div>
    );
}

function artisansDrillHref(params: {
    service_id?: number;
    service_category_id?: number;
    base_state_id?: number;
    profile_status?: string;
}): string {
    const p = new URLSearchParams();
    if (params.service_id) {
        p.set('service_id', String(params.service_id));
    }
    if (params.service_category_id) {
        p.set('service_category_id', String(params.service_category_id));
    }
    if (params.base_state_id) {
        p.set('base_state_id', String(params.base_state_id));
    }
    if (params.profile_status) {
        p.set('profile_status', params.profile_status);
    }
    const s = p.toString();

    return s ? `/admin/artisans?${s}` : '/admin/artisans';
}
