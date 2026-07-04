import { Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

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
        job?: {
            id: number;
            uuid: string;
            title: string | null;
            status: string;
            can_admin_cancel?: boolean;
        } | null;
    }>;
    dispatches: Array<{
        id: number;
        status: string;
        artisan?: { id: number; name: string } | null;
        created_at: string | null;
    }>;
};

function CancelRecurringJobButton({ jobId }: { jobId: number }) {
    const form = useForm({ note: '' });
    const [open, setOpen] = useState(false);

    const submit = () => {
        form.post(`/admin/jobs/${jobId}/cancel`, {
            preserveScroll: true,
            onSuccess: () => {
                setOpen(false);
                form.reset();
            },
        });
    };

    if (!open) {
        return (
            <button
                type="button"
                className="ml-2 text-xs font-semibold text-red-700 hover:underline"
                onClick={() => setOpen(true)}
            >
                Cancel job
            </button>
        );
    }

    return (
        <span className="ml-2 inline-flex flex-col gap-1">
            <textarea
                className="w-48 rounded border border-neutral-300 px-2 py-1 text-xs"
                rows={2}
                placeholder="Note (optional)"
                value={form.data.note}
                onChange={(e) => form.setData('note', e.target.value)}
            />
            <span className="flex gap-2">
                <button
                    type="button"
                    disabled={form.processing}
                    className="text-xs font-semibold text-red-700 hover:underline disabled:opacity-60"
                    onClick={() => submit()}
                >
                    {form.processing ? 'Cancelling…' : 'Confirm'}
                </button>
                <button type="button" className="text-xs text-neutral-600 hover:underline" onClick={() => setOpen(false)}>
                    Dismiss
                </button>
            </span>
        </span>
    );
}

function CancelRecurringPlanSection({ planUuid }: { planUuid: string }) {
    const form = useForm({ note: '' });
    const [open, setOpen] = useState(false);

    const submit = () => {
        form.post(`/admin/collections/recurring-bookings/${planUuid}/cancel`, {
            preserveScroll: true,
            onSuccess: () => {
                setOpen(false);
                form.reset();
            },
        });
    };

    return (
        <section className="mt-6 rounded-xl border border-red-200 bg-red-50/40 p-5 shadow-sm">
            <h2 className="text-sm font-bold uppercase tracking-wide text-red-900">Cancel recurring booking</h2>
            <p className="mt-2 text-sm text-neutral-700">
                Stops the schedule and cancels open occurrences and their spawned jobs where applicable.
            </p>
            {!open ? (
                <button
                    type="button"
                    onClick={() => setOpen(true)}
                    className="mt-4 rounded-lg border border-red-300 bg-white px-4 py-2 text-sm font-semibold text-red-800 hover:bg-red-50"
                >
                    Cancel recurring booking…
                </button>
            ) : (
                <div className="mt-4 space-y-3">
                    <label className="block text-xs font-semibold uppercase text-neutral-500">
                        Internal note (optional)
                        <textarea
                            className="mt-1 w-full max-w-md rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                            rows={3}
                            value={form.data.note}
                            onChange={(e) => form.setData('note', e.target.value)}
                        />
                    </label>
                    <div className="flex gap-2">
                        <button
                            type="button"
                            disabled={form.processing}
                            className="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700 disabled:opacity-60"
                            onClick={() => submit()}
                        >
                            {form.processing ? 'Cancelling…' : 'Confirm cancellation'}
                        </button>
                        <button
                            type="button"
                            className="rounded-lg border border-neutral-300 px-4 py-2 text-sm font-semibold text-neutral-800 hover:bg-neutral-50"
                            onClick={() => setOpen(false)}
                        >
                            Keep active
                        </button>
                    </div>
                </div>
            )}
        </section>
    );
}

export default function Show({ plan, canAdminCancelPlan = false }: { plan: PlanPayload; canAdminCancelPlan?: boolean }) {
    return (
        <AdminLayout title="Recurring booking">
            <div className="mb-6 flex flex-wrap items-start justify-between gap-4 rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                <div>
                    <div className="mb-2 flex flex-wrap items-center gap-2">
                        <StatusBadge raw={plan.status} />
                        <span className="rounded-full bg-neutral-100 px-2 py-0.5 text-[11px] font-semibold uppercase text-neutral-600">
                            {(plan.frequency ?? '').replace(/_/g, ' ') || '—'}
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
                    <Detail label="Billing frequency" value={(plan.billing_frequency ?? '').replace(/_/g, ' ') || '—'} />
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
                                            <>
                                                <Link href={`/admin/jobs/${row.job.id}`} className="text-brand hover:underline">
                                                    {row.job.title ?? `#${row.job.id}`}
                                                </Link>
                                                {row.job.can_admin_cancel ? <CancelRecurringJobButton jobId={row.job.id} /> : null}
                                            </>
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

            {canAdminCancelPlan ? <CancelRecurringPlanSection planUuid={plan.uuid} /> : null}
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
