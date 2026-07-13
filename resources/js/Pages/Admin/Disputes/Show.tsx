import { Link, useForm } from '@inertiajs/react';
import type { SyntheticEvent } from 'react';

import AdminLayout from '@/Layouts/AdminLayout';
import StatusBadge from '@/components/admin/StatusBadge';
import { useAdminCan } from '@/hooks/useAdminCan';

type JobRef = {
    id: number;
    uuid?: string | null;
    title?: string | null;
} | null;

type NoteRow = {
    id: number;
    body: string | null;
    visibility?: string | { value?: string } | null;
    created_at: string | null;
    author_admin?: { name?: string } | null;
    author_user?: { name?: string } | null;
};

type DisputeRecord = {
    uuid: string;
    status?: string | { value?: string } | null;
    category: string | null;
    title: string | null;
    description: string | null;
    resolution_summary?: string | null;
    resolved_at?: string | null;
    assigned_admin_id?: number | null;
    raised_by_user_id?: number | null;
    created_at?: string | null;
    job: JobRef;
    raised_by?: { id: number; name: string } | null;
    assigned_admin?: { id: number; name: string } | null;
    notes?: NoteRow[];
};

function rawStatus(raw: unknown): string {
    if (raw && typeof raw === 'object' && 'value' in raw) {
        return String((raw as { value?: unknown }).value ?? '');
    }

    return String(raw ?? '');
}

function rawVis(raw: unknown): string {
    if (raw && typeof raw === 'object' && 'value' in raw) {
        return String((raw as { value?: unknown }).value ?? '');
    }

    return String(raw ?? '');
}

