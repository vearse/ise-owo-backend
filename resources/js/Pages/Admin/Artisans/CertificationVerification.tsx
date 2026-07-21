import { Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

import { AdminMediaPreview } from '@/components/admin/AdminMediaLightbox';
import AdminLayout from '@/Layouts/AdminLayout';
import { type AdminMediaItem } from '@/lib/adminMedia';
import { useAdminCan } from '@/hooks/useAdminCan';

type LaravelPaginator<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

type CertRow = {
    id: number;
    title: string;
    issuing_body: string | null;
    issued_date: string | null;
    verification_status: string | null;
    created_at: string | null;
    service_name: string | null;
    files: { id: number; file_url: string | null; file_type: string | null }[];
    artisan: {
        profile_id: number | null;
        name: string | null;
        years_experience: number | null;
        total_jobs: number | null;
        tier: string | null;
    };
};

export default function CertificationVerification({
    certificationsPaginator,
    filters,
}: {
    certificationsPaginator: LaravelPaginator<CertRow>;
    filters: { per_page: number };
}) {
    const canVerify = useAdminCan('artisans.verify');
    const [rejectingId, setRejectingId] = useState<number | null>(null);
    const [needReviewId, setNeedReviewId] = useState<number | null>(null);
    const rejectForm = useForm({ rejection_reason: '' });
    const needReviewForm = useForm({ admin_review_note: '' });

    const approve = (id: number) => {
        if (!canVerify) {
            return;
        }
        router.patch(`/admin/verification/certifications/${id}/approve`, {}, { preserveScroll: true });
    };

    const submitReject = (id: number) => {
        if (!canVerify) {
            return;
        }
        rejectForm.patch(`/admin/verification/certifications/${id}/reject`, {
            preserveScroll: true,
            onSuccess: () => {
                setRejectingId(null);
                rejectForm.reset();
            },
        });
    };

    const submitNeedReview = (id: number) => {
        if (!canVerify) {
            return;
        }
        needReviewForm.patch(`/admin/verification/certifications/${id}/need-review`, {
            preserveScroll: true,
            onSuccess: () => {
                setNeedReviewId(null);
                needReviewForm.reset();
            },
        });
    };

    return (
        <AdminLayout title="Certification verification">
            <div className="mb-6 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 className="text-2xl font-semibold text-neutral-900">Certifications</h1>
                    <p className="mt-1 text-sm text-neutral-600">
                        Review vocational certificates submitted by artisans. Approval can unlock the Experience tier for
                        veterans (4+ years).
                    </p>
                </div>
                <Link
                    href="/admin/verification"
                    className="text-sm font-semibold text-emerald-800 hover:underline"
                >
                    ← Profile verification
                </Link>
            </div>

            <div className="space-y-4">
                {certificationsPaginator.data.map((cert) => (
                    <div key={cert.id} className="rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                        <div className="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                            <div className="min-w-0 flex-1">
                                <p className="text-lg font-semibold text-neutral-900">{cert.title}</p>
                                <p className="mt-1 text-sm text-neutral-600">{cert.issuing_body ?? '—'}</p>
                                <p className="mt-2 text-xs text-neutral-500">
                                    Service: {cert.service_name ?? '—'} · Issued {cert.issued_date ?? '—'}
                                </p>
                                <p className="mt-2 text-sm text-neutral-700">
                                    <span className="font-semibold">{cert.artisan.name ?? 'Artisan'}</span>
                                    {' · '}
                                    {cert.artisan.years_experience ?? 0} yrs exp · {cert.artisan.total_jobs ?? 0} jobs ·
                                    tier {cert.artisan.tier ?? 'starter'}
                                </p>
                                <div className="mt-3 flex flex-wrap gap-2">
                                    {cert.files.map((file, fileIndex) => {
                                        const fileItems: AdminMediaItem[] = cert.files
                                            .filter((entry) => Boolean(entry.file_url))
                                            .map((entry) => ({
                                                url: entry.file_url!,
                                                label: cert.title,
                                                mimeType: entry.file_type,
                                                details: [
                                                    { label: 'Artisan', value: cert.artisan.name ?? '—' },
                                                    { label: 'Service', value: cert.service_name ?? '—' },
                                                    { label: 'Issued', value: cert.issued_date ?? '—' },
                                                ],
                                            }));

                                        const item = fileItems[fileIndex];
                                        if (!item) {
                                            return null;
                                        }

                                        return (
                                            <AdminMediaPreview
                                                key={file.id}
                                                items={fileItems}
                                                index={fileIndex}
                                                variant="chip"
                                            />
                                        );
                                    })}
                                </div>
                            </div>
                            {canVerify ? (
                                <div className="flex shrink-0 flex-col gap-2 sm:flex-row">
                                    <button
                                        type="button"
                                        onClick={() => approve(cert.id)}
                                        className="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800"
                                    >
                                        Approve
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => setRejectingId(rejectingId === cert.id ? null : cert.id)}
                                        className="rounded-lg border border-rose-200 px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50"
                                    >
                                        Reject
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => {
                                            setRejectingId(null);
                                            setNeedReviewId(needReviewId === cert.id ? null : cert.id);
                                        }}
                                        className="rounded-lg border border-amber-200 px-4 py-2 text-sm font-semibold text-amber-800 hover:bg-amber-50"
                                    >
                                        Need review
                                    </button>
                                </div>
                            ) : null}
                        </div>
                        {rejectingId === cert.id ? (
                            <div className="mt-4 border-t border-neutral-100 pt-4">
                                <label className="text-xs font-semibold uppercase text-neutral-500">Rejection reason</label>
                                <textarea
                                    className="mt-2 w-full rounded-lg border border-neutral-300 p-3 text-sm"
                                    rows={3}
                                    value={rejectForm.data.rejection_reason}
                                    onChange={(e) => rejectForm.setData('rejection_reason', e.target.value)}
                                />
                                <button
                                    type="button"
                                    onClick={() => submitReject(cert.id)}
                                    disabled={rejectForm.processing}
                                    className="mt-2 rounded-lg bg-rose-700 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-800 disabled:opacity-60"
                                >
                                    Confirm reject
                                </button>
                            </div>
                        ) : null}
                        {needReviewId === cert.id ? (
                            <div className="mt-4 border-t border-neutral-100 pt-4">
                                <label className="text-xs font-semibold uppercase text-neutral-500">
                                    Note for artisan (max 80 characters)
                                </label>
                                <textarea
                                    className="mt-2 w-full rounded-lg border border-neutral-300 p-3 text-sm"
                                    rows={2}
                                    maxLength={80}
                                    value={needReviewForm.data.admin_review_note}
                                    onChange={(e) => needReviewForm.setData('admin_review_note', e.target.value)}
                                />
                                <p className="mt-1 text-xs text-neutral-500">
                                    {needReviewForm.data.admin_review_note.length}/80
                                </p>
                                <button
                                    type="button"
                                    onClick={() => submitNeedReview(cert.id)}
                                    disabled={needReviewForm.processing || needReviewForm.data.admin_review_note.trim().length === 0}
                                    className="mt-2 rounded-lg bg-amber-700 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-800 disabled:opacity-60"
                                >
                                    Send note to artisan
                                </button>
                            </div>
                        ) : null}
                    </div>
                ))}
                {!certificationsPaginator.data.length ? (
                    <p className="rounded-xl border border-dashed border-neutral-300 bg-white p-8 text-center text-sm text-neutral-500">
                        No certifications waiting for review.
                    </p>
                ) : null}
            </div>

            <div className="mt-6 flex items-center justify-between text-sm text-neutral-600">
                <span>
                    Page {certificationsPaginator.current_page} of {certificationsPaginator.last_page} ·{' '}
                    {certificationsPaginator.total} pending
                </span>
                <div className="flex gap-2">
                    {certificationsPaginator.prev_page_url ? (
                        <Link href={certificationsPaginator.prev_page_url} className="font-semibold text-emerald-800">
                            Previous
                        </Link>
                    ) : null}
                    {certificationsPaginator.next_page_url ? (
                        <Link href={certificationsPaginator.next_page_url} className="font-semibold text-emerald-800">
                            Next
                        </Link>
                    ) : null}
                </div>
            </div>
        </AdminLayout>
    );
}
