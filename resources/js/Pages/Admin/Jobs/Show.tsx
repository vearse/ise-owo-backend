import { Link, useForm } from '@inertiajs/react';
import { useMemo, useState, type ReactNode } from 'react';

import StatusBadge from '@/components/admin/StatusBadge';
import AuditLogTimeline, { type AuditLogRow } from '@/components/admin/AuditLogTimeline';
import AdminLayout from '@/Layouts/AdminLayout';
import { useAdminCan } from '@/hooks/useAdminCan';

function stringifyStatus(raw: unknown): string {
    if (raw && typeof raw === 'object' && 'value' in raw) {
        return String((raw as { value?: unknown }).value ?? '');
    }

    return String(raw ?? '').toLowerCase();
}

function naira(amount: unknown): string {
    if (amount === null || amount === '' || typeof amount === 'undefined') {
        return '—';
    }

    try {
        return `₦${Number(amount).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
    } catch {
        return String(amount);
    }
}

type SosLoc = {
    latitude: string;
    longitude: string;
    accuracy: string | null;
    recorded_at: string | null;
};

type SosAlert = {
    uuid: string;
    role: string;
    started_at: string | null;
    ended_at: string | null;
    last_latitude: string | null;
    last_longitude: string | null;
    last_accuracy: string | null;
    admin_notes: string | null;
    acknowledged_at: string | null;
    acknowledged_by_admin: { name?: string } | null;
    raised_by: { name?: string; phone?: string } | null;
    locations: SosLoc[];
};

type TimelineEvent = {
    id: number;
    created_at: string | null;
    event: string;
    event_label: string;
    from_status: unknown;
    to_status: unknown;
    metadata: Record<string, unknown>;
    actor: { id: number; name: string; user_type?: string | null } | null;
};

type DisputeBrief = {
    uuid: string;
    title?: string | null;
    status: string;
    created_at: string | null;
};

type DispatchOfferBrief = {
    id: number;
    status: string;
    sent_at: string | null;
    responded_at: string | null;
    expires_at: string | null;
    rejection_reason: string | null;
    artisan: { id?: number | null; name?: string | null; phone?: string | null };
};

type ReviewSummary = {
    rating: number | string | null;
    comment?: string | null;
    artisan_response?: string | null;
    created_at: string | null;
};

type CancellationPayload = {
    cancellation_reason?: string | null;
    cancellation_reason_code?: string | null;
    cancellation_party?: string | null;
    cancellation_note?: string | null;
    cancelled_at?: string | null;
    cancelled_by_name?: string | null;
    cancelled_by_display?: string | null;
    cancelled_by_source?: 'user' | 'admin' | 'system' | 'unknown' | null;
    initiated_by_label?: string | null;
    admin_cancelled_by_name?: string | null;
};

function AdminJobActionSection({
    jobId,
    statusLabel,
    isCancelled,
    canCancel,
    canComplete,
    canRestore,
    canRedispatch,
}: {
    jobId: number;
    statusLabel: string;
    isCancelled: boolean;
    canCancel: boolean;
    canComplete: boolean;
    canRestore: boolean;
    canRedispatch: boolean;
}) {
    const [dialog, setDialog] = useState<'cancel' | 'complete' | 'restore' | null>(null);
    const form = useForm({ note: '' });
    const redispatchForm = useForm({});

    const submit = () => {
        const url =
            dialog === 'complete'
                ? `/admin/jobs/${jobId}/complete`
                : dialog === 'restore'
                  ? `/admin/jobs/${jobId}/restore`
                  : `/admin/jobs/${jobId}/cancel`;
        form.post(url, {
            preserveScroll: true,
            onSuccess: () => {
                setDialog(null);
                form.reset();
            },
        });
    };

    const dialogTitle =
        dialog === 'complete'
            ? 'Complete this booking?'
            : dialog === 'restore'
              ? 'Restore this booking?'
              : 'Cancel this booking?';
    const dialogBody =
        dialog === 'complete'
            ? 'Marks the booking complete immediately. Customer and artisan receive completion notifications when applicable. Artisan earnings are recorded as for a normal completion.'
            : dialog === 'restore'
              ? 'This will restore the booking silently and will not send customer or artisan notifications.'
              : 'This cannot be undone. Both parties will be notified that the platform cancelled the job.';
    const confirmLabel =
        form.processing
            ? dialog === 'complete'
                ? 'Completing…'
                : dialog === 'restore'
                  ? 'Restoring…'
                  : 'Cancelling…'
            : dialog === 'complete'
              ? 'Confirm completion'
              : dialog === 'restore'
                ? 'Confirm restore'
                : 'Confirm cancellation';
    const confirmClass =
        dialog === 'complete' || dialog === 'restore'
            ? 'bg-emerald-600 hover:bg-emerald-700'
            : 'bg-red-600 hover:bg-red-700';

    return (
        <>
            {(canCancel || canComplete || canRestore) ? (
                <section className="rounded-xl border border-red-200 bg-red-50/40 p-5 shadow-sm">
                    <h2 className="text-sm font-bold uppercase tracking-wide text-red-900">
                        {canRestore && isCancelled ? 'Restore booking' : 'Booking actions'}
                    </h2>
                    <p className="mt-2 text-sm text-neutral-700">
                        {canRestore && isCancelled
                            ? 'Reopen this booking silently from the cancelled state without notifying the customer or artisan.'
                            : `Ends or completes this booking for dispatching or active fulfillment states (${statusLabel}). Customer and artisan receive notifications when applicable.`}
                    </p>
                    <div className="mt-4 flex flex-wrap gap-2">
                        {canRestore && isCancelled ? (
                            <button
                                type="button"
                                onClick={() => setDialog('restore')}
                                className="rounded-lg border border-emerald-300 bg-white px-4 py-2 text-sm font-semibold text-emerald-800 hover:bg-emerald-50"
                            >
                                Restore booking…
                            </button>
                        ) : (
                            <>
                                {canCancel ? (
                                    <button
                                        type="button"
                                        onClick={() => setDialog('cancel')}
                                        className="rounded-lg border border-red-300 bg-white px-4 py-2 text-sm font-semibold text-red-800 hover:bg-red-50"
                                    >
                                        Cancel booking…
                                    </button>
                                ) : null}
                                {canComplete ? (
                                    <button
                                        type="button"
                                        onClick={() => setDialog('complete')}
                                        className="rounded-lg border border-emerald-300 bg-white px-4 py-2 text-sm font-semibold text-emerald-800 hover:bg-emerald-50"
                                    >
                                        Complete job…
                                    </button>
                                ) : null}
                            </>
                        )}
                    </div>
                </section>
            ) : null}

            {canRedispatch ? (
                <section className="rounded-xl border border-sky-200 bg-sky-50/40 p-5 shadow-sm">
                    <h2 className="text-sm font-bold uppercase tracking-wide text-sky-900">Redispatch for new artisans</h2>
                    <p className="mt-2 text-sm text-neutral-700">
                        Reopen this published booking for fresh dispatch offers so a new artisan can pick it up.
                    </p>
                    <button
                        type="button"
                        onClick={() => redispatchForm.post(`/admin/jobs/${jobId}/redispatch`, { preserveScroll: true })}
                        className="mt-4 inline-flex rounded-lg border border-sky-300 bg-white px-4 py-2 text-sm font-semibold text-sky-800 hover:bg-sky-50"
                    >
                        {redispatchForm.processing ? 'Reopening…' : 'Reopen for dispatch'}
                    </button>
                </section>
            ) : null}

            {dialog ? (
                <div
                    className="fixed inset-0 z-50 flex items-end justify-center bg-black/40 p-4 sm:items-center"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="admin-job-action-title"
                >
                    <div className="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                        <h3 id="admin-job-action-title" className="text-lg font-semibold text-neutral-900">
                            {dialogTitle}
                        </h3>
                        <p className="mt-2 text-sm text-neutral-600">{dialogBody}</p>
                        <label className="mt-4 block text-xs font-semibold uppercase text-neutral-500">
                            Internal note (optional)
                            <textarea
                                className="mt-1 w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm text-neutral-900 shadow-sm"
                                rows={3}
                                value={form.data.note}
                                onChange={(e) => form.setData('note', e.target.value)}
                                placeholder="Reason for ops team…"
                            />
                        </label>
                        {form.errors.note ? <p className="mt-1 text-xs text-red-700">{form.errors.note}</p> : null}
                        <div className="mt-6 flex justify-end gap-2">
                            <button
                                type="button"
                                className="rounded-lg border border-neutral-300 px-4 py-2 text-sm font-semibold text-neutral-800 hover:bg-neutral-50"
                                onClick={() => {
                                    setDialog(null);
                                    form.reset();
                                }}
                            >
                                Keep booking
                            </button>
                            <button
                                type="button"
                                disabled={form.processing}
                                className={`rounded-lg px-4 py-2 text-sm font-semibold text-white shadow-sm disabled:opacity-60 ${confirmClass}`}
                                onClick={() => submit()}
                            >
                                {confirmLabel}
                            </button>
                        </div>
                    </div>
                </div>
            ) : null}
        </>
    );
}

function CopyUuidButton({ uuid }: { uuid: string }) {
    const [ok, setOk] = useState(false);

    const onCopy = async () => {
        try {
            await navigator.clipboard.writeText(uuid);
            setOk(true);
            setTimeout(() => setOk(false), 1600);
        } catch {
            /* ignore */
        }
    };

    return (
        <button type="button" onClick={() => void onCopy()} className="rounded border border-neutral-200 px-2 py-1 text-[11px] font-semibold text-neutral-700 hover:bg-neutral-50">
            {ok ? 'Copied' : 'Copy UUID'}
        </button>
    );
}

function JobParties({
    job,
    canUsers,
    canArtisans,
}: {
    job: Record<string, unknown>;
    canUsers: boolean;
    canArtisans: boolean;
}) {
    const customer = job.customer as { id?: number; name?: string | null; phone?: string | null } | undefined;
    const artisan = job.artisan as {
        id?: number | null;
        name?: string | null;
        phone?: string | null;
        artisan_profile?: { id?: number };
    } | null;

    const profileId =
        artisan?.artisan_profile && typeof artisan.artisan_profile?.id === 'number' ? artisan.artisan_profile.id : null;

    return (
        <div className="grid gap-4 sm:grid-cols-2">
            <article className="rounded-lg border border-neutral-100 bg-neutral-50/70 p-4">
                <h3 className="text-[11px] font-bold uppercase text-neutral-500">Customer</h3>
                <p className="mt-2 text-sm font-semibold text-neutral-900">{customer?.name ?? '—'}</p>
                <p className="text-xs text-neutral-700">{customer?.phone ? `📞 ${customer.phone}` : 'Phone —'}</p>
                {customer?.id != null && canUsers ? (
                    <Link href={`/admin/users/${customer.id}`} prefetch className="mt-2 inline-block text-xs font-semibold text-brand hover:underline">
                        Open profile
                    </Link>
                ) : null}
            </article>
            <article className="rounded-lg border border-neutral-100 bg-neutral-50/70 p-4">
                <h3 className="text-[11px] font-bold uppercase text-neutral-500">Artisan</h3>
                <p className="mt-2 text-sm font-semibold text-neutral-900">{artisan?.name ?? 'Unassigned / broadcast'}</p>
                <p className="text-xs text-neutral-700">{artisan?.phone ? `📞 ${artisan.phone}` : 'Phone —'}</p>
                {profileId != null && canArtisans ? (
                    <Link href={`/admin/artisans/${profileId}`} prefetch className="mt-2 inline-block text-xs font-semibold text-brand hover:underline">
                        Open artisan profile
                    </Link>
                ) : null}
            </article>
        </div>
    );
}

function JobStatusRibbon({
    job,
    disputes,
    canDispatch,
    jobId,
}: {
    job: Record<string, unknown>;
    disputes: DisputeBrief[];
    canDispatch: boolean;
    jobId: number;
}) {
    const status = stringifyStatus(job.status);
    const pub = stringifyStatus(job.publication_status);

    const { lines, dispatchHref } = useMemo((): { lines: string[]; dispatchHref: string | null } => {
        const out: string[] = [];
        let dispatch: string | null = null;

        if (pub === 'draft') {
            out.push('Draft — publishing or QA may still be required.');
        }

        const artisanId = job.artisan_id as number | string | null | undefined;
        const unassigned = artisanId === null || artisanId === undefined || artisanId === '';

        if (['dispatching', 'pending'].includes(status) && unassigned && pub === 'published' && canDispatch) {
            out.push('This booking is awaiting assignment — use Dispatch to send offers to artisans.');
            dispatch = `/admin/dispatch?job_id=${jobId}`;
        }

        if (status === 'disputed' || disputes.length > 0) {
            out.push('Booking is in or linked to disputes — coordinate through the Disputes desk.');
        }

        return { lines: out, dispatchHref: dispatch };
    }, [job, status, pub, disputes.length, jobId, canDispatch]);

    return (
        <div className="rounded-xl border border-amber-200/70 bg-amber-50/50 p-4">
            <p className="text-[11px] font-bold uppercase tracking-wide text-amber-950">Operational checklist</p>
            <div className="mt-3 flex flex-wrap items-center gap-2">
                <span className="text-xs font-semibold text-neutral-700">Fulfillment:</span>
                <StatusBadge raw={status} />
                <span className="text-neutral-400">·</span>
                <span className="text-xs font-semibold text-neutral-700">Publication:</span>
                <StatusBadge raw={pub || 'published'} />
            </div>
            {lines.length > 0 || dispatchHref !== null ? (
                <ul className="mt-3 space-y-1 text-xs text-neutral-800">
                    {lines.map((line, idx) => (
                        <li key={idx}>• {line}</li>
                    ))}
                    {dispatchHref !== null ? (
                        <li className="font-semibold">
                            <Link href={dispatchHref} prefetch className="text-brand hover:underline">
                                Open Dispatch desk →
                            </Link>
                        </li>
                    ) : null}
                </ul>
            ) : (
                <p className="mt-3 text-xs text-neutral-600">No automatic next-step hints for this state.</p>
            )}
        </div>
    );
}

function JobTimeline({ events }: { events: TimelineEvent[] }) {
    if (events.length === 0) {
        return <p className="text-sm text-neutral-600">No lifecycle events recorded yet.</p>;
    }

    return (
        <ol className="space-y-3">
            {events.map((e) => (
                <li key={e.id} className="rounded-lg border border-neutral-100 bg-white p-3">
                    <div className="flex flex-wrap items-baseline justify-between gap-2">
                        <p className="text-sm font-semibold text-neutral-900">{e.event_label}</p>
                        <time className="text-[11px] text-neutral-500" dateTime={e.created_at ?? undefined}>
                            {e.created_at ? new Date(e.created_at).toLocaleString() : '—'}
                        </time>
                    </div>
                    <p className="mt-1 text-[11px] text-neutral-600">
                        {StringifyMaybeEnum(e.from_status)} → {StringifyMaybeEnum(e.to_status)}
                        {e.actor ? ` · ${e.actor.name}${e.actor.user_type ? ` (${e.actor.user_type})` : ''}` : ''}
                    </p>
                    {e.metadata && Object.keys(e.metadata).length > 0 ? (
                        <details className="mt-2 text-xs">
                            <summary className="cursor-pointer font-semibold text-neutral-700">Metadata</summary>
                            <pre className="mt-2 max-h-48 overflow-auto rounded bg-neutral-50 p-2 font-mono text-[11px] text-neutral-800">
                                {JSON.stringify(e.metadata, null, 2)}
                            </pre>
                        </details>
                    ) : null}
                </li>
            ))}
        </ol>
    );
}

function StringifyMaybeEnum(v: unknown): string {
    if (v === null || v === undefined || v === '') {
        return '—';
    }
    if (typeof v === 'object' && v !== null && 'value' in v) {
        return String((v as { value?: unknown }).value ?? '');
    }

    return String(v);
}

export default function Show({
    job,
    sosAlerts = [],
    jobTimeline = [],
    cancellation = null,
    disputesSummary = [],
    reviewSummary = null,
    dispatchOffers = [],
    auditLogs,
    canAdminCancel = false,
    canAdminComplete = false,
    canAdminRestore = false,
}: {
    job: Record<string, unknown>;
    sosAlerts?: SosAlert[];
    jobTimeline?: TimelineEvent[];
    cancellation?: CancellationPayload | null;
    disputesSummary?: DisputeBrief[];
    reviewSummary?: ReviewSummary | null;
    dispatchOffers?: DispatchOfferBrief[];
    auditLogs?: AuditLogRow[];
    canAdminCancel?: boolean;
    canAdminComplete?: boolean;
    canAdminRestore?: boolean;
}) {
    const jobId = job.id as number;
    const uuid = (job.uuid as string) ?? '';
    const statusLabel = stringifyStatus(job.status).replace(/_/g, ' ') || 'current';
    const canDispatch = useAdminCan('jobs.dispatch');
    const canUsers = useAdminCan('users.view');
    const canArtisans = useAdminCan('artisans.view');
    const canResolve = useAdminCan('jobs.resolve_dispute');

    const pricing = (
        <>
            <Detail label="Suggested" value={naira(job.suggested_price)} />
            <Detail label="Offered" value={naira(job.offered_price)} />
            <Detail label="Agreed" value={naira(job.agreed_price)} />
            <Detail label="Duration (h)" value={job.duration_hours != null ? `${String(job.duration_hours)} h` : '—'} />
        </>
    );

    const descRaw = typeof job.description === 'string' ? job.description.trim() : '';
    const scheduleLine = job.scheduled_at
        ? new Date(String(job.scheduled_at)).toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'short' })
        : '—';

    const country = job.country as { name?: string } | undefined;
    const countryLine = country?.name ?? '—';
    const pubDisplay = stringifyStatus(job.publication_status) || 'published';

    return (
        <AdminLayout title={(job.title as string) ?? `Job ${job.id ?? ''}`}>
            <div className="mb-6 space-y-3">
                <div className="flex flex-wrap items-center gap-3 text-sm">
                    <Link href="/admin/jobs" className="font-semibold text-brand underline">
                        ← Jobs
                    </Link>
                    {canDispatch ? (
                        <Link href={`/admin/dispatch?job_id=${jobId}`} prefetch className="text-xs font-semibold text-brand underline">
                            Dispatch desk
                        </Link>
                    ) : null}
                </div>
                <div className="flex flex-wrap items-center gap-3">
                    <span className="font-mono text-xs text-neutral-600">UUID · {uuid || '—'}</span>
                    {uuid ? <CopyUuidButton uuid={uuid} /> : null}
                </div>
            </div>

            <JobStatusRibbon job={job} disputes={disputesSummary} canDispatch={canDispatch} jobId={jobId} />

            <div className="mt-6 grid gap-4 lg:grid-cols-2">
                <section className="rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                    <h2 className="text-sm font-bold uppercase tracking-wide text-neutral-800">Where & logistics</h2>
                    <dl className="mt-4 grid gap-4 sm:grid-cols-2">
                        <Detail label="Location" value={[String(job.area ?? ''), String(job.street_address ?? '')].filter(Boolean).join(' · ') || '—'} />
                        <Detail label="Country" value={countryLine} />
                        <Detail label="Scheduled" value={scheduleLine} />
                        <Detail label="Completed at" value={job.completed_at ? new Date(String(job.completed_at)).toLocaleString() : '—'} />
                    </dl>
                </section>
                <section className="rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                    <h2 className="text-sm font-bold uppercase tracking-wide text-neutral-800">Pricing</h2>
                    <dl className="mt-4 grid gap-4 sm:grid-cols-2">{pricing}</dl>
                </section>
            </div>

            <div className="mt-6 grid gap-4 lg:grid-cols-2">
                <section className="rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                    <h2 className="text-sm font-bold uppercase tracking-wide text-neutral-800">Service</h2>
                    <dl className="mt-4 grid gap-4 sm:grid-cols-2">
                        <Detail label="Assignment mode" value={StringifyMaybeEnum(job.assignment_mode)} />
                        <Detail label="Publication" value={<StatusBadge raw={pubDisplay} />} />
                        <Detail label="Fulfillment status" value={<StatusBadge raw={stringifyStatus(job.status)} />} />
                        <Detail label="Lifecycle (raw)" value={stringifyStatus(job.status) || '—'} />
                        <Detail
                            label="Target artisan"
                            value={(job.target_artisan as { name?: string } | null)?.name ?? '—'}
                        />
                    </dl>
                </section>
                <section className="rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                    <h2 className="text-sm font-bold uppercase tracking-wide text-neutral-800">Parties</h2>
                    <div className="mt-4">
                        <JobParties job={job} canUsers={canUsers} canArtisans={canArtisans} />
                    </div>
                </section>
            </div>

            {descRaw !== '' ? <DescriptionSection text={descRaw} /> : null}

            <div className="mt-6 grid gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(280px,380px)]">
                <section className="rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                    <h2 className="text-sm font-bold uppercase tracking-wide text-neutral-800">Lifecycle timeline</h2>
                    <p className="mt-1 text-xs text-neutral-600">Operational events stamped on this booking (domain log).</p>
                    <div className="mt-4">
                        <JobTimeline events={jobTimeline} />
                    </div>
                </section>
                <div className="space-y-6">
                    {dispatchOffers.length > 0 ? (
                        <section className="rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                            <h2 className="text-sm font-bold uppercase tracking-wide text-neutral-800">Recent dispatch offers</h2>
                            <ul className="mt-4 space-y-2 text-xs">
                                {dispatchOffers.slice(0, 15).map((d) => (
                                    <li key={d.id} className="rounded border border-neutral-100 p-3">
                                        <div className="flex flex-wrap items-baseline justify-between gap-2">
                                            <span className="font-semibold text-neutral-900">{StringifyMaybeEnum(d.status)}</span>
                                            <span className="font-mono text-[10px] text-neutral-500">#{d.id}</span>
                                        </div>
                                        <p className="mt-1 text-neutral-700">{d.artisan.name ?? `User #${d.artisan.id}`}</p>
                                        <p className="mt-1 text-neutral-500">
                                            Sent {d.sent_at ? new Date(d.sent_at).toLocaleString() : '—'} · Responded{' '}
                                            {d.responded_at ? new Date(d.responded_at).toLocaleString() : '—'}
                                        </p>
                                        {d.rejection_reason ? <p className="mt-1 text-rose-900">Reject: {d.rejection_reason}</p> : null}
                                    </li>
                                ))}
                            </ul>
                        </section>
                    ) : null}

                    <section className="rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                        <div className="flex items-center justify-between gap-4">
                            <h2 className="text-sm font-bold uppercase tracking-wide text-neutral-800">Disputes</h2>
                            {disputesSummary.length > 0 && canResolve ? (
                                <span className="rounded bg-orange-50 px-2 py-1 text-[10px] font-bold uppercase text-orange-900 ring-1 ring-orange-200">
                                    Attention
                                </span>
                            ) : null}
                        </div>
                        {disputesSummary.length === 0 ? (
                            <p className="mt-3 text-sm text-neutral-600">No disputes linked.</p>
                        ) : (
                            <ul className="mt-3 space-y-2 text-sm">
                                {disputesSummary.map((d) => (
                                    <li key={d.uuid}>
                                        <Link href={`/admin/disputes/${d.uuid}`} prefetch className="font-semibold text-brand hover:underline">
                                            {d.title ?? d.uuid}{' '}
                                            <span className="text-xs capitalize text-neutral-500">
                                                ({String(d.status).replace(/_/g, ' ')},{' '}
                                                {d.created_at ? new Date(d.created_at).toLocaleDateString() : ''})
                                            </span>
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>

                    {cancellation !== null ? <CancellationSection data={cancellation} /> : null}
                    {reviewSummary !== null ? <ReviewSection data={reviewSummary} /> : null}
                </div>
            </div>

            {auditLogs !== undefined ? (
                <div className="mt-8">
                    <AuditLogTimeline
                        rows={auditLogs}
                        title="Booking audit log"
                        description="User and admin actions recorded for this booking."
                    />
                </div>
            ) : null}

            {(canAdminCancel || canAdminComplete || canAdminRestore || canDispatch) ? (
                <div className="mt-8 space-y-4">
                    <AdminJobActionSection
                        jobId={jobId}
                        statusLabel={statusLabel}
                        isCancelled={stringifyStatus(job.status) === 'cancelled'}
                        canCancel={canAdminCancel}
                        canComplete={canAdminComplete}
                        canRestore={canAdminRestore}
                        canRedispatch={
                            canDispatch
                            && stringifyStatus(job.publication_status) === 'published'
                            && ['pending', 'dispatching'].includes(stringifyStatus(job.status))
                        }
                    />
                </div>
            ) : null}

            <section className="mt-8 rounded-xl border border-rose-200 bg-rose-50/40 p-6 shadow-sm">
                <h2 className="text-sm font-bold uppercase tracking-wide text-rose-900">Safety / SOS</h2>
                <p className="mt-1 text-xs text-neutral-600">Incidents raised from the app for this booking.</p>
                {sosAlerts.length === 0 ? (
                    <p className="mt-4 text-sm text-neutral-500">No SOS records for this job.</p>
                ) : (
                    <div className="mt-4 space-y-6">
                        {sosAlerts.map((alert) => (
                            <SosAlertAdminCard key={alert.uuid} jobId={jobId} alert={alert} />
                        ))}
                    </div>
                )}
            </section>
        </AdminLayout>
    );
}

function DescriptionSection({ text }: { text: string }) {
    const [expanded, setExpanded] = useState(text.length <= 380);
    const showToggle = text.length > 380;
    const body = expanded ? text : `${text.slice(0, 380).trim()}…`;

    return (
        <section className="mt-6 rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
            <h2 className="text-sm font-bold uppercase tracking-wide text-neutral-800">Description</h2>
            <p className="mt-3 whitespace-pre-wrap text-sm text-neutral-800">{body}</p>
            {showToggle ? (
                <button type="button" onClick={() => setExpanded((v) => !v)} className="mt-2 text-xs font-semibold text-brand hover:underline">
                    {expanded ? 'Show less' : 'Show full description'}
                </button>
            ) : null}
        </section>
    );
}

function CancellationSection({ data }: { data: CancellationPayload }) {
    const sourceBadge =
        data.cancelled_by_source === 'system'
            ? 'bg-neutral-200 text-neutral-800'
            : data.cancelled_by_source === 'admin'
              ? 'bg-violet-100 text-violet-900'
              : data.cancelled_by_source === 'user'
                ? 'bg-sky-100 text-sky-900'
                : 'bg-neutral-100 text-neutral-700';

    return (
        <section className="rounded-xl border border-red-100 bg-red-50/50 p-5 shadow-sm">
            <h2 className="text-sm font-bold uppercase tracking-wide text-red-950">Cancellation</h2>
            <div className="mt-3 flex flex-wrap items-center gap-2">
                <span className={`rounded-full px-2.5 py-0.5 text-xs font-semibold uppercase ${sourceBadge}`}>
                    {data.initiated_by_label ?? data.cancellation_party ?? '—'}
                </span>
                {data.cancelled_by_source === 'system' ? (
                    <span className="text-xs text-neutral-600">Auto-cancelled by platform rules</span>
                ) : null}
            </div>
            <dl className="mt-3 space-y-2 text-xs text-neutral-800">
                <Detail label="Cancelled by" value={data.cancelled_by_display ?? data.cancelled_by_name ?? '—'} />
                <Detail label="Initiated by" value={data.initiated_by_label ?? '—'} />
                <Detail label="Reason code" value={data.cancellation_reason_code ?? '—'} />
                <Detail label="Summary" value={data.cancellation_reason ?? '—'} />
                <Detail label="Note" value={data.cancellation_note ?? '—'} />
                <Detail
                    label="Cancelled at"
                    value={data.cancelled_at ? new Date(data.cancelled_at).toLocaleString() : '—'}
                />
            </dl>
        </section>
    );
}

function ReviewSection({ data }: { data: ReviewSummary }) {
    return (
        <section className="rounded-xl border border-emerald-100 bg-emerald-50/40 p-5 shadow-sm">
            <h2 className="text-sm font-bold uppercase tracking-wide text-emerald-950">Review</h2>
            <p className="mt-2 text-sm font-semibold text-neutral-900">Rating: {data.rating != null ? String(data.rating) : '—'}</p>
            <p className="mt-2 text-xs text-neutral-700">{data.comment ?? '—'}</p>
            {data.artisan_response ? <p className="mt-2 text-xs text-neutral-600">Artisan response: {data.artisan_response}</p> : null}
            <p className="mt-2 text-[11px] text-neutral-500">
                {data.created_at ? new Date(data.created_at).toLocaleString() : ''}
            </p>
        </section>
    );
}

function Detail({ label, value }: { label: string; value: ReactNode }) {
    return (
        <div>
            <dt className="text-[11px] font-semibold uppercase text-neutral-500">{label}</dt>
            <dd className="text-sm text-neutral-900">{value}</dd>
        </div>
    );
}

function SosAlertAdminCard({ jobId, alert }: { jobId: number; alert: SosAlert }) {
    const [ack, setAck] = useState(false);
    const { data, setData, patch, processing, reset } = useForm({
        admin_notes: alert.admin_notes ?? '',
        acknowledge: false,
    });

    const mapsUrl =
        alert.last_latitude != null && alert.last_longitude != null
            ? `https://www.google.com/maps?q=${alert.last_latitude},${alert.last_longitude}`
            : null;

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        patch(`/admin/jobs/${jobId}/sos-alerts/${alert.uuid}`, {
            preserveScroll: true,
            onSuccess: () => {
                reset('admin_notes', 'acknowledge');
                setAck(false);
            },
        });
    };

    const openEnded = Boolean(alert.ended_at);

    return (
        <div className="rounded-lg border border-rose-100 bg-white p-4">
            <div className="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <p className="text-[11px] font-bold uppercase text-neutral-500">
                        {alert.role} · {alert.uuid}
                    </p>
                    <p className="text-xs text-neutral-600">
                        Started {alert.started_at ? new Date(alert.started_at).toLocaleString() : '—'}
                        {openEnded ? ` · Ended ${new Date(alert.ended_at!).toLocaleString()}` : ' · Open'}
                    </p>
                    {alert.raised_by ? (
                        <p className="mt-1 text-xs text-neutral-700">
                            Raiser: {alert.raised_by.name} {alert.raised_by.phone ? `· ${alert.raised_by.phone}` : ''}
                        </p>
                    ) : null}
                </div>
                {mapsUrl ? (
                    <a href={mapsUrl} target="_blank" rel="noreferrer" className="text-xs font-semibold text-brand underline">
                        Last position (map)
                    </a>
                ) : null}
            </div>
            <Link href={`/admin/sos/${alert.uuid}`} prefetch className="mt-2 inline-block text-xs font-semibold text-rose-800 underline">
                Dedicated SOS page — embedded map & full ping trail →
            </Link>
            {alert.locations.length > 0 ? (
                <details className="mt-3 text-xs">
                    <summary className="cursor-pointer font-semibold text-neutral-700">Recent pings ({alert.locations.length})</summary>
                    <ul className="mt-2 max-h-40 space-y-1 overflow-auto font-mono text-[11px] text-neutral-600">
                        {alert.locations.slice(0, 15).map((l, i) => (
                            <li key={`${l.recorded_at}-${i}`}>
                                {l.recorded_at ? new Date(l.recorded_at).toLocaleTimeString() : '—'} · {l.latitude}, {l.longitude}
                            </li>
                        ))}
                    </ul>
                </details>
            ) : null}
            {alert.acknowledged_at ? (
                <p className="mt-2 text-xs text-emerald-800">
                    Acknowledged {new Date(alert.acknowledged_at).toLocaleString()}
                    {alert.acknowledged_by_admin?.name ? ` · ${alert.acknowledged_by_admin.name}` : ''}
                </p>
            ) : null}
            <form onSubmit={submit} className="mt-4 space-y-2 border-t border-neutral-100 pt-4">
                <label className="block text-[11px] font-semibold uppercase text-neutral-500">Staff notes</label>
                <textarea
                    className="w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                    rows={3}
                    value={data.admin_notes}
                    onChange={(e) => setData('admin_notes', e.target.value)}
                    placeholder="Outreach attempt, escalation, resolution…"
                />
                <label className="flex items-center gap-2 text-sm text-neutral-800">
                    <input
                        type="checkbox"
                        checked={ack}
                        onChange={(e) => {
                            setAck(e.target.checked);
                            setData('acknowledge', e.target.checked);
                        }}
                    />
                    Mark acknowledged (logs time and your admin account)
                </label>
                <button type="submit" disabled={processing} className="rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">
                    {processing ? 'Saving…' : 'Save'}
                </button>
            </form>
        </div>
    );
}
