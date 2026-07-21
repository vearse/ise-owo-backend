import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';

import ConfirmDialog from '@/components/admin/ConfirmDialog';
import StatusBadge from '@/components/admin/StatusBadge';
import { useAdminCan } from '@/hooks/useAdminCan';

export type StrikeRow = {
    id: number;
    reason_code: string;
    description: string | null;
    suspension_hours: number;
    suspended_until: string | null;
    issued_by_type?: string | null;
    issued_by?: { name?: string | null } | null;
    status: string;
    cleared_at?: string | null;
    clear_reason?: string | null;
    created_at?: string | null;
    job?: { uuid?: string | null; title?: string | null } | null;
};

export type SuspensionState = {
    is_suspended: boolean;
    suspended_until: string | null;
    hours_remaining: number | null;
    active_strike_count: number;
};

type Props = {
    profileId: number;
    strikes: StrikeRow[];
    suspension: SuspensionState;
};

const fmtDt = (iso: string | null | undefined) =>
    iso ? new Date(iso).toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'short' }) : '—';

export default function ArtisanStrikesPanel({ profileId, strikes, suspension }: Props) {
    const canOverride = useAdminCan('payments.override');
    const [clearStrikeId, setClearStrikeId] = useState<number | null>(null);
    const [clearReason, setClearReason] = useState('');
    const [reinstateOpen, setReinstateOpen] = useState(false);
    const [reinstateReason, setReinstateReason] = useState('');
    const [processing, setProcessing] = useState(false);

    const manualForm = useForm({
        reason_code: 'admin_manual',
        description: '',
        suspension_hours: 5,
    });

    const submitManualStrike = () => {
        manualForm.post(`/admin/artisans/${profileId}/strikes`, {
            preserveScroll: true,
            onSuccess: () => manualForm.reset('description'),
        });
    };

    const confirmClearStrike = () => {
        if (clearStrikeId == null) {
            return;
        }

        setProcessing(true);
        router.delete(`/admin/artisans/${profileId}/strikes/${clearStrikeId}`, {
            data: { clear_reason: clearReason || null },
            preserveScroll: true,
            onFinish: () => {
                setProcessing(false);
                setClearStrikeId(null);
                setClearReason('');
            },
        });
    };

    const confirmReinstate = () => {
        setProcessing(true);
        router.post(
            `/admin/artisans/${profileId}/reinstate`,
            { reason: reinstateReason || null },
            {
                preserveScroll: true,
                onFinish: () => {
                    setProcessing(false);
                    setReinstateOpen(false);
                    setReinstateReason('');
                },
            },
        );
    };

    return (
        <div className="rounded-xl border border-neutral-200 bg-white shadow-sm">
            <div className="border-b border-neutral-100 px-4 py-3">
                <h3 className="text-lg font-semibold text-neutral-900">Strikes &amp; suspension</h3>
                <p className="mt-1 text-xs text-neutral-600">
                    Strike history, active suspension, and override actions for this artisan profile.
                </p>
            </div>
            {suspension.is_suspended ? (
                <div className="border-b border-red-200 bg-red-50 px-4 py-3 text-sm text-red-950">
                    <p className="font-semibold">Account suspended</p>
                    <p className="mt-1 text-xs text-red-900">
                        Until {fmtDt(suspension.suspended_until)}
                        {suspension.hours_remaining != null ? ` · ${suspension.hours_remaining}h remaining` : null}
                        {' · '}
                        {suspension.active_strike_count} active strike{suspension.active_strike_count === 1 ? '' : 's'}
                    </p>
                    {canOverride ? (
                        <button
                            type="button"
                            className="mt-2 rounded-lg border border-red-300 bg-white px-3 py-1.5 text-xs font-semibold text-red-900 hover:bg-red-100/60"
                            onClick={() => setReinstateOpen(true)}
                        >
                            Reinstate now
                        </button>
                    ) : null}
                </div>
            ) : (
                <div className="border-b border-neutral-100 px-4 py-3 text-sm text-neutral-700">
                    <span className="font-semibold text-neutral-900">Not suspended</span>
                    <span className="text-neutral-500"> · </span>
                    {suspension.active_strike_count} active strike{suspension.active_strike_count === 1 ? '' : 's'}
                </div>
            )}

            <div className="border-b border-neutral-100 px-4 py-3">
                <h3 className="text-sm font-semibold text-neutral-900">Strike history</h3>
            </div>

            <div className="overflow-auto">
                <table className="min-w-full divide-y text-sm">
                    <thead className="bg-neutral-50 text-left text-[11px] font-semibold uppercase text-neutral-600">
                        <tr>
                            <th className="px-4 py-2">When</th>
                            <th className="px-4 py-2">Reason</th>
                            <th className="px-4 py-2">Status</th>
                            <th className="px-4 py-2">Suspension</th>
                            <th className="px-4 py-2">Job</th>
                            {canOverride ? <th className="px-4 py-2">Actions</th> : null}
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {!strikes.length ? (
                            <tr>
                                <td colSpan={canOverride ? 6 : 5} className="px-4 py-4 text-sm text-neutral-600">
                                    No strikes on record.
                                </td>
                            </tr>
                        ) : (
                            strikes.map((strike) => (
                                <tr key={strike.id}>
                                    <td className="whitespace-nowrap px-4 py-2 text-xs text-neutral-700">{fmtDt(strike.created_at)}</td>
                                    <td className="px-4 py-2 align-top">
                                        <p className="font-medium text-neutral-900">{strike.reason_code.replace(/_/g, ' ')}</p>
                                        {strike.description ? (
                                            <p className="mt-0.5 max-w-xs text-xs text-neutral-600">{strike.description}</p>
                                        ) : null}
                                        {strike.issued_by?.name ? (
                                            <p className="mt-0.5 text-[10px] uppercase text-neutral-500">Issued by {strike.issued_by.name}</p>
                                        ) : strike.issued_by_type ? (
                                            <p className="mt-0.5 text-[10px] uppercase text-neutral-500">{strike.issued_by_type}</p>
                                        ) : null}
                                    </td>
                                    <td className="px-4 py-2 align-top">
                                        <StatusBadge raw={strike.status} />
                                        {strike.cleared_at ? (
                                            <p className="mt-1 text-[10px] text-neutral-500">Cleared {fmtDt(strike.cleared_at)}</p>
                                        ) : null}
                                        {strike.clear_reason ? (
                                            <p className="mt-0.5 max-w-xs text-[10px] text-neutral-600">{strike.clear_reason}</p>
                                        ) : null}
                                    </td>
                                    <td className="whitespace-nowrap px-4 py-2 text-xs text-neutral-700">
                                        {strike.suspension_hours}h
                                        {strike.suspended_until ? (
                                            <>
                                                <br />
                                                <span className="text-neutral-500">until {fmtDt(strike.suspended_until)}</span>
                                            </>
                                        ) : null}
                                    </td>
                                    <td className="px-4 py-2 text-xs text-neutral-700">
                                        {strike.job?.title ?? (strike.job?.uuid ? strike.job.uuid.slice(0, 8) : '—')}
                                    </td>
                                    {canOverride ? (
                                        <td className="px-4 py-2 align-top">
                                            {strike.status === 'active' ? (
                                                <button
                                                    type="button"
                                                    className="rounded-lg border border-neutral-300 px-2 py-1 text-[11px] font-semibold text-neutral-800 hover:bg-neutral-50"
                                                    onClick={() => {
                                                        setClearStrikeId(strike.id);
                                                        setClearReason('');
                                                    }}
                                                >
                                                    Clear
                                                </button>
                                            ) : (
                                                <span className="text-xs text-neutral-400">—</span>
                                            )}
                                        </td>
                                    ) : null}
                                </tr>
                            ))
                        )}
                    </tbody>
                </table>
            </div>

            {canOverride ? (
                <div className="border-t border-neutral-100 px-4 py-4">
                    <h4 className="text-[11px] font-semibold uppercase text-neutral-500">Issue manual strike</h4>
                    <div className="mt-3 grid gap-3 sm:grid-cols-2">
                        <label className="block text-xs font-medium text-neutral-700 sm:col-span-2">
                            Description
                            <textarea
                                required
                                rows={3}
                                className="mt-1 block w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                                value={manualForm.data.description}
                                onChange={(e) => manualForm.setData('description', e.target.value)}
                            />
                        </label>
                        <label className="block text-xs font-medium text-neutral-700">
                            Suspension hours (4–6)
                            <input
                                type="number"
                                min={4}
                                max={6}
                                step={0.5}
                                className="mt-1 block w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                                value={manualForm.data.suspension_hours}
                                onChange={(e) => manualForm.setData('suspension_hours', Number(e.target.value))}
                            />
                        </label>
                    </div>
                    <button
                        type="button"
                        disabled={manualForm.processing || !manualForm.data.description.trim()}
                        className="mt-3 rounded-lg bg-brand px-3 py-2 text-xs font-semibold text-white hover:opacity-90 disabled:opacity-40"
                        onClick={submitManualStrike}
                    >
                        Issue strike
                    </button>
                    {manualForm.errors.description ? (
                        <p className="mt-2 text-xs text-red-600">{manualForm.errors.description}</p>
                    ) : null}
                    {manualForm.errors.suspension_hours ? (
                        <p className="mt-2 text-xs text-red-600">{manualForm.errors.suspension_hours}</p>
                    ) : null}
                </div>
            ) : null}

            <ConfirmDialog
                open={clearStrikeId != null}
                title="Clear strike"
                confirmLabel="Clear strike"
                confirmClassName="rounded-lg bg-red-700 px-4 py-2 text-sm font-semibold text-white hover:opacity-90 disabled:opacity-40"
                processing={processing}
                onCancel={() => {
                    setClearStrikeId(null);
                    setClearReason('');
                }}
                onConfirm={confirmClearStrike}
            >
                <p>This removes the strike from the artisan&apos;s active count and may shorten suspension.</p>
                <label className="mt-3 block text-xs font-medium text-neutral-700">
                    Reason (optional)
                    <textarea
                        rows={3}
                        className="mt-1 block w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                        value={clearReason}
                        onChange={(e) => setClearReason(e.target.value)}
                    />
                </label>
            </ConfirmDialog>

            <ConfirmDialog
                open={reinstateOpen}
                title="Reinstate artisan"
                confirmLabel="Reinstate"
                processing={processing}
                onCancel={() => {
                    setReinstateOpen(false);
                    setReinstateReason('');
                }}
                onConfirm={confirmReinstate}
            >
                <p>Immediately lift strike suspension and restore marketplace access.</p>
                <label className="mt-3 block text-xs font-medium text-neutral-700">
                    Reason (optional)
                    <textarea
                        rows={3}
                        className="mt-1 block w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                        value={reinstateReason}
                        onChange={(e) => setReinstateReason(e.target.value)}
                    />
                </label>
            </ConfirmDialog>
        </div>
    );
}
