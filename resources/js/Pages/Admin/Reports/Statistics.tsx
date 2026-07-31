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

type StateOption = { id: number; name: string };

type StatsSummary = {
    total_profiles: number;
    with_active_services: number;
    with_base_state: number;
    categories: number;
    services: number;
    states: number;
    lgas: number;
};

type Props = {
    artisan_stats: {
        profile_status: string;
        state_id: number | string;
        state_name?: string | null;
        summary: StatsSummary;
        by_category: StatRow[];
        by_service: ServiceRow[];
        by_state: StatRow[];
        by_lga: StatRow[];
    };
    states: StateOption[];
};

const PROFILE_STATUS_OPTIONS: { value: string; label: string }[] = [
    { value: '', label: 'All' },
    { value: 'approved', label: 'Verified' },
    { value: 'pending_review', label: 'Pending review' },
    { value: 'draft', label: 'Draft' },
    { value: 'incomplete', label: 'Incomplete' },
    { value: 'rejected', label: 'Rejected' },
];

export default function Statistics({ artisan_stats, states }: Props) {
    const canViewArtisans = useAdminCan('artisans.view');
    const { summary } = artisan_stats;
    const stateId = artisan_stats.state_id ? Number(artisan_stats.state_id) : null;
    const isStateView = stateId !== null && stateId > 0;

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

    const applyFilters = (patch: { profile_status?: string; state_id?: string }) => {
        const trimmed: Record<string, string> = {};
        const profileStatus = patch.profile_status ?? artisan_stats.profile_status;
        const nextStateId = patch.state_id ?? (artisan_stats.state_id ? String(artisan_stats.state_id) : '');

        if (profileStatus) {
            trimmed.profile_status = profileStatus;
        }
        if (nextStateId) {
            trimmed.state_id = nextStateId;
        }

        router.get('/admin/reports/statistics', trimmed, { preserveScroll: true, replace: true });
    };

    const drillHref = (params: {
        service_id?: number;
        service_category_id?: number;
        base_state_id?: number;
        base_lga_id?: number;
    }) =>
        canViewArtisans
            ? artisansDrillHref({
                  ...params,
                  profile_status: artisan_stats.profile_status || undefined,
                  base_state_id: params.base_state_id ?? (isStateView ? stateId ?? undefined : undefined),
              })
            : undefined;

    const regionChartRows = isStateView ? artisan_stats.by_lga : artisan_stats.by_state;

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
                    <p className="mt-1 text-sm text-neutral-600">
                        Category and service counts reflect distinct artisans with at least one active service offering.
                        {isStateView
                            ? ` Showing LGAs within ${artisan_stats.state_name ?? 'selected state'}.`
                            : ' State counts use base state on profile.'}
                    </p>
                </div>
                <div className="flex flex-wrap items-end gap-3">
                    <div className="flex flex-col gap-1">
                        <label className="text-xs font-medium uppercase text-neutral-600">Profile status</label>
                        <select
                            value={artisan_stats.profile_status}
                            className="rounded-lg border border-neutral-300 px-3 py-2 text-sm capitalize"
                            onChange={(e) => applyFilters({ profile_status: e.target.value })}
                        >
                            {PROFILE_STATUS_OPTIONS.map((opt) => (
                                <option key={opt.value || 'all'} value={opt.value}>
                                    {opt.label}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div className="flex flex-col gap-1">
                        <label className="text-xs font-medium uppercase text-neutral-600">State</label>
                        <select
                            value={artisan_stats.state_id ? String(artisan_stats.state_id) : ''}
                            className="min-w-[10rem] rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                            onChange={(e) => applyFilters({ state_id: e.target.value })}
                        >
                            <option value="">All states</option>
                            {states.map((state) => (
                                <option key={state.id} value={String(state.id)}>
                                    {state.name}
                                </option>
                            ))}
                        </select>
                    </div>
                    {isStateView ? (
                        <button
                            type="button"
                            className="rounded-lg border border-neutral-300 px-3 py-2 text-sm font-medium text-neutral-800 hover:bg-neutral-50"
                            onClick={() => applyFilters({ state_id: '' })}
                        >
                            Clear state
                        </button>
                    ) : null}
                </div>
            </div>

            <div className="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <SummaryCard label="Total artisan profiles" value={summary.total_profiles} hint="Matching filters" />
                <SummaryCard label="With active services" value={summary.with_active_services} hint="At least one active offering" />
                <SummaryCard label="With base state set" value={summary.with_base_state} hint="Location on profile" />
                <SummaryCard label="Service categories" value={summary.categories} hint="Categories with artisans" />
                <SummaryCard label="Catalog services" value={summary.services} hint="Services with active artisans" />
                {isStateView ? (
                    <SummaryCard label="LGAs represented" value={summary.lgas} hint={`Within ${artisan_stats.state_name ?? 'state'}`} />
                ) : (
                    <SummaryCard
                        label="States represented"
                        value={summary.states}
                        hint="Distinct base states · click chart to drill in"
                    />
                )}
            </div>

            <div className="mb-6 grid gap-6 lg:grid-cols-2">
                <section className="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm">
                    <h2 className="text-lg font-semibold text-neutral-900">Top categories</h2>
                    <p className="mt-1 text-sm text-neutral-600">
                        Artisans grouped by service category.{canViewArtisans ? ' Click a row to filter the artisan list.' : ''}
                    </p>
                    <div className="mt-4">
                        <SimpleBarChart
                            rows={artisan_stats.by_category}
                            barClassName="bg-brand"
                            getRowHref={(row) => drillHref({ service_category_id: row.id })}
                        />
                    </div>
                </section>
                <section className="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm">
                    <h2 className="text-lg font-semibold text-neutral-900">{isStateView ? 'Top LGAs' : 'Top states'}</h2>
                    <p className="mt-1 text-sm text-neutral-600">
                        {isStateView
                            ? `Artisans by base LGA in ${artisan_stats.state_name ?? 'selected state'}.${canViewArtisans ? ' Click a row to filter the artisan list.' : ''}`
                            : `Artisans by base state on profile.${canViewArtisans ? ' Click a row to drill into that state.' : ''}`}
                    </p>
                    <div className="mt-4">
                        <SimpleBarChart
                            rows={regionChartRows}
                            barClassName="bg-emerald-600"
                            getRowHref={(row) =>
                                isStateView
                                    ? drillHref({ base_lga_id: row.id, base_state_id: stateId ?? undefined })
                                    : statisticsStateHref(row.id, artisan_stats.profile_status)
                            }
                        />
                    </div>
                </section>
            </div>

            <section className="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h2 className="text-lg font-semibold text-neutral-900">Artisans by category & service</h2>
                        <p className="mt-1 text-sm text-neutral-600">Services nested under their catalog category.</p>
                    </div>
                    <div className="text-right text-sm text-neutral-700">
                        <p className="font-medium text-neutral-900">{summary.with_active_services.toLocaleString()} artisans with active services</p>
                        <p className="mt-0.5 text-neutral-500">
                            {summary.categories.toLocaleString()} categories · {summary.services.toLocaleString()} services
                        </p>
                    </div>
                </div>

                {servicesByCategory.length === 0 ? (
                    <p className="mt-6 text-sm text-neutral-500">No artisans match this filter.</p>
                ) : (
                    <div className="mt-6 grid gap-6 lg:grid-cols-2">
                        {servicesByCategory.map(({ category, services }) => (
                            <CategoryBlock
                                key={category.id}
                                category={category}
                                services={services}
                                profileStatus={artisan_stats.profile_status}
                                stateId={stateId}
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

function SummaryCard({ label, value, hint }: { label: string; value: number; hint: string }) {
    return (
        <div className="rounded-xl border border-neutral-200 bg-white p-4 shadow-sm">
            <p className="text-xs font-medium uppercase tracking-wide text-neutral-500">{label}</p>
            <p className="mt-1 text-2xl font-semibold tabular-nums text-neutral-900">{value.toLocaleString()}</p>
            <p className="mt-1 text-xs text-neutral-500">{hint}</p>
        </div>
    );
}

function CategoryBlock({
    category,
    services,
    profileStatus,
    stateId,
    canDrillDown,
}: {
    category: StatRow;
    services: ServiceRow[];
    profileStatus: string;
    stateId: number | null;
    canDrillDown: boolean;
}) {
    const categoryHref = artisansDrillHref({
        service_category_id: category.id,
        profile_status: profileStatus || undefined,
        base_state_id: stateId ?? undefined,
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
                <ul className="grid grid-cols-1 gap-x-6 gap-y-1 px-4 py-3 sm:grid-cols-2">
                    {services.map((row) => (
                        <li key={row.id} className="flex items-center justify-between gap-3 rounded-md px-1 py-1.5 text-sm hover:bg-neutral-50/80">
                            <span className="min-w-0 truncate text-neutral-700">{row.name}</span>
                            <span className="shrink-0 tabular-nums font-medium text-neutral-900">
                                {canDrillDown ? (
                                    <Link
                                        href={artisansDrillHref({
                                            service_id: row.id,
                                            profile_status: profileStatus || undefined,
                                            base_state_id: stateId ?? undefined,
                                        })}
                                        prefetch
                                        className="text-brand hover:underline"
                                    >
                                        {row.total.toLocaleString()}
                                    </Link>
                                ) : (
                                    row.total.toLocaleString()
                                )}
                            </span>
                        </li>
                    ))}
                </ul>
            ) : (
                <p className="px-4 py-3 text-sm text-neutral-500">No active services in this category.</p>
            )}
        </div>
    );
}

function statisticsStateHref(stateId: number, profileStatus: string): string {
    const p = new URLSearchParams();
    p.set('state_id', String(stateId));
    if (profileStatus) {
        p.set('profile_status', profileStatus);
    }

    return `/admin/reports/statistics?${p.toString()}`;
}

function artisansDrillHref(params: {
    service_id?: number;
    service_category_id?: number;
    base_state_id?: number;
    base_lga_id?: number;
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
    if (params.base_lga_id) {
        p.set('base_lga_id', String(params.base_lga_id));
    }
    if (params.profile_status) {
        p.set('profile_status', params.profile_status);
    }
    const s = p.toString();

    return s ? `/admin/artisans?${s}` : '/admin/artisans';
}
