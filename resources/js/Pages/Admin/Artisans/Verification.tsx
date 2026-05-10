import { Link, router, useForm } from '@inertiajs/react';
import { type ReactNode, useMemo, useState } from 'react';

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

type QueueRow = {
    id: number;
    updated_at: string | null;
    profile_status?: string | null;
    user?: { name?: string | null; avatar?: string | null };
};

type UserKycMini = {
    nin_status?: string | null;
    nin_verified?: boolean;
    nin_photo_url?: string | null;
};

type ArtisanDetail = null | {
    id: number;
    profile_status: string | null;
    rejection_reason?: string | null;
    bio?: string | null;
    user?: { name?: string | null; phone?: string | null; kyc?: UserKycMini | null };
    services?: Array<{ price_amount?: string | number | null; service?: { name?: string | null } }>;
    certifications?: Array<{ id: number }>;
};

type FiltersShape = {
    detail: number | null;
    per_page: number;
};

export default function Verification({
    profilesPaginator,
    detail,
    filters,
}: {
    profilesPaginator: LaravelPaginator<QueueRow>;
    detail: ArtisanDetail;
    filters: FiltersShape;
}) {
    const canOverrideNin = useAdminCan('artisans.nin_override');
    const rejectForm = useForm({ reason: '' });
    const ninForm = useForm({
        nin_verified: false,
        nin_status: 'verified',
        reason: '',
        admin_details: '',
    });
    const [showReject, setShowReject] = useState(false);
    const [showNin, setShowNin] = useState(false);

    const selectProfile = useMemo(() => profilesPaginator.data, [profilesPaginator.data]);

    function openDetail(id: number): void {
        router.get(
            '/admin/verification',
            { detail: id, page: profilesPaginator.current_page, per_page: filters.per_page },
            { preserveState: false, preserveScroll: true },
        );
    }

    return (
        <AdminLayout title="Verification queue">
            <div className="flex min-h-[70vh] flex-col gap-4 lg:flex-row">
                <aside className="w-full shrink-0 border border-neutral-200 bg-white shadow-sm lg:max-w-sm lg:self-start">
                    <div className="border-b border-neutral-100 px-4 py-3 text-sm font-semibold">Pending review ({profilesPaginator.total})</div>
                    <ul className="max-h-[calc(100vh-200px)] divide-y divide-neutral-100 overflow-y-auto text-sm">
                        {selectProfile.map((profile) => {
                            const selected = filters.detail === profile.id || (!filters.detail && selectProfile[0]?.id === profile.id);
                            return (
                                <li key={profile.id}>
                                    <button
                                        type="button"
                                        onClick={() => openDetail(profile.id)}
                                        className={`flex w-full items-center gap-3 px-4 py-3 text-left hover:bg-neutral-50 ${selected ? 'border-l-4 border-brand bg-brand-light/35' : ''}`}
                                    >
                                        <span className="flex h-9 w-9 items-center justify-center rounded-full bg-neutral-100 text-xs font-semibold text-neutral-600">
                                            {profile.user?.name?.slice(0, 2).toUpperCase() ?? '?'}
                                        </span>
                                        <span className="min-w-0 flex-1">
                                            <span className="font-semibold text-neutral-900">{profile.user?.name ?? 'Unknown'}</span>
                                            <span className="mt-1 block text-xs text-neutral-500">
                                                {profile.updated_at ? new Date(profile.updated_at).toLocaleString() : '—'}
                                            </span>
                                        </span>
                                    </button>
                                </li>
                            );
                        })}
                    </ul>
                    <div className="flex items-center justify-between border-t border-neutral-100 px-3 py-3 text-[11px] text-neutral-600">
                        <span>
                            Page {profilesPaginator.current_page}/{profilesPaginator.last_page}
                        </span>
                        <div className="flex gap-2">
                            <button
                                type="button"
                                className="rounded border px-2 py-1 disabled:opacity-40"
                                disabled={!profilesPaginator.prev_page_url}
                                onClick={() =>
                                    profilesPaginator.prev_page_url && router.get(profilesPaginator.prev_page_url, {}, { preserveScroll: true })
                                }
                            >
                                Prev
                            </button>
                            <button
                                type="button"
                                className="rounded border px-2 py-1 disabled:opacity-40"
                                disabled={!profilesPaginator.next_page_url}
                                onClick={() =>
                                    profilesPaginator.next_page_url && router.get(profilesPaginator.next_page_url, {}, { preserveScroll: true })
                                }
                            >
                                Next
                            </button>
                        </div>
                    </div>
                </aside>
                <section className="min-w-0 flex-1 rounded-xl border border-neutral-200 bg-white p-6 shadow-sm">
                    {!detail ? (
                        <PlaceholderEmpty />
                    ) : (
                        <>
                            <div className="flex flex-col gap-2 border-b border-neutral-100 pb-4">
                                <p className="text-xs uppercase text-neutral-500">Artisan #{detail.id}</p>
                                <h2 className="text-xl font-semibold">{detail.user?.name ?? 'Profile'}</h2>
                                <p className="text-sm text-neutral-600">{detail.user?.phone ?? 'Phone unavailable'}</p>
                            </div>
                            <div className="mt-6 grid gap-6 lg:grid-cols-2">
                                <PlaceholderCard title="Identity & NIN" description="Photos and OCR responses render here alongside Qore checks.">
                                    <dl className="mt-4 space-y-2 text-xs text-neutral-700">
                                        <div>
                                            <dt className="font-semibold text-neutral-500">NIN status</dt>
                                            <dd>{detail.user?.kyc?.nin_status ?? '—'}</dd>
                                        </div>
                                        <div>
                                            <dt className="font-semibold text-neutral-500">Verified</dt>
                                            <dd>{detail.user?.kyc?.nin_verified ? 'Yes' : 'No'}</dd>
                                        </div>
                                        {canOverrideNin ? (
                                            <button
                                                type="button"
                                                className="mt-4 text-xs font-semibold text-brand underline"
                                                onClick={() => setShowNin(true)}
                                            >
                                                Override NIN manually
                                            </button>
                                        ) : null}
                                    </dl>
                                </PlaceholderCard>
                                <PlaceholderCard title="Services snapshot" description="Price cards mirror artisan offerings.">
                                    <ul className="mt-3 space-y-2 text-xs text-neutral-700">
                                        {detail.services?.map((svc, index) => (
                                            <li key={index}>
                                                {svc.service?.name ?? `Service ${index + 1}`} · ₦{svc.price_amount ?? '—'}
                                            </li>
                                        )) ?? null}
                                        {!detail.services?.length ? <li>No artisan services synced.</li> : null}
                                    </ul>
                                </PlaceholderCard>
                            </div>
                            <div className="mt-8 sticky bottom-0 flex flex-wrap justify-end gap-3 border-t border-neutral-100 bg-white px-4 py-4">
                                <button
                                    type="button"
                                    className="rounded-full border border-red-200 px-5 py-2 text-sm font-semibold text-red-800 hover:bg-red-50"
                                    onClick={() => setShowReject(true)}
                                >
                                    Reject
                                </button>
                                <button
                                    type="button"
                                    className="rounded-full bg-brand px-5 py-2 text-sm font-semibold text-brand-foreground shadow-sm hover:bg-brand-dark"
                                    onClick={() => {
                                        if (window.confirm(`Approve ${detail.user?.name ?? 'profile'} for listing?`)) {
                                            router.patch(`/admin/verification/${detail.id}/approve`, {}, { preserveScroll: true });
                                        }
                                    }}
                                >
                                    Approve
                                </button>
                            </div>
                        </>
                    )}
                </section>
                {detail && showReject ? (
                    <div className="fixed inset-0 z-50 grid place-items-center bg-black/50 p-4">
                        <div className="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                            <h3 className="text-lg font-semibold">Reject artisan</h3>
                            <p className="mt-2 text-sm text-neutral-600">Explain what needs fixing—the artisan will lose pending status.</p>
                            <textarea
                                className="mt-4 w-full rounded-lg border px-3 py-2 text-sm"
                                rows={5}
                                value={rejectForm.data.reason}
                                onChange={(event) => rejectForm.setData('reason', event.target.value)}
                            />
                            <div className="mt-4 flex justify-end gap-2">
                                <button type="button" className="rounded border px-3 py-2 text-sm" onClick={() => setShowReject(false)}>
                                    Cancel
                                </button>
                                <button
                                    type="button"
                                    className="rounded bg-red-700 px-3 py-2 text-sm font-semibold text-white disabled:opacity-40"
                                    disabled={rejectForm.processing || rejectForm.data.reason.trim() === ''}
                                    onClick={() =>
                                        rejectForm.patch(`/admin/verification/${detail.id}/reject`, {
                                            preserveScroll: true,
                                            onSuccess: () => setShowReject(false),
                                        })
                                    }
                                >
                                    Reject & notify
                                </button>
                            </div>
                        </div>
                    </div>
                ) : null}
                {detail && showNin && canOverrideNin ? (
                    <div className="fixed inset-0 z-50 grid place-items-center bg-black/50 p-4">
                        <div className="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                            <h3 className="text-lg font-semibold">Manual NIN override</h3>
                            <label className="mt-4 flex items-center gap-2 text-sm">
                                <input
                                    type="checkbox"
                                    checked={ninForm.data.nin_verified}
                                    onChange={(event) => ninForm.setData('nin_verified', event.target.checked)}
                                />
                                Mark NIN verified
                            </label>
                            <select
                                className="mt-4 w-full rounded border px-3 py-2 text-sm"
                                value={ninForm.data.nin_status}
                                onChange={(event) => ninForm.setData('nin_status', event.target.value)}
                            >
                                <option value="not_submitted">not_submitted</option>
                                <option value="pending">pending</option>
                                <option value="verified">verified</option>
                                <option value="failed">failed</option>
                            </select>
                            <textarea
                                className="mt-4 w-full rounded border px-3 py-2 text-sm"
                                rows={3}
                                placeholder="Audit reason…"
                                value={ninForm.data.reason}
                                onChange={(event) => ninForm.setData('reason', event.target.value)}
                            />
                            <label className="mt-3 block text-xs font-semibold text-neutral-600">
                                Additional details (internal / emergency)
                            </label>
                            <textarea
                                className="mt-1 w-full rounded border px-3 py-2 text-sm"
                                rows={4}
                                placeholder="Optional — stored on KYC for compliance / handover."
                                value={ninForm.data.admin_details}
                                onChange={(event) => ninForm.setData('admin_details', event.target.value)}
                            />
                            <div className="mt-4 flex justify-end gap-2">
                                <button type="button" className="rounded border px-3 py-2 text-sm" onClick={() => setShowNin(false)}>
                                    Cancel
                                </button>
                                <button
                                    type="button"
                                    disabled={ninForm.processing || ninForm.data.reason.trim() === ''}
                                    className="rounded bg-brand px-3 py-2 text-sm font-semibold text-white disabled:opacity-40"
                                    onClick={() =>
                                        ninForm.patch(`/admin/verification/${detail.id}/nin-override`, {
                                            preserveScroll: true,
                                            onSuccess: () => setShowNin(false),
                                        })
                                    }
                                >
                                    Apply override
                                </button>
                            </div>
                        </div>
                    </div>
                ) : null}
            </div>
        </AdminLayout>
    );
}

function PlaceholderEmpty() {
    return (
        <div className="flex min-h-[40vh] flex-col items-center justify-center text-center">
            <p className="text-lg font-semibold text-neutral-800">Nothing in the queue</p>
            <p className="mt-3 max-w-lg text-sm text-neutral-600">New artisan submissions arrive here as soon as they hit pending review.</p>
            <Link href="/admin/artisans" className="mt-6 text-sm font-semibold text-brand underline">
                Browse artisans
            </Link>
        </div>
    );
}

function PlaceholderCard({ title, description, children }: { title: string; description: string; children?: ReactNode }) {
    return (
        <div className="rounded-xl border border-dashed border-neutral-200 p-5">
            <h3 className="text-base font-semibold text-neutral-900">{title}</h3>
            <p className="mt-2 text-xs text-neutral-600">{description}</p>
            {children}
        </div>
    );
}
