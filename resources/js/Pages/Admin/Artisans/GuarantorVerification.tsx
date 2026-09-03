import { Link, router, useForm } from '@inertiajs/react';
import { useMemo, useState } from 'react';

import AuditLogTimeline, { type AuditLogRow } from '@/components/admin/AuditLogTimeline';
import AdminLayout from '@/Layouts/AdminLayout';
import { useAdminCan } from '@/hooks/useAdminCan';

type LaravelPaginator<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

type GuarantorRow = {
    id: number;
    uuid: string;
    full_name: string;
    guarantor_type_label: string;
    phone: string;
    email: string | null;
    status: string;
    status_label: string;
    submitted_at: string | null;
    guarantor_confirmed_at: string | null;
    guarantor_declined: boolean;
    reviewed_by: string | null;
    reviewed_at: string | null;
    artisan: {
        profile_id: number | null;
        name: string | null;
        username: string | null;
        tier: string | null;
        profile_status: string | null;
        guarantor_verification_status: string | null;
    };
};

type SelectedDetail = {
    guarantor: Record<string, unknown>;
    artisan: Record<string, unknown>;
};

const SUGGESTED_REASONS = [
    'Invalid information',
    'Unable to verify guarantor',
    'Guarantor did not confirm',
    'Duplicate guarantor',
    'Guarantor details inconsistent',
    'Other',
];

