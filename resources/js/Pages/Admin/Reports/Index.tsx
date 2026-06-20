import { Link } from '@inertiajs/react';
import { useMemo, useState } from 'react';

import AdminLayout from '@/Layouts/AdminLayout';
import { useAdminCan } from '@/hooks/useAdminCan';

type Props = {
    defaults: { date_from: string; date_to: string };
};

export default function Index({ defaults }: Props) {
    const canExport = useAdminCan('reports.export');
    const canViewServices = useAdminCan('services.view');
    const [dateFrom, setDateFrom] = useState(defaults.date_from);
    const [dateTo, setDateTo] = useState(defaults.date_to);

    const querySuffix = useMemo(() => {
        const p = new URLSearchParams();
        if (dateFrom) p.set('date_from', dateFrom);
        if (dateTo) p.set('date_to', dateTo);
        const s = p.toString();

        return s ? `?${s}` : '';
    }, [dateFrom, dateTo]);

    return (
        <AdminLayout title="Reports">
            {canViewServices ? (
                <div className="mb-8 grid gap-4 md:grid-cols-2">
                    <ReportNavCard
                        title="Marketplace coverage"
                        description="Toggle which states are active for bookings and location pickers."
                        href="/admin/marketplace-coverage"
                    />
                    <ReportNavCard
                        title="Ise Owo bundles"
                        description="Manage platform bundle templates and the services included in each collection."
                        href="/admin/reports/ise-owo-bundles"
                    />
                </div>
            ) : null}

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
