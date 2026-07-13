import { Link, router } from '@inertiajs/react';
import { useMemo, useState } from 'react';

import AdminLayout from '@/Layouts/AdminLayout';
import { useAdminCan } from '@/hooks/useAdminCan';

type StatRow = {
    id: number;
    name: string;
    total: number;
};

type Props = {
    defaults: { date_from: string; date_to: string };
    artisan_stats: {
        profile_status: string;
        by_service: StatRow[];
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

export default function Index({ defaults, artisan_stats }: Props) {
    const canExport = useAdminCan('reports.export');
    const canViewServices = useAdminCan('services.view');
    const canViewArtisans = useAdminCan('artisans.view');
    const [dateFrom, setDateFrom] = useState(defaults.date_from);
    const [dateTo, setDateTo] = useState(defaults.date_to);

    const querySuffix = useMemo(() => {
        const p = new URLSearchParams();
        if (dateFrom) p.set('date_from', dateFrom);
        if (dateTo) p.set('date_to', dateTo);
        const s = p.toString();

        return s ? `?${s}` : '';
    }, [dateFrom, dateTo]);

    const applyProfileStatus = (profileStatus: string) => {
        const trimmed: Record<string, string> = {};
        if (profileStatus) {
            trimmed.profile_status = profileStatus;
        }
        router.get('/admin/reports', trimmed, { preserveScroll: true, replace: true });
    };

    return (
        <AdminLayout title="Reports">
            {canViewServices ? (
                <div className="mb-8">
                    <ReportNavCard
                        title="Marketplace coverage"
                        description="Toggle which states are active for bookings and location pickers."
                        href="/admin/marketplace-coverage"
                    />
                </div>
            ) : null}

            <div className="mb-8 grid gap-6 xl:grid-cols-2">
                <ArtisanStatsGroup
                    title="Artisans by service"
                    description="Distinct artisan profiles with an active offering for each catalog service."
                    rows={artisan_stats.by_service}
                    profileStatus={artisan_stats.profile_status}
                    onProfileStatusChange={applyProfileStatus}
                    canDrillDown={canViewArtisans}
                    buildHref={(row) =>
                        artisansDrillHref({
                            service_id: row.id,
                            profile_status: artisan_stats.profile_status || undefined,
                        })
                    }
                />
                <ArtisanStatsGroup
                    title="Artisans by state"
                    description="Artisan profiles grouped by base state (location on profile)."
                    rows={artisan_stats.by_state}
                    profileStatus={artisan_stats.profile_status}
                    onProfileStatusChange={applyProfileStatus}
                    canDrillDown={canViewArtisans}
                    buildHref={(row) =>
                        artisansDrillHref({
                            base_state_id: row.id,
                            profile_status: artisan_stats.profile_status || undefined,
                        })
                    }
                />
            </div>

            <div className="mb-8 rounded-xl border border-neutral-200 bg-white p-6 shadow-sm">
                <h2 className="text-lg font-semibold text-neutral-900">Export range</h2>
                <p className="mt-1 text-sm text-neutral-600">Applied to CSV downloads below (job creation date for jobs; customer signups for users; artisan created/updated for artisans).</p>
                <div className="mt-4 flex flex-wrap items-end gap-4">
                    <div className="flex flex-col gap-1">
                        <label className="text-xs font-medium uppercase text-neutral-600" htmlFor="rep-from">
                            From
                        </label>
                        <input
                            id="rep-from"
                            type="date"
                            value={dateFrom}
                            onChange={(e) => setDateFrom(e.target.value)}
                            className="rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                        />
                    </div>
                    <div className="flex flex-col gap-1">
                        <label className="text-xs font-medium uppercase text-neutral-600" htmlFor="rep-to">
                            To
                        </label>
                        <input
                            id="rep-to"
                            type="date"
                            value={dateTo}
                            onChange={(e) => setDateTo(e.target.value)}
                            className="rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                        />
                    </div>
                </div>
            </div>

            <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <ExportCard
                    title="Jobs"
                    description="Operational jobs created in the range: parties, service, agreed price, timestamps."
                    href={`/admin/reports/export/jobs${querySuffix}`}
                    disabled={!canExport}
                />
                <ExportCard
                    title="Artisans"
                    description="Profiles created or updated in the range: location, tier, service count."
                    href={`/admin/reports/export/artisans${querySuffix}`}
                    disabled={!canExport}
                />
                <ExportCard
                    title="Customers"
                    description="Customer accounts created in the range (default address locality when available)."
                    href={`/admin/reports/export/customers${querySuffix}`}
                    disabled={!canExport}
                />
            </div>

            {!canExport ? (
                <p className="mt-6 text-sm text-neutral-600">You can view this page, but CSV export requires the reports export permission.</p>
            ) : null}
        </AdminLayout>
    );
}

function artisansDrillHref(params: {
    service_id?: number;
    base_state_id?: number;
    profile_status?: string;
}): string {
    const p = new URLSearchParams();
    if (params.service_id) {
        p.set('service_id', String(params.service_id));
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

function ArtisanStatsGroup({
    title,
    description,
    rows,
    profileStatus,
    onProfileStatusChange,
    canDrillDown,
    buildHref,
}: {
    title: string;
    description: string;
    rows: StatRow[];
    profileStatus: string;
    onProfileStatusChange: (value: string) => void;
    canDrillDown: boolean;
    buildHref: (row: StatRow) => string;
}) {
    const total = rows.reduce((sum, row) => sum + row.total, 0);

    return (
        <section className="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm">
            <div className="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 className="text-lg font-semibold text-neutral-900">{title}</h2>
                    <p className="mt-1 text-sm text-neutral-600">{description}</p>
                    <p className="mt-2 text-sm font-medium text-neutral-800">{total.toLocaleString()} artisans total</p>
                </div>
                <div className="flex flex-col gap-1">
                    <label className="text-xs font-medium uppercase text-neutral-600">Profile status</label>
                    <select
                        value={profileStatus}
                        className="rounded-lg border border-neutral-300 px-3 py-2 text-sm capitalize"
                        onChange={(e) => onProfileStatusChange(e.target.value)}
                    >
                        {PROFILE_STATUS_OPTIONS.map((opt) => (
                            <option key={opt.value || 'all'} value={opt.value}>
                                {opt.label}
                            </option>
                        ))}
                    </select>
                </div>
            </div>

            <div className="mt-4 overflow-auto rounded-lg border border-neutral-200">
                <table className="min-w-full divide-y text-sm">
                    <thead className="bg-neutral-50 text-left text-[11px] font-semibold uppercase tracking-wide text-neutral-600">
                        <tr>
                            <th className="px-4 py-3">Name</th>
                            <th className="px-4 py-3 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-neutral-100">
                        {rows.length === 0 ? (
                            <tr>
                                <td colSpan={2} className="px-4 py-8 text-center text-neutral-500">
                                    No artisans match this filter.
                                </td>
                            </tr>
                        ) : (
                            rows.map((row) => (
                                <tr key={row.id} className="hover:bg-neutral-50">
                                    <td className="px-4 py-3">
                                        {canDrillDown ? (
                                            <Link href={buildHref(row)} prefetch className="font-medium text-brand hover:underline">
                                                {row.name}
                                            </Link>
                                        ) : (
                                            <span className="font-medium text-neutral-900">{row.name}</span>
                                        )}
                                    </td>
                                    <td className="px-4 py-3 text-right tabular-nums font-semibold text-neutral-900">
                                        {canDrillDown ? (
                                            <Link href={buildHref(row)} prefetch className="text-brand hover:underline">
                                                {row.total.toLocaleString()}
                                            </Link>
                                        ) : (
                                            row.total.toLocaleString()
                                        )}
                                    </td>
                                </tr>
                            ))
                        )}
                    </tbody>
                </table>
            </div>

            {!canDrillDown ? (
                <p className="mt-3 text-xs text-neutral-500">Drill-down to the artisan list requires the artisans view permission.</p>
            ) : null}
        </section>
    );
}

function ExportCard({ title, description, href, disabled }: { title: string; description: string; href: string; disabled: boolean }) {
    return (
        <div className="flex flex-col rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
            <h3 className="text-base font-semibold text-neutral-900">{title}</h3>
            <p className="mt-2 flex-1 text-sm text-neutral-600">{description}</p>
            {disabled ? (
                <span className="mt-4 inline-flex rounded-lg border border-neutral-200 bg-neutral-50 px-3 py-2 text-sm font-semibold text-neutral-400">Export CSV</span>
            ) : (
                <a
                    href={href}
                    className="mt-4 inline-flex justify-center rounded-lg border border-brand bg-brand px-3 py-2 text-sm font-semibold text-white shadow-sm hover:opacity-95"
                >
                    Export CSV
                </a>
            )}
        </div>
    );
}

function ReportNavCard({ title, description, href }: { title: string; description: string; href: string }) {
    return (
        <Link
            href={href}
            className="flex flex-col rounded-xl border border-neutral-200 bg-white p-5 shadow-sm transition hover:border-brand/40 hover:shadow-md"
        >
            <h3 className="text-base font-semibold text-neutral-900">{title}</h3>
            <p className="mt-2 flex-1 text-sm text-neutral-600">{description}</p>
            <span className="mt-4 text-sm font-semibold text-brand">Open →</span>
        </Link>
    );
}
