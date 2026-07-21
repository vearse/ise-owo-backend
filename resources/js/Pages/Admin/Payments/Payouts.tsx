import AdminLayout from '@/Layouts/AdminLayout';
import AdminDetailDrawer, { AdminDetailJson, AdminDetailSection } from '@/components/admin/AdminDetailDrawer';
import ConfirmDialog from '@/components/admin/ConfirmDialog';
import { useAdminCan } from '@/hooks/useAdminCan';
import { Link, router } from '@inertiajs/react';
import { FormEvent, useState } from 'react';

type PayoutRow = {
    uuid: string;
    status: string;
    speed: string;
    amount_kobo: number;
    fee_kobo: number;
    net_kobo: number;
    bank?: { bank_name?: string; account_number_masked?: string; account_name?: string } | null;
    failure_reason?: string | null;
    requires_review: boolean;
    idempotency_key?: string | null;
    admin_actor_id?: number | null;
    scheduled_for?: string | null;
    processed_at?: string | null;
    created_at?: string | null;
    artisan_name?: string | null;
    artisan_phone?: string | null;
    artisan_user_id?: number | null;
};

type Paginated<T> = {
    data: T[];
    links?: { url: string | null; label: string; active: boolean }[];
};

const ngnFmt = new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN', maximumFractionDigits: 2 });
const koboToNgn = (kobo: number) => ngnFmt.format(kobo / 100);