export default function GuarantorVerification({
    guarantorsPaginator,
    selected,
    auditLogs,
    filters,
    typeOptions,
    statusOptions,
}: {
    guarantorsPaginator: LaravelPaginator<GuarantorRow>;
    selected: SelectedDetail | null;
    auditLogs: AuditLogRow[];
    filters: {
        status: string;
        guarantor_type: string | null;
        artisan: string | null;
        search: string | null;
        date_from: string | null;
        date_to: string | null;
        per_page: number;
    };
    typeOptions: { value: string; label: string }[];
    statusOptions: { value: string; label: string }[];
}) {
    const canVerify = useAdminCan('artisans.verify');
    const [rejectOpen, setRejectOpen] = useState(false);
    const [correctionOpen, setCorrectionOpen] = useState(false);
    const rejectForm = useForm({ rejection_reason: '' });
    const correctionForm = useForm({ admin_review_note: '' });

    const selectedId = useMemo(() => {
        const g = selected?.guarantor as { id?: number } | undefined;
        return g?.id ?? null;
    }, [selected]);

    const applyFilters = (overrides: Record<string, string | number | null>) => {
        const params = new URLSearchParams();
        const next = { ...filters, ...overrides };
        Object.entries(next).forEach(([key, value]) => {
            if (value !== null && value !== undefined && String(value) !== '') {
                params.set(key, String(value));
            }
        });
        router.get(`/admin/verification/guarantors?${params.toString()}`, {}, { preserveState: true });
    };

    const openDetail = (id: number) => {
        applyFilters({ detail: id });
    };

    const approve = (id: number) => {
        if (!canVerify) return;
        router.patch(`/admin/verification/guarantors/${id}/approve`, {}, { preserveScroll: true });
    };

    const submitReject = (id: number) => {
        if (!canVerify) return;
        rejectForm.patch(`/admin/verification/guarantors/${id}/reject`, {
            preserveScroll: true,
            onSuccess: () => {
                setRejectOpen(false);
                rejectForm.reset();
            },
        });
    };

    const submitCorrection = (id: number) => {
        if (!canVerify) return;
        correctionForm.patch(`/admin/verification/guarantors/${id}/request-correction`, {
            preserveScroll: true,
            onSuccess: () => {
                setCorrectionOpen(false);
                correctionForm.reset();
            },
        });
    };

    const g = (selected?.guarantor ?? {}) as Record<string, any>;
    const a = (selected?.artisan ?? {}) as Record<string, any>;

    return (
        <AdminLayout title="Guarantor verification">
            <div className="mb-6 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 className="text-2xl font-semibold text-neutral-900">Guarantors</h1>
                    <p className="mt-1 text-sm text-neutral-600">
                        Review kin/guarantor attestations. Two approved guarantors unlock the Reliable check.
                    </p>
                </div>
                <Link href="/admin/verification" className="text-sm font-semibold text-emerald-800 hover:underline">
                    ← Profile verification
                </Link>
            </div>

            <form
                className="mb-4 grid gap-3 rounded-xl border border-neutral-200 bg-white p-4 md:grid-cols-6"
                onSubmit={(e) => {
                    e.preventDefault();
                    const fd = new FormData(e.currentTarget);
                    applyFilters({
                        status: String(fd.get('status') || 'pending_review'),
                        guarantor_type: String(fd.get('guarantor_type') || '') || null,
                        artisan: String(fd.get('artisan') || '') || null,
                        search: String(fd.get('search') || '') || null,
                        date_from: String(fd.get('date_from') || '') || null,
                        date_to: String(fd.get('date_to') || '') || null,
                        per_page: Number(fd.get('per_page') || 25),
                        detail: selectedId,
                    });
                }}
            >
                <select name="status" defaultValue={filters.status} className="rounded-lg border border-neutral-200 px-3 py-2 text-sm">
                    {statusOptions.map((o) => (
                        <option key={o.value} value={o.value}>
                            {o.label}
                        </option>
                    ))}
                </select>
                <select
                    name="guarantor_type"
                    defaultValue={filters.guarantor_type ?? ''}
                    className="rounded-lg border border-neutral-200 px-3 py-2 text-sm"
                >
                    <option value="">All types</option>
                    {typeOptions.map((o) => (
                        <option key={o.value} value={o.value}>
                            {o.label}
                        </option>
                    ))}
                </select>
                <input
                    name="search"
                    defaultValue={filters.search ?? ''}
                    placeholder="Name / phone"
                    className="rounded-lg border border-neutral-200 px-3 py-2 text-sm"
                />
                <input
                    name="artisan"
                    defaultValue={filters.artisan ?? ''}
                    placeholder="Artisan"
                    className="rounded-lg border border-neutral-200 px-3 py-2 text-sm"
                />
                <input name="date_from" type="date" defaultValue={filters.date_from ?? ''} className="rounded-lg border border-neutral-200 px-3 py-2 text-sm" />
                <div className="flex gap-2">
                    <input name="date_to" type="date" defaultValue={filters.date_to ?? ''} className="w-full rounded-lg border border-neutral-200 px-3 py-2 text-sm" />
                    <button type="submit" className="rounded-lg bg-emerald-700 px-3 py-2 text-sm font-semibold text-white">
                        Filter
                    </button>
                </div>
                <input type="hidden" name="per_page" value={filters.per_page} />
            </form>

            <div className="grid gap-4 lg:grid-cols-5">
                <div className="lg:col-span-3 overflow-hidden rounded-xl border border-neutral-200 bg-white">
                    <table className="min-w-full text-left text-sm">
                        <thead className="bg-neutral-50 text-xs uppercase text-neutral-500">
                            <tr>
                                <th className="px-3 py-3">Artisan</th>
                                <th className="px-3 py-3">Guarantor</th>
                                <th className="px-3 py-3">Type</th>
                                <th className="px-3 py-3">Phone</th>
                                <th className="px-3 py-3">Status</th>
                                <th className="px-3 py-3">Submitted</th>
                            </tr>
                        </thead>
                        <tbody>
                            {guarantorsPaginator.data.map((row) => (
                                <tr
                                    key={row.id}
                                    onClick={() => openDetail(row.id)}
                                    className={`cursor-pointer border-t border-neutral-100 hover:bg-emerald-50/40 ${
                                        selectedId === row.id ? 'bg-emerald-50' : ''
                                    }`}
                                >
                                    <td className="px-3 py-3 font-medium text-neutral-900">{row.artisan.name ?? '—'}</td>
                                    <td className="px-3 py-3">{row.full_name}</td>
                                    <td className="px-3 py-3">{row.guarantor_type_label}</td>
                                    <td className="px-3 py-3">{row.phone}</td>
                                    <td className="px-3 py-3">{row.status_label}</td>
                                    <td className="px-3 py-3 text-neutral-500">
                                        {row.submitted_at ? new Date(row.submitted_at).toLocaleDateString() : '—'}
                                    </td>
                                </tr>
                            ))}
                            {guarantorsPaginator.data.length === 0 ? (
                                <tr>
                                    <td colSpan={6} className="px-3 py-8 text-center text-neutral-500">
                                        No guarantors in this queue.
                                    </td>
                                </tr>
                            ) : null}
                        </tbody>
                    </table>
                    <div className="flex items-center justify-between border-t border-neutral-100 px-3 py-3 text-sm">
                        <span className="text-neutral-500">
                            Page {guarantorsPaginator.current_page} of {guarantorsPaginator.last_page} · {guarantorsPaginator.total} total
                        </span>
                        <div className="flex gap-2">
                            {guarantorsPaginator.prev_page_url ? (
                                <Link href={guarantorsPaginator.prev_page_url} className="font-semibold text-emerald-800">
                                    Prev
                                </Link>
                            ) : null}
                            {guarantorsPaginator.next_page_url ? (
                                <Link href={guarantorsPaginator.next_page_url} className="font-semibold text-emerald-800">
                                    Next
                                </Link>
                            ) : null}
                        </div>
                    </div>
                </div>

                <div className="lg:col-span-2 space-y-4">
                    {selected ? (
                        <>
                            <div className="rounded-xl border border-neutral-200 bg-white p-4">
                                <h2 className="text-sm font-semibold uppercase tracking-wide text-neutral-500">Artisan</h2>
                                <p className="mt-2 text-lg font-semibold text-neutral-900">{a.name ?? '—'}</p>
                                <p className="text-sm text-neutral-600">@{a.username ?? '—'} · Tier {a.tier ?? '—'}</p>
                                <p className="mt-2 text-sm text-neutral-700">Profile: {a.profile_status ?? '—'}</p>
                                <p className="text-sm text-neutral-700">Kin status: {a.guarantor_verification_status ?? '—'}</p>
                                <p className="text-sm text-neutral-700">NIN: {a.nin_verified ? 'Verified' : 'Not verified'}</p>
                                <p className="mt-2 text-sm text-neutral-600">
                                    Services: {(a.services as string[] | undefined)?.join(', ') || a.preferred_service || '—'}
                                </p>
                            </div>

                            <div className="rounded-xl border border-neutral-200 bg-white p-4">
                                <h2 className="text-sm font-semibold uppercase tracking-wide text-neutral-500">Guarantor</h2>
                                <p className="mt-2 text-lg font-semibold text-neutral-900">
                                    {g.first_name} {g.last_name}
                                </p>
                                <dl className="mt-3 space-y-2 text-sm">
                                    <div className="flex justify-between gap-3">
                                        <dt className="text-neutral-500">Type</dt>
                                        <dd>{g.guarantor_type_label}</dd>
                                    </div>
                                    <div className="flex justify-between gap-3">
                                        <dt className="text-neutral-500">Phone</dt>
                                        <dd>{g.phone}</dd>
                                    </div>
                                    <div className="flex justify-between gap-3">
                                        <dt className="text-neutral-500">Email</dt>
                                        <dd>{g.email || '—'}</dd>
                                    </div>
                                    <div className="flex justify-between gap-3">
                                        <dt className="text-neutral-500">Status</dt>
                                        <dd>{g.status_label}</dd>
                                    </div>
                                    <div className="flex justify-between gap-3">
                                        <dt className="text-neutral-500">Confirmed</dt>
                                        <dd>
                                            {g.guarantor_confirmed_at
                                                ? new Date(String(g.guarantor_confirmed_at)).toLocaleString()
                                                : '—'}
                                            {g.guarantor_declined ? ' (declined)' : ''}
                                        </dd>
                                    </div>
                                </dl>
                                {g.relationship_note ? (
                                    <p className="mt-3 rounded-lg bg-neutral-50 p-3 text-sm text-neutral-700">
                                        {String(g.relationship_note)}
                                    </p>
                                ) : null}
                                {g.guarantor_response ? (
                                    <pre className="mt-3 overflow-auto rounded-lg bg-neutral-50 p-3 text-xs text-neutral-700">
                                        {JSON.stringify(g.guarantor_response, null, 2)}
                                    </pre>
                                ) : null}

                                {canVerify && selectedId ? (
                                    <div className="mt-4 flex flex-wrap gap-2">
                                        <button
                                            type="button"
                                            onClick={() => approve(selectedId)}
                                            className="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800"
                                        >
                                            Approve
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => {
                                                setCorrectionOpen(false);
                                                setRejectOpen((v) => !v);
                                            }}
                                            className="rounded-lg border border-rose-200 px-4 py-2 text-sm font-semibold text-rose-700"
                                        >
                                            Reject
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => {
                                                setRejectOpen(false);
                                                setCorrectionOpen((v) => !v);
                                            }}
                                            className="rounded-lg border border-amber-200 px-4 py-2 text-sm font-semibold text-amber-800"
                                        >
                                            Request correction
                                        </button>
                                    </div>
                                ) : null}

                                {rejectOpen && selectedId ? (
                                    <div className="mt-4 space-y-2 border-t border-neutral-100 pt-4">
                                        <div className="flex flex-wrap gap-2">
                                            {SUGGESTED_REASONS.map((reason) => (
                                                <button
                                                    key={reason}
                                                    type="button"
                                                    onClick={() => rejectForm.setData('rejection_reason', reason === 'Other' ? '' : reason)}
                                                    className="rounded-full border border-neutral-200 px-3 py-1 text-xs text-neutral-700 hover:bg-neutral-50"
                                                >
                                                    {reason}
                                                </button>
                                            ))}
                                        </div>
                                        <textarea
                                            value={rejectForm.data.rejection_reason}
                                            onChange={(e) => rejectForm.setData('rejection_reason', e.target.value)}
                                            className="mt-2 w-full rounded-lg border border-neutral-200 p-3 text-sm"
                                            rows={3}
                                            placeholder="Rejection reason (required)"
                                        />
                                        <button
                                            type="button"
                                            onClick={() => submitReject(selectedId)}
                                            disabled={rejectForm.processing}
                                            className="rounded-lg bg-rose-700 px-4 py-2 text-sm font-semibold text-white"
                                        >
                                            Confirm reject
                                        </button>
                                    </div>
                                ) : null}

                                {correctionOpen && selectedId ? (
                                    <div className="mt-4 space-y-2 border-t border-neutral-100 pt-4">
                                        <textarea
                                            value={correctionForm.data.admin_review_note}
                                            onChange={(e) => correctionForm.setData('admin_review_note', e.target.value)}
                                            className="w-full rounded-lg border border-neutral-200 p-3 text-sm"
                                            rows={3}
                                            placeholder="What should the artisan fix?"
                                        />
                                        <button
                                            type="button"
                                            onClick={() => submitCorrection(selectedId)}
                                            disabled={correctionForm.processing}
                                            className="rounded-lg bg-amber-700 px-4 py-2 text-sm font-semibold text-white"
                                        >
                                            Send correction request
                                        </button>
                                    </div>
                                ) : null}
                            </div>

                            <AuditLogTimeline rows={auditLogs} title="Verification history" />
                        </>
                    ) : (
                        <div className="rounded-xl border border-dashed border-neutral-200 bg-white p-8 text-center text-sm text-neutral-500">
                            Select a guarantor to review.
                        </div>
                    )}
                </div>
            </div>
        </AdminLayout>
    );
}
