import { router, usePage } from '@inertiajs/react';
import { useState } from 'react';

import ConfirmDialog from '@/components/admin/ConfirmDialog';
import StatusBadge from '@/components/admin/StatusBadge';
import { useAdminCan } from '@/hooks/useAdminCan';
import AdminLayout from '@/Layouts/AdminLayout';

type DeletionPayload = {
    id: number;
    phone: string;
    email?: string | null;
    reason: string;
    reason_label: string;
    comments?: string | null;
    status: string;
    ip_address?: string | null;
    created_at?: string | null;
    processed_at?: string | null;
    user?: {
        id: number;
        name: string | null;
        phone: string | null;
        email?: string | null;
        is_deleted?: boolean;
        user_type?: string | null;
    } | null;
    processed_by?: { id: number; name: string | null } | null;
    cancellation_reason?: string | null;
    cancellation_reason_label?: string | null;
};

type PageProps = {
    flash?: { success?: string | null; error?: string | null };
};

export default function Show({
    deletionRequest,
    canProcess,
}: {
    deletionRequest: DeletionPayload;
    canProcess: boolean;
}) {
    const { flash } = usePage<PageProps>().props;
    const canProcessPermission = useAdminCan('support.deletion_requests.process');
    const [confirmDeleteOpen, setConfirmDeleteOpen] = useState(false);
    const [confirmCancelOpen, setConfirmCancelOpen] = useState(false);
    const [processing, setProcessing] = useState(false);

    const runProcess = () => {
        setProcessing(true);
        router.post(
            `/admin/support/deletion-requests/${deletionRequest.id}/process`,
            {},
            {
                preserveScroll: true,
                onFinish: () => {
                    setProcessing(false);
                    setConfirmDeleteOpen(false);
                },
            },
        );
    };

    const runCancel = () => {
        setProcessing(true);
        router.post(
            `/admin/support/deletion-requests/${deletionRequest.id}/cancel`,
            {},
            {
                preserveScroll: true,
                onFinish: () => {
                    setProcessing(false);
                    setConfirmCancelOpen(false);
                },
            },
        );
    };

    return (
        <AdminLayout title="Deletion request">
            {flash?.success ? (
                <div className="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
                    {flash.success}
                </div>
            ) : null}

            <div className="mb-8 flex flex-wrap items-start justify-between gap-4 rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                <div>
                    <div className="mb-3 flex flex-wrap items-center gap-2">
                        <StatusBadge raw={deletionRequest.status} />
                        <span className="rounded-full bg-neutral-100 px-2 py-0.5 text-[11px] font-semibold uppercase text-neutral-600">
                            #{deletionRequest.id}
                        </span>
                    </div>
                    <h1 className="text-xl font-semibold tracking-tight text-neutral-950">
                        {deletionRequest.reason_label}
                    </h1>
                    <p className="mt-2 text-xs text-neutral-600">
                        {deletionRequest.phone}
                        {deletionRequest.email ? ` · ${deletionRequest.email}` : ''}
                    </p>
                </div>
                <button
                    type="button"
                    className="text-xs font-semibold text-brand underline"
                    onClick={() => router.visit('/admin/support/deletion-requests')}
                >
                    ← Back to list
                </button>
            </div>

            <div className="grid gap-8 lg:grid-cols-[minmax(0,520px)_1fr]">
                <article className="space-y-5 rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                    <div>
                        <p className="text-xs font-semibold uppercase tracking-wide text-neutral-500">Comments</p>
                        <p className="mt-2 whitespace-pre-wrap text-sm text-neutral-800">
                            {deletionRequest.comments?.trim() || '—'}
                        </p>
                    </div>
                    <div className="grid gap-3 text-sm text-neutral-700 sm:grid-cols-2">
                        <div>
                            <p className="text-xs font-semibold uppercase tracking-wide text-neutral-500">Requested</p>
                            <p className="mt-1">
                                {deletionRequest.created_at
                                    ? new Date(deletionRequest.created_at).toLocaleString()
                                    : '—'}
                            </p>
                        </div>
                        <div>
                            <p className="text-xs font-semibold uppercase tracking-wide text-neutral-500">IP</p>
                            <p className="mt-1">{deletionRequest.ip_address ?? '—'}</p>
                        </div>
                        <div>
                            <p className="text-xs font-semibold uppercase tracking-wide text-neutral-500">Processed</p>
                            <p className="mt-1">
                                {deletionRequest.processed_at
                                    ? new Date(deletionRequest.processed_at).toLocaleString()
                                    : '—'}
                            </p>
                        </div>
                        <div>
                            <p className="text-xs font-semibold uppercase tracking-wide text-neutral-500">
                                Processed by
                            </p>
                            <p className="mt-1">{deletionRequest.processed_by?.name ?? '—'}</p>
                        </div>
                        {deletionRequest.status === 'cancelled' && deletionRequest.cancellation_reason_label ? (
                            <div className="sm:col-span-2">
                                <p className="text-xs font-semibold uppercase tracking-wide text-neutral-500">
                                    Cancellation reason
                                </p>
                                <p className="mt-1">{deletionRequest.cancellation_reason_label}</p>
                            </div>
                        ) : null}
                    </div>
                </article>

                <div className="space-y-5">
                    <article className="rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                        <p className="text-xs font-semibold uppercase tracking-wide text-neutral-500">Linked user</p>
                        {deletionRequest.user ? (
                            <div className="mt-3 space-y-1 text-sm text-neutral-800">
                                <p className="font-semibold">{deletionRequest.user.name ?? '—'}</p>
                                <p>{deletionRequest.user.phone}</p>
                                <p>{deletionRequest.user.email ?? 'No email'}</p>
                                <p className="text-xs capitalize text-neutral-500">
                                    {deletionRequest.user.user_type ?? 'user'}
                                    {deletionRequest.user.is_deleted ? ' · already deleted' : ''}
                                </p>
                                {!deletionRequest.user.is_deleted ? (
                                    <a
                                        href={`/admin/users/${deletionRequest.user.id}`}
                                        className="inline-block pt-2 text-xs font-semibold text-brand hover:underline"
                                    >
                                        Open user profile
                                    </a>
                                ) : null}
                            </div>
                        ) : (
                            <p className="mt-3 text-sm text-neutral-600">
                                No matching active user found for this phone. Processing will mark the request done
                                without deleting a user record.
                            </p>
                        )}
                    </article>

                    {canProcess && canProcessPermission ? (
                        <div className="flex flex-wrap gap-3 rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                            <button
                                type="button"
                                className="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700 disabled:opacity-40"
                                disabled={processing}
                                onClick={() => setConfirmDeleteOpen(true)}
                            >
                                Delete account
                            </button>
                            <button
                                type="button"
                                className="rounded-lg border border-neutral-300 px-4 py-2 text-sm font-semibold text-neutral-800 hover:bg-neutral-50 disabled:opacity-40"
                                disabled={processing}
                                onClick={() => setConfirmCancelOpen(true)}
                            >
                                Cancel request
                            </button>
                        </div>
                    ) : null}
                </div>
            </div>

            <ConfirmDialog
                open={confirmDeleteOpen}
                title="Delete this account?"
                confirmLabel="Delete permanently"
                confirmClassName="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700 disabled:opacity-40"
                processing={processing}
                onConfirm={runProcess}
                onCancel={() => setConfirmDeleteOpen(false)}
            >
                <p>
                    This permanently deletes the linked user account (anonymizes identity fields and soft-deletes).
                    The action cannot be undone. Confirm only after verifying the request.
                </p>
            </ConfirmDialog>

            <ConfirmDialog
                open={confirmCancelOpen}
                title="Cancel this deletion request?"
                confirmLabel="Cancel request"
                processing={processing}
                onConfirm={runCancel}
                onCancel={() => setConfirmCancelOpen(false)}
            >
                <p>The account will remain active. The request will be marked cancelled.</p>
            </ConfirmDialog>
        </AdminLayout>
    );
}