export default function Payouts({
    payouts,
    filters,
}: {
    payouts: Paginated<PayoutRow>;
    filters: { status?: string };
}) {
    const rows = payouts?.data ?? [];
    const canPayout = useAdminCan('payments.payout');
    const [failUuid, setFailUuid] = useState<string | null>(null);
    const [completeUuid, setCompleteUuid] = useState<string | null>(null);
    const [failReason, setFailReason] = useState('');
    const [actionError, setActionError] = useState<string | null>(null);
    const [processing, setProcessing] = useState(false);
    const [activeRow, setActiveRow] = useState<PayoutRow | null>(null);

    const completeRow = completeUuid ? rows.find((row) => row.uuid === completeUuid) : null;

    const postPayoutAction = (action: 'complete' | 'processing', uuid: string) => {
        setActionError(null);
        setProcessing(true);
        const path =
            action === 'complete'
                ? `/admin/payments/payouts/${uuid}/complete`
                : `/admin/payments/payouts/${uuid}/processing`;

        router.post(path, {}, {
            onSuccess: () => {
                setCompleteUuid(null);
            },
            onError: (errors) => {
                const payoutError = typeof errors.payout === 'string' ? errors.payout : null;
                setActionError(payoutError ?? 'Could not update payout. Check your permissions or try again.');
            },
            onFinish: () => setProcessing(false),
        });
    };

    const submitFail = (e: FormEvent) => {
        e.preventDefault();
        if (!failUuid || !failReason.trim()) return;
        setProcessing(true);
        router.post(`/admin/payments/payouts/${failUuid}/fail`, { reason: failReason }, {
            onSuccess: () => {
                setFailUuid(null);
                setFailReason('');
                setActionError(null);
            },
            onError: (errors) => {
                const payoutError = typeof errors.payout === 'string' ? errors.payout : null;
                setActionError(payoutError ?? 'Could not mark payout as failed.');
            },
            onFinish: () => setProcessing(false),
        });
    };

    return (
        <AdminLayout title="Payouts">
            {!canPayout ? (
                <div className="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                    You can view the payout queue but need the <span className="font-semibold">payments.payout</span> permission to
                    mark payouts sent or failed.
                </div>
            ) : null}
            {actionError ? (
                <div className="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">{actionError}</div>
            ) : null}
            <div className="rounded-xl border border-stone-200 bg-white p-4 shadow-sm">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 className="text-lg font-semibold text-stone-900">Artisan payout queue</h2>
                        <p className="mt-1 text-sm text-stone-500">
                            Approve manual bank transfers and mark payouts sent or failed. Click a row for full details.
                        </p>
                    </div>
                    <select
                        className="rounded-lg border border-stone-200 px-3 py-2 text-sm"
                        value={filters.status ?? ''}
                        onChange={(e) =>
                            router.get('/admin/payments/payouts', { status: e.target.value || undefined }, { preserveState: true })
                        }
                    >
                        <option value="">All statuses</option>
                        <option value="queued">Queued</option>
                        <option value="processing">Processing</option>
                        <option value="completed">Completed</option>
                        <option value="failed">Failed</option>
                    </select>
                </div>

                <div className="mt-4 overflow-x-auto">
                    <table className="min-w-full text-left text-sm">
                        <thead>
                            <tr className="border-b border-stone-200 text-stone-500">
                                <th className="px-2 py-2">Artisan</th>
                                <th className="px-2 py-2">Amount</th>
                                <th className="px-2 py-2">Fee</th>
                                <th className="px-2 py-2">Net</th>
                                <th className="px-2 py-2">Speed</th>
                                <th className="px-2 py-2">Bank</th>
                                <th className="px-2 py-2">Status</th>
                                <th className="px-2 py-2">When</th>
                                <th className="px-2 py-2">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            {rows.length === 0 ? (
                                <tr>
                                    <td colSpan={9} className="px-2 py-6 text-center text-stone-500">
                                        No payout requests yet.
                                    </td>
                                </tr>
                            ) : (
                                rows.map((row) => (
                                    <tr
                                        key={row.uuid}
                                        className="cursor-pointer border-b border-stone-100 align-top hover:bg-stone-50"
                                        onClick={() => setActiveRow(row)}
                                    >
                                        <td className="px-2 py-2">
                                            <div className="font-medium text-stone-900">{row.artisan_name ?? '—'}</div>
                                            <div className="text-xs text-stone-500">{row.artisan_phone ?? ''}</div>
                                        </td>
                                        <td className="px-2 py-2">₦{(row.amount_kobo / 100).toLocaleString()}</td>
                                        <td className="px-2 py-2">₦{(row.fee_kobo / 100).toLocaleString()}</td>
                                        <td className="px-2 py-2 font-semibold">₦{(row.net_kobo / 100).toLocaleString()}</td>
                                        <td className="px-2 py-2 capitalize">{row.speed}</td>
                                        <td className="px-2 py-2">
                                            <div>{row.bank?.bank_name ?? '—'}</div>
                                            <div className="text-xs text-stone-500">{row.bank?.account_number_masked}</div>
                                        </td>
                                        <td className="px-2 py-2">
                                            <span className="rounded-full bg-stone-100 px-2 py-0.5 text-xs font-semibold uppercase">
                                                {row.status}
                                            </span>
                                            {row.requires_review ? (
                                                <div className="mt-1 text-xs text-amber-700">Review required</div>
                                            ) : null}
                                            {row.failure_reason ? (
                                                <div className="mt-1 text-xs text-red-700">{row.failure_reason}</div>
                                            ) : null}
                                        </td>
                                        <td className="px-2 py-2 text-xs text-stone-500">
                                            <div>{row.created_at ? new Date(row.created_at).toLocaleString() : '—'}</div>
                                            {row.scheduled_for ? (
                                                <div className="mt-1 text-violet-700">
                                                    Due {new Date(row.scheduled_for).toLocaleString()}
                                                </div>
                                            ) : null}
                                        </td>
                                        <td
                                            className="px-2 py-2"
                                            onClick={(e) => e.stopPropagation()}
                                        >
                                            {row.status === 'queued' || row.status === 'processing' ? (
                                                canPayout ? (
                                                <div className="flex flex-col gap-1">
                                                    {row.status === 'queued' ? (
                                                        <button
                                                            type="button"
                                                            className="rounded bg-stone-100 px-2 py-1 text-xs font-medium"
                                                            onClick={() => postPayoutAction('processing', row.uuid)}
                                                            disabled={processing}
                                                        >
                                                            Processing
                                                        </button>
                                                    ) : null}
                                                    <button
                                                        type="button"
                                                        className="rounded bg-brand px-2 py-1 text-xs font-medium text-white"
                                                        onClick={() => setCompleteUuid(row.uuid)}
                                                        disabled={processing}
                                                    >
                                                        Mark sent
                                                    </button>
                                                    <button
                                                        type="button"
                                                        className="rounded border border-red-200 px-2 py-1 text-xs font-medium text-red-700"
                                                        onClick={() => setFailUuid(row.uuid)}
                                                    >
                                                        Mark failed
                                                    </button>
                                                </div>
                                                ) : (
                                                    <span className="text-xs text-stone-400">No payout permission</span>
                                                )
                                            ) : (
                                                <span className="text-xs text-stone-400">—</span>
                                            )}
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
            </div>

            {failUuid ? (
                <form onSubmit={submitFail} className="mt-4 rounded-xl border border-red-200 bg-red-50 p-4">
                    <h3 className="font-semibold text-red-900">Mark payout as failed</h3>
                    <textarea
                        className="mt-2 w-full rounded-lg border border-red-200 p-2 text-sm"
                        rows={3}
                        placeholder="Failure reason shown to artisan"
                        value={failReason}
                        onChange={(e) => setFailReason(e.target.value)}
                        required
                    />
                    <div className="mt-2 flex gap-2">
                        <button
                            type="submit"
                            className="rounded bg-red-700 px-3 py-1.5 text-sm font-medium text-white disabled:opacity-40"
                            disabled={processing}
                        >
                            Confirm fail + reverse wallet
                        </button>
                        <button
                            type="button"
                            className="rounded border border-stone-300 px-3 py-1.5 text-sm"
                            onClick={() => setFailUuid(null)}
                            disabled={processing}
                        >
                            Cancel
                        </button>
                    </div>
                </form>
            ) : null}

            <ConfirmDialog
                open={completeUuid != null}
                title="Mark payout as sent"
                confirmLabel="Confirm sent"
                processing={processing}
                onCancel={() => setCompleteUuid(null)}
                onConfirm={() => {
                    if (completeUuid) {
                        postPayoutAction('complete', completeUuid);
                    }
                }}
            >
                {completeRow ? (
                    <>
                        <p>
                            Confirm the bank transfer of{' '}
                            <span className="font-semibold text-neutral-900">
                                ₦{(completeRow.net_kobo / 100).toLocaleString()}
                            </span>{' '}
                            to <span className="font-semibold text-neutral-900">{completeRow.artisan_name ?? 'this artisan'}</span>.
                        </p>
                        <p className="mt-2">
                            {completeRow.bank?.bank_name ?? 'Bank'} · {completeRow.bank?.account_number_masked ?? '—'}
                            {completeRow.bank?.account_name ? ` · ${completeRow.bank.account_name}` : ''}
                        </p>
                        <p className="mt-2 text-xs text-neutral-500">This marks the payout completed and cannot be undone from this screen.</p>
                    </>
                ) : (
                    <p>Confirm this payout has been sent to the artisan&apos;s bank account.</p>
                )}
            </ConfirmDialog>

            <AdminDetailDrawer
                open={activeRow != null}
                eyebrow="Payout request"
                title={
                    activeRow
                        ? `${activeRow.artisan_name ?? 'Artisan'} · ${koboToNgn(activeRow.net_kobo)}`
                        : 'Details'
                }
                onClose={() => setActiveRow(null)}
                widthClassName="max-w-md"
            >
                {activeRow ? (
                    <>
                        <AdminDetailSection title="UUID">
                            <AdminDetailJson value={activeRow.uuid} />
                        </AdminDetailSection>
                        <AdminDetailSection title="Artisan">
                            <p className="font-medium text-neutral-900">{activeRow.artisan_name ?? '—'}</p>
                            <p className="mt-1 text-xs text-neutral-600">{activeRow.artisan_phone ?? '—'}</p>
                            {activeRow.artisan_user_id ? (
                                <Link
                                    href={`/admin/users/${activeRow.artisan_user_id}`}
                                    className="mt-2 inline-block text-xs font-semibold text-brand hover:underline"
                                >
                                    Open user profile →
                                </Link>
                            ) : null}
                        </AdminDetailSection>
                        <AdminDetailSection title="Amounts">
                            <AdminDetailJson
                                value={{
                                    amount: koboToNgn(activeRow.amount_kobo),
                                    fee: koboToNgn(activeRow.fee_kobo),
                                    net: koboToNgn(activeRow.net_kobo),
                                }}
                            />
                        </AdminDetailSection>
                        <AdminDetailSection title="Status / speed">
                            <AdminDetailJson
                                value={{
                                    status: activeRow.status,
                                    speed: activeRow.speed,
                                    requires_review: activeRow.requires_review,
                                }}
                            />
                        </AdminDetailSection>
                        <AdminDetailSection title="Bank snapshot">
                            {activeRow.bank?.bank_name ? (
                                <View className="rounded-lg border border-neutral-200 bg-neutral-50 px-3 py-3 text-sm text-neutral-800">
                                    <p className="font-semibold text-neutral-900">{activeRow.bank.bank_name}</p>
                                    <p className="mt-1">{activeRow.bank.account_name ?? '—'}</p>
                                    <p className="mt-1 text-neutral-600">
                                        {activeRow.bank.account_number_masked ?? '—'}
                                    </p>
                                    {activeRow.bank.label ? (
                                        <p className="mt-1 text-xs text-neutral-500">Label: {activeRow.bank.label}</p>
                                    ) : null}
                                </View>
                            ) : (
                                <AdminDetailJson value={activeRow.bank ?? {}} />
                            )}
                        </AdminDetailSection>
                        <AdminDetailSection title="Failure reason">
                            <AdminDetailJson value={activeRow.failure_reason} />
                        </AdminDetailSection>
                        <AdminDetailSection title="Timing">
                            <AdminDetailJson
                                value={{
                                    created_at: activeRow.created_at
                                        ? new Date(activeRow.created_at).toLocaleString()
                                        : null,
                                    scheduled_for: activeRow.scheduled_for
                                        ? new Date(activeRow.scheduled_for).toLocaleString()
                                        : null,
                                    processed_at: activeRow.processed_at
                                        ? new Date(activeRow.processed_at).toLocaleString()
                                        : null,
                                }}
                            />
                        </AdminDetailSection>
                        <AdminDetailSection title="Ids">
                            <AdminDetailJson
                                value={{
                                    idempotency_key: activeRow.idempotency_key,
                                    admin_actor_id: activeRow.admin_actor_id,
                                }}
                            />
                        </AdminDetailSection>
                    </>
                ) : null}
            </AdminDetailDrawer>
        </AdminLayout>
    );
}
