import { Link, router } from '@inertiajs/react';

import StatusBadge from '@/components/admin/StatusBadge';
import AdminLayout from '@/Layouts/AdminLayout';

type PlanPayload = {
    uuid: string;
    status: string;
    status_label: string;
    frequency: string;
    billing_frequency: string;
    agreed_price: string;
    billing_amount: string | null;
    next_occurrence_date: string | null;
    next_billing_date: string | null;
    anchor_date: string | null;
    preferred_time: string | null;
    auto_confirm: boolean;
    auto_payment: boolean;
    allow_artisan_replacement: boolean;
    total_occurrences: number;
    stopped_reason: string | null;
    created_at: string | null;
    customer?: { id: number; name: string; phone: string } | null;
    service?: { id: number; name: string } | null;
    service_category?: { name: string } | null;
    preferred_artisan?: { id: number; name: string } | null;
    original_job?: { id: number; uuid: string; title: string | null } | null;
    location: {
        label?: string | null;
        street_address?: string | null;
        state?: string | null;
        lga?: string | null;
        area?: string | null;
    };
    occurrences: Array<{
        id: number;
        scheduled_for: string | null;
        status: string;
        job?: { id: number; uuid: string; title: string | null; status: string } | null;
    }>;
    dispatches: Array<{
        id: number;
        status: string;
        artisan?: { id: number; name: string } | null;
        created_at: string | null;
    }>;
};

export default function Show({ plan }: { plan: PlanPayload }) {
    return (
        <AdminLayout title="Recurring booking">
            <div className="mb-6 flex flex-wrap items-start justify-between gap-4 rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                <div>
                    <div className="mb-2 flex flex-wrap items-center gap-2">
                        <StatusBadge raw={plan.status} />
                        <span className="rounded-full bg-neutral-100 px-2 py-0.5 text-[11px] font-semibold uppercase text-neutral-600">
                            {plan.frequency.replace(/_/g, ' ')}
                        </span>
                    </div>
                    <h1 className="text-xl font-semibold text-neutral-950">{plan.service?.name ?? 'Recurring plan'}</h1>
                    <p className="mt-1 text-xs text-neutral-600">
                        {plan.customer?.name ?? '—'} · {plan.customer?.phone ?? ''}
                    </p>
                </div>
                <button type="button" className="text-xs font-semibold text-brand underline" onClick={() => router.visit('/admin/collections/recurring-bookings')}>
                    ← Back to list
                </button>
            </div>

            <div className="grid gap-6 lg:grid-cols-2">
                <DetailSection title="Schedule">
                    <Detail label="Next occurrence" value={plan.next_occurrence_date ?? '—'} />
                    <Detail label="Anchor date" value={plan.anchor_date ?? '—'} />
                    <Detail label="Preferred time" value={plan.preferred_time ?? '—'} />
                    <Detail label="Total occurrences" value={String(plan.total_occurrences)} />
                    <Detail label="Auto confirm" value={plan.auto_confirm ? 'Yes' : 'No'} />
                    <Detail label="Auto payment" value={plan.auto_payment ? 'Yes' : 'No'} />
                </DetailSection>

                <DetailSection title="Billing">
                    <Detail label="Agreed price" value={`₦${Number(plan.agreed_price).toLocaleString()}`} />
                    <Detail label="Billing amount" value={plan.billing_amount ? `₦${Number(plan.billing_amount).toLocaleString()}` : '—'} />
                    <Detail label="Billing frequency" value={plan.billing_frequency.replace(/_/g, ' ')} />
                    <Detail label="Next billing date" value={plan.next_billing_date ?? '—'} />
                    <Detail label="Preferred artisan" value={plan.preferred_artisan?.name ?? '—'} />
                    {plan.original_job ? (
                        <Detail
                            label="Original job"
                            value={
                                <Link href={`/admin/jobs/${plan.original_job.id}`} className="text-brand hover:underline">
                                    {plan.original_job.title ?? `#${plan.original_job.id}`}
                                </Link>
                            }
                        />
                    ) : null}
                </DetailSection>

                <DetailSection title="Location">
                    <Detail label="Label" value={plan.location.label ?? '—'} />
                    <Detail label="Address" value={plan.location.street_address ?? '—'} />
                    <Detail label="Area" value={plan.location.area ?? '—'} />
                    <Detail label="LGA · State" value={[plan.location.lga, plan.location.state].filter(Boolean).join(' · ') || '—'} />
                </DetailSection>

                {plan.stopped_reason ? (
                    <DetailSection title="Stopped">
                        <Detail label="Reason" value={plan.stopped_reason} />
                    </DetailSection>
                ) : null}
            </div>

            <section className="mt-6 rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                <h2 className="text-sm font-semibold uppercase tracking-wide text-neutral-600">Upcoming occurrences</h2>
                <div className="mt-4 overflow-auto">
                    <table className="min-w-full divide-y text-sm">
                        <thead className="bg-neutral-50 text-left text-[11px] font-semibold uppercase text-neutral-600">
                            <tr>
                                <th className="px-3 py-2">Scheduled</th>
                                <th className="px-3 py-2">Status</th>
                                <th className="px-3 py-2">Spawned job</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {plan.occurrences.map((row) => (
                                <tr key={row.id}>
                                    <td className="px-3 py-2">{row.scheduled_for ?? '—'}</td>
                                    <td className="px-3 py-2">
                                        <StatusBadge raw={row.status} />
                                    </td>
                                    <td className="px-3 py-2">
                                        {row.job ? (
                                            <Link href={`/admin/jobs/${row.job.id}`} className="text-brand hover:underline">
                                                {row.job.title ?? `#${row.job.id}`}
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
        </AdminLayout>
    );
}

function DetailSection({ title, children }: { title: string; children: React.ReactNode }) {
    return (
        <section className="rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
            <h2 className="text-sm font-semibold uppercase tracking-wide text-neutral-600">{title}</h2>
            <dl className="mt-4 space-y-3">{children}</dl>
        </section>
    );
}

function Detail({ label, value }: { label: string; value: React.ReactNode }) {
    return (
        <div>
            <dt className="text-[11px] font-semibold uppercase text-neutral-500">{label}</dt>
            <dd className="mt-0.5 text-sm text-neutral-900">{value}</dd>
        </div>
    );
}