export default function Show({
    dispute,
    visibilityOptions,
    statusOptions,
}: {
    dispute: DisputeRecord;
    visibilityOptions: Record<string, string>;
    statusOptions: Record<string, string>;
}) {
    const canResolve = useAdminCan('jobs.resolve_dispute');
    const uuid = dispute.uuid;
    const st = rawStatus(dispute.status);
    const isResolved = st === 'resolved';

    const statusForm = useForm({
        status: st,
        assigned_admin_id: dispute.assigned_admin_id ?? null as number | null,
    });

    const resolveForm = useForm({
        resolution_summary: '',
        financial_outcome: 'no_action',
        customer_percent: 50,
        artisan_percent: 50,
        apply_dispute_fee: false,
    });

    const outcome = resolveForm.data.financial_outcome;
    const showSplitFields = outcome === 'split';

    const noteForm = useForm({
        body: '',
        visibility: 'internal',
    });

    const onTransition = (e: SyntheticEvent) => {
        e.preventDefault();

        statusForm.patch(`/admin/disputes/${uuid}`, {
            preserveScroll: true,
        });
    };

    const onResolve = (e: SyntheticEvent) => {
        e.preventDefault();

        resolveForm.post(`/admin/disputes/${uuid}/resolve`, {
            preserveScroll: true,
            onSuccess: () => resolveForm.reset(),
        });
    };

    const onNote = (e: SyntheticEvent) => {
        e.preventDefault();

        noteForm.post(`/admin/disputes/${uuid}/notes`, {
            preserveScroll: true,
            onSuccess: () => noteForm.reset(),
        });
    };

    const authorName = (n: NoteRow): string => n.author_admin?.name ?? n.author_user?.name ?? '—';

    return (
        <AdminLayout title={dispute.title ?? 'Dispute'}>
            <div className="mb-4 flex flex-wrap items-start justify-between gap-3">
                <div className="flex flex-col gap-1 text-sm">
                    <Link href="/admin/disputes" className="font-semibold text-brand underline">
                        ← Disputes
                    </Link>
                    {dispute.job ? (
                        <Link href={`/admin/jobs/${dispute.job.id}`} className="text-xs uppercase text-neutral-500 hover:text-brand hover:underline">
                            Open linked job #{dispute.job.id}
                        </Link>
                    ) : null}
                </div>
                <StatusBadge raw={st} />
            </div>

            <div className="grid gap-4 lg:grid-cols-3">
                <section className="lg:col-span-2 rounded-xl border border-neutral-200 bg-white p-6 shadow-sm">
                    <h2 className="text-xs font-semibold uppercase text-neutral-500">Summary</h2>
                    <p className="mt-2 text-sm whitespace-pre-wrap text-neutral-900">{dispute.description ?? '—'}</p>
                    {dispute.resolution_summary ? (
                        <>
                            <h3 className="mt-4 text-[11px] font-semibold uppercase text-neutral-500">Resolution</h3>
                            <p className="mt-1 text-sm whitespace-pre-wrap text-neutral-800">{dispute.resolution_summary}</p>
                            <p className="mt-1 text-[11px] text-neutral-500">
                                {dispute.resolved_at ? `Resolved · ${new Date(dispute.resolved_at).toLocaleString()}` : null}
                            </p>
                        </>
                    ) : null}
                    <dl className="mt-4 grid gap-2 text-xs text-neutral-700">
                        <div>
                            <dt className="font-semibold text-neutral-500">Raised by</dt>
                            <dd>{dispute.raised_by?.name ?? `#${dispute.raised_by_user_id ?? ''}`}</dd>
                        </div>
                        <div>
                            <dt className="font-semibold text-neutral-500">Assigned admin</dt>
                            <dd>{dispute.assigned_admin?.name ?? '—'}</dd>
                        </div>
                    </dl>
                </section>

                {canResolve && !isResolved ? (
                    <div className="space-y-4">
                        <form onSubmit={(e) => void onTransition(e)} className="rounded-xl border border-neutral-200 bg-white p-4 shadow-sm">
                            <h3 className="mb-3 text-[11px] font-semibold uppercase text-neutral-500">Workflow</h3>
                            <label className="mb-2 block text-xs font-medium text-neutral-700">
                                Transition status
                                <select
                                    className="mt-1 block w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                                    value={statusForm.data.status}
                                    onChange={(e) => statusForm.setData('status', e.target.value)}
                                >
                                    {Object.entries(statusOptions).map(([val, lab]) => (
                                        <option key={val} value={val}>
                                            {lab}
                                        </option>
                                    ))}
                                </select>
                            </label>
                            <label className="mb-3 block text-xs font-medium text-neutral-700">
                                Assign admin Id (optional)
                                <input
                                    type="number"
                                    min={1}
                                    className="mt-1 block w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                                    value={statusForm.data.assigned_admin_id ?? ''}
                                    onChange={(e) =>
                                        statusForm.setData(
                                            'assigned_admin_id',
                                            e.target.value === '' ? null : Number(e.target.value),
                                        )
                                    }
                                />
                            </label>
                            <button
                                type="submit"
                                disabled={statusForm.processing}
                                className="w-full rounded-lg bg-neutral-900 px-3 py-2 text-xs font-semibold text-white hover:opacity-90 disabled:opacity-40"
                            >
                                Update dispute
                            </button>
                        </form>

                        <form onSubmit={(e) => void onResolve(e)} className="rounded-xl border border-red-100 bg-white p-4 shadow-sm">
                            <h3 className="mb-3 text-[11px] font-semibold uppercase text-red-800">Resolve & reopen job</h3>
                            <label className="mb-3 block text-xs font-medium text-neutral-700">
                                Financial outcome
                                <select
                                    className="mt-1 block w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                                    value={resolveForm.data.financial_outcome}
                                    onChange={(e) => resolveForm.setData('financial_outcome', e.target.value)}
                                >
                                    <option value="no_action">No financial action</option>
                                    <option value="full_refund_customer">Full refund to customer</option>
                                    <option value="release_to_artisan">Release escrow to artisan</option>
                                    <option value="split">Split escrow</option>
                                </select>
                            </label>
                            {showSplitFields ? (
                                <div className="mb-3 grid grid-cols-2 gap-2">
                                    <label className="block text-xs font-medium text-neutral-700">
                                        Customer %
                                        <input
                                            type="number"
                                            min={0}
                                            max={100}
                                            className="mt-1 block w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                                            value={resolveForm.data.customer_percent}
                                            onChange={(e) => {
                                                const customer = Math.min(100, Math.max(0, Number(e.target.value) || 0));
                                                resolveForm.setData({
                                                    customer_percent: customer,
                                                    artisan_percent: 100 - customer,
                                                });
                                            }}
                                        />
                                    </label>
                                    <label className="block text-xs font-medium text-neutral-700">
                                        Artisan %
                                        <input
                                            type="number"
                                            min={0}
                                            max={100}
                                            className="mt-1 block w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                                            value={resolveForm.data.artisan_percent}
                                            onChange={(e) => {
                                                const artisan = Math.min(100, Math.max(0, Number(e.target.value) || 0));
                                                resolveForm.setData({
                                                    artisan_percent: artisan,
                                                    customer_percent: 100 - artisan,
                                                });
                                            }}
                                        />
                                    </label>
                                </div>
                            ) : null}
                            <label className="mb-3 flex items-center gap-2 text-xs font-medium text-neutral-700">
                                <input
                                    type="checkbox"
                                    className="rounded border-neutral-300"
                                    checked={resolveForm.data.apply_dispute_fee}
                                    onChange={(e) => resolveForm.setData('apply_dispute_fee', e.target.checked)}
                                />
                                Apply dispute fee (from platform config)
                            </label>
                            <textarea
                                required
                                rows={5}
                                className="w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                                placeholder="Resolution summary"
                                value={resolveForm.data.resolution_summary}
                                onChange={(e) => resolveForm.setData('resolution_summary', e.target.value)}
                            />
                            <button
                                type="submit"
                                disabled={resolveForm.processing}
                                className="mt-3 w-full rounded-lg bg-brand px-3 py-2 text-xs font-semibold text-white hover:opacity-90 disabled:opacity-40"
                            >
                                Resolve dispute
                            </button>
                            {resolveForm.errors.resolution_summary ? (
                                <p className="mt-2 text-xs text-red-600">{resolveForm.errors.resolution_summary}</p>
                            ) : null}
                            {resolveForm.errors.financial_outcome ? (
                                <p className="mt-2 text-xs text-red-600">{resolveForm.errors.financial_outcome}</p>
                            ) : null}
                            {resolveForm.errors.customer_percent ? (
                                <p className="mt-2 text-xs text-red-600">{resolveForm.errors.customer_percent}</p>
                            ) : null}
                            {resolveForm.errors.artisan_percent ? (
                                <p className="mt-2 text-xs text-red-600">{resolveForm.errors.artisan_percent}</p>
                            ) : null}
                        </form>

                        <form onSubmit={(e) => void onNote(e)} className="rounded-xl border border-neutral-200 bg-white p-4 shadow-sm">
                            <h3 className="mb-3 text-[11px] font-semibold uppercase text-neutral-500">Add note</h3>
                            <textarea
                                required
                                rows={4}
                                className="w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                                value={noteForm.data.body}
                                onChange={(e) => noteForm.setData('body', e.target.value)}
                            />
                            <select
                                className="mt-2 w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                                value={noteForm.data.visibility}
                                onChange={(e) => noteForm.setData('visibility', e.target.value)}
                            >
                                {Object.entries(visibilityOptions).map(([val, lab]) => (
                                    <option key={val} value={val}>
                                        {lab}
                                    </option>
                                ))}
                            </select>
                            <button
                                type="submit"
                                disabled={noteForm.processing}
                                className="mt-3 w-full rounded-lg border border-neutral-300 px-3 py-2 text-xs font-semibold hover:bg-neutral-50 disabled:opacity-40"
                            >
                                Save note
                            </button>
                        </form>
                    </div>
                ) : null}
            </div>

            <section className="mt-6 rounded-xl border border-neutral-200 bg-white p-6 shadow-sm">
                <h3 className="text-xs font-semibold uppercase text-neutral-500">Notes</h3>
                <ul className="mt-3 space-y-3">
                    {(dispute.notes ?? []).map((n) => (
                        <li key={n.id} className="rounded-lg border border-neutral-100 bg-neutral-50/80 p-3 text-sm">
                            <div className="flex flex-wrap items-center justify-between gap-2 text-[11px] text-neutral-500">
                                <span>{authorName(n)}</span>
                                <span>{n.created_at ? new Date(n.created_at).toLocaleString() : ''}</span>
                            </div>
                            <p className="mt-1 text-[11px] uppercase text-neutral-400">{rawVis(n.visibility)}</p>
                            <p className="mt-2 whitespace-pre-wrap text-neutral-800">{n.body}</p>
                        </li>
                    ))}
                </ul>
            </section>
        </AdminLayout>
    );
}
