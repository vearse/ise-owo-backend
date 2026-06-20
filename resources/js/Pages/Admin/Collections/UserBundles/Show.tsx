import { Link, router } from '@inertiajs/react';

import StatusBadge from '@/components/admin/StatusBadge';
import AdminLayout from '@/Layouts/AdminLayout';

type BundlePayload = {
    uuid: string;
    name: string;
    description: string | null;
    status: string;
    status_label: string;
    managed_by_platform: boolean;
    enable_customer_tracking: boolean;
    event_scheduled_date: string | null;
    event_scheduled_time: string | null;
    created_at: string | null;
    customer?: { id: number; name: string; phone: string } | null;
    template?: { id: number; name: string; slug: string } | null;
    tier?: { id: number; name: string; price: string } | null;
    location: { label?: string | null; street_address?: string | null };
    items: Array<{
        id: number;
        step_order: number;
        is_enabled: boolean;
        scheduled_date: string | null;
        scheduled_time: string | null;
        service?: { id: number; name: string };
        job?: { id: number; uuid: string; title: string | null; status: string } | null;
    }>;
    jobs: Array<{ id: number; uuid: string; title: string | null; status: string }>;
};

export default function Show({ bundle }: { bundle: BundlePayload }) {
    return (
        <AdminLayout title={bundle.name}>
            <div className="mb-6 flex flex-wrap items-start justify-between gap-4 rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                <div>
                    <div className="mb-2 flex flex-wrap items-center gap-2">
                        <StatusBadge raw={bundle.status} />
                        {bundle.template ? (
                            <span className="rounded-full bg-neutral-100 px-2 py-0.5 text-[11px] font-semibold text-neutral-600">{bundle.template.name}</span>
                        ) : null}
                    </div>
                    <h1 className="text-xl font-semibold text-neutral-950">{bundle.name}</h1>
                    <p className="mt-1 text-xs text-neutral-600">
                        {bundle.customer?.name ?? '—'} · {bundle.customer?.phone ?? ''}
                    </p>
                </div>
                <button type="button" className="text-xs font-semibold text-brand underline" onClick={() => router.visit('/admin/collections/user-bundles')}>
                    ← Back to list
                </button>
            </div>

            <BundleDetailSections bundle={bundle} />
        </AdminLayout>
    );
}

export function BundleDetailSections({ bundle }: { bundle: BundlePayload }) {
    return (
        <>
            <div className="grid gap-6 lg:grid-cols-2">
                <section className="rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                    <h2 className="text-sm font-semibold uppercase tracking-wide text-neutral-600">Overview</h2>
                    <dl className="mt-4 space-y-3 text-sm">
                        <Detail label="Event date" value={`${bundle.event_scheduled_date ?? '—'}${bundle.event_scheduled_time ? ` · ${bundle.event_scheduled_time}` : ''}`} />
                        <Detail label="Tier" value={bundle.tier ? `${bundle.tier.name} · ₦${Number(bundle.tier.price).toLocaleString()}` : '—'} />
                        <Detail label="Customer tracking" value={bundle.enable_customer_tracking ? 'Enabled' : 'Disabled'} />
                        <Detail label="Location" value={bundle.location.label ?? bundle.location.street_address ?? '—'} />
                        {bundle.description ? <Detail label="Description" value={bundle.description} /> : null}
                    </dl>
                </section>

                <section className="rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                    <h2 className="text-sm font-semibold uppercase tracking-wide text-neutral-600">Linked jobs</h2>
                    <ul className="mt-4 space-y-2">
                        {bundle.jobs.length === 0 ? (
                            <li className="text-sm text-neutral-600">No jobs yet.</li>
                        ) : (
                            bundle.jobs.map((job) => (
                                <li key={job.id}>
                                    <Link href={`/admin/jobs/${job.id}`} className="text-sm font-semibold text-brand hover:underline">
                                        {job.title ?? `#${job.id}`}
                                    </Link>
                                    <span className="ml-2 text-xs capitalize text-neutral-500">{job.status.replace(/_/g, ' ')}</span>
                                </li>
                            ))
                        )}
                    </ul>
                </section>
            </div>

            <section className="mt-6 rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                <h2 className="text-sm font-semibold uppercase tracking-wide text-neutral-600">Collection steps</h2>
                <div className="mt-4 overflow-auto">
                    <table className="min-w-full divide-y text-sm">
                        <thead className="bg-neutral-50 text-left text-[11px] font-semibold uppercase text-neutral-600">
                            <tr>
                                <th className="px-3 py-2">Step</th>
                                <th className="px-3 py-2">Service</th>
                                <th className="px-3 py-2">Scheduled</th>
                                <th className="px-3 py-2">Job</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {bundle.items.map((item) => (
                                <tr key={item.id}>
                                    <td className="px-3 py-2">{item.step_order}</td>
                                    <td className="px-3 py-2">
                                        {item.service?.name ?? '—'}
                                        {!item.is_enabled ? <span className="ml-2 text-[10px] uppercase text-neutral-400">Disabled</span> : null}
                                    </td>
                                    <td className="px-3 py-2 text-xs">
                                        {item.scheduled_date ?? '—'}
                                        {item.scheduled_time ? ` · ${item.scheduled_time}` : ''}
                                    </td>
                                    <td className="px-3 py-2">
                                        {item.job ? (
                                            <Link href={`/admin/jobs/${item.job.id}`} className="text-brand hover:underline">
                                                {item.job.title ?? `#${item.job.id}`}
                                            </Link>
                                        ) : (
                                            '—'
                                        )}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </section>
        </>
    );
}

function Detail({ label, value }: { label: string; value: React.ReactNode }) {
    return (
        <div>
            <dt className="text-[11px] font-semibold uppercase text-neutral-500">{label}</dt>
            <dd className="mt-0.5 text-neutral-900">{value}</dd>
        </div>
    );
}
