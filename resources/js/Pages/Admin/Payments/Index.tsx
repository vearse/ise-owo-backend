import AdminLayout from '@/Layouts/AdminLayout';
import AdminDetailDrawer, { AdminDetailJson, AdminDetailSection } from '@/components/admin/AdminDetailDrawer';
import StatsCard from '@/components/admin/StatsCard';
import { Link, router } from '@inertiajs/react';
import { FormEvent, useState } from 'react';

type LedgerRow = {
    id: number;
    wallet_id?: number | null;
    user_id?: number | null;
    type: string;
    direction: string;
    amount_kobo: number;
    available_after_kobo?: number | null;
    escrow_after_kobo?: number | null;
    reference_type?: string | null;
    reference_id?: number | null;
    user_name?: string | null;
    user_phone?: string | null;
    user_email?: string | null;
    idempotency_key?: string | null;
    metadata?: Record<string, unknown> | null;
    created_at?: string | null;
};

type Paginated<T> = {
    data: T[];
    links?: { url: string | null; label: string; active: boolean }[];
};

type Filters = {
    type?: string;
    direction?: string;
    search?: string;
    date_from?: string;
    date_to?: string;
    amount_min?: string;
    amount_max?: string;
};

type FinanceSummary = {
    admin_wallet_kobo: number;
    booking_fees_kobo: number;
    platform_fees_kobo: number;
    refunds_issued_kobo: number;
    top_ups_kobo: number;
    payouts_kobo: number;
    escrow_held_kobo: number;
    completed_job_value_kobo: number;
};

const ngnFmt = new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN', maximumFractionDigits: 2 });
const koboToNgn = (kobo: number) => ngnFmt.format(kobo / 100);

function summaryPeriodLabel(filters: Filters): string {
    if (filters.date_from && filters.date_to) {
        return `${filters.date_from} → ${filters.date_to}`;
    }
    if (filters.date_from) {
        return `From ${filters.date_from}`;
    }
    if (filters.date_to) {
        return `Through ${filters.date_to}`;
    }

    return 'All time';
}

function formatMetadata(metadata: Record<string, unknown> | null | undefined): string {
    if (!metadata || Object.keys(metadata).length === 0) {
        return '—';
    }

    try {
        const text = JSON.stringify(metadata);
        return text.length > 120 ? `${text.slice(0, 117)}…` : text;
    } catch {
        return '—';
    }
}

function koboFilterToNgnDisplay(kobo?: string): string {
    if (!kobo || kobo.trim() === '') {
        return '';
    }
    const n = Number(kobo);
    if (!Number.isFinite(n) || n <= 0) {
        return '';
    }

    return String(n / 100);
}

function ngnInputToKoboFilter(ngn?: string): string {
    if (!ngn || ngn.trim() === '') {
        return '';
    }
    const n = Number(ngn.replace(/[^\d.]/g, ''));
    if (!Number.isFinite(n) || n <= 0) {
        return '';
    }

    return String(Math.round(n * 100));
}

export default function Index({
    transactions,
    filters,
    summary,
    pending_payouts = 0,
}: {
    transactions: Paginated<LedgerRow>;
    filters: Filters;
    summary: FinanceSummary;
    pending_payouts?: number;
}) {
    const rows = transactions?.data ?? [];
    const period = summaryPeriodLabel(filters);
    const [activeRow, setActiveRow] = useState<LedgerRow | null>(null);

    const applyFilters = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        const fd = new FormData(e.currentTarget);
        const next: Record<string, string> = {};
        fd.forEach((v, k) => {
            if (typeof v !== 'string' || v.trim() === '') {
                return;
            }
            if (k === 'amount_min' || k === 'amount_max') {
                const kobo = ngnInputToKoboFilter(v);
                if (kobo) {
                    next[k] = kobo;
                }
                return;
            }
            next[k] = v;
        });
        router.get('/admin/payments', next, { preserveState: true });
    };

    const exportCsv = () => {
        const params = new URLSearchParams();
        Object.entries(filters).forEach(([k, v]) => {
            if (v) params.set(k, String(v));
        });
        window.location.href = `/admin/payments/export?${params.toString()}`;
    };

    return (
        <AdminLayout title="Payments">
            <div className="mb-6 flex flex-wrap gap-2">
                <Link
                    href="/admin/payments/wallets"
                    prefetch
                    className="rounded-lg border border-neutral-200 bg-white px-3 py-2 text-sm font-semibold text-brand shadow-sm hover:bg-neutral-50"
                >
                    User wallets
                </Link>
                <Link
                    href="/admin/payments/payouts"
                    prefetch
                    className="rounded-lg border border-neutral-200 bg-white px-3 py-2 text-sm font-semibold text-brand shadow-sm hover:bg-neutral-50"
                >
                    Payout queue
                </Link>
            </div>

            {pending_payouts > 0 ? (
                <div className="mb-8 rounded-xl border border-violet-200 bg-violet-50 p-6 text-sm text-violet-950">
                    <span className="font-semibold">{pending_payouts}</span> artisan payout
                    {pending_payouts === 1 ? '' : 's'} awaiting bank transfer —
                    <Link
                        href="/admin/payments/payouts"
                        className="ml-2 font-semibold text-brand underline underline-offset-2"
                    >
                        Payout queue
                    </Link>
                </div>
            ) : null}

            <div className="mb-8">
                <p className="text-sm font-semibold uppercase tracking-wide text-stone-500">Finance summary · {period}</p>
                <div className="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <StatsCard
                        title="Admin wallet"
                        value={koboToNgn(summary.admin_wallet_kobo)}
                        subtitle="Booking + artisan service fees"
                        className="ring-2 ring-brand/20"
                    />
                    <StatsCard
                        title="Total booking fee"
                        value={koboToNgn(summary.booking_fees_kobo)}
                        subtitle="Released jobs + forfeited on cancel"
                    />
                    <StatsCard
                        title="Artisan service fee"
                        value={koboToNgn(summary.platform_fees_kobo)}
                        subtitle="Platform cut on completed jobs"
                    />
                    <StatsCard
                        title="Completed job value"
                        value={koboToNgn(summary.completed_job_value_kobo)}
                        subtitle="Gross agreed price (GMV)"
                    />
                    <StatsCard
                        title="Refunds issued"
                        value={koboToNgn(summary.refunds_issued_kobo)}
                        subtitle="Returned to customers"
                    />
                    <StatsCard
                        title="Wallet top-ups"
                        value={koboToNgn(summary.top_ups_kobo)}
                        subtitle="Customer wallet funding"
                    />
                    <StatsCard
                        title="Artisan payouts"
                        value={koboToNgn(summary.payouts_kobo)}
                        subtitle="Paid out to artisans"
                    />
                    <StatsCard
                        title="Escrow held"
                        value={koboToNgn(summary.escrow_held_kobo)}
                        subtitle="Current balance across wallets"
                    />
                </div>
            </div>

            <div className="rounded-xl border border-stone-200 bg-white p-5 shadow-sm">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 className="text-xl font-semibold text-stone-900">Wallet transaction ledger</h2>
                        <p className="mt-1 text-base text-stone-500">
                            Immutable wallet movements across customers and artisans. Click a row for full details.
                        </p>
                    </div>
                    <button
                        type="button"
                        onClick={exportCsv}
                        className="rounded-lg border border-stone-200 px-4 py-2.5 text-base font-medium text-brand"
                    >
                        Export CSV
                    </button>
                </div>

                <form onSubmit={applyFilters} className="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <input
                        name="search"
                        defaultValue={filters.search ?? ''}
                        placeholder="Search user or idempotency key"
                        className="rounded-lg border border-stone-200 px-3 py-2.5 text-base"
                    />
                    <input
                        name="type"
                        defaultValue={filters.type ?? ''}
                        placeholder="Type (e.g. payout)"
                        className="rounded-lg border border-stone-200 px-3 py-2.5 text-base"
                    />
                    <select name="direction" defaultValue={filters.direction ?? ''} className="rounded-lg border border-stone-200 px-3 py-2.5 text-base">
                        <option value="">All directions</option>
                        <option value="credit">Credit</option>
                        <option value="debit">Debit</option>
                    </select>
                    <input
                        name="date_from"
                        type="date"
                        defaultValue={filters.date_from ?? ''}
                        className="rounded-lg border border-stone-200 px-3 py-2.5 text-base"
                    />
                    <input
                        name="date_to"
                        type="date"
                        defaultValue={filters.date_to ?? ''}
                        className="rounded-lg border border-stone-200 px-3 py-2.5 text-base"
                    />
                    <input
                        name="amount_min"
                        defaultValue={koboFilterToNgnDisplay(filters.amount_min)}
                        placeholder="Min amount (₦)"
                        className="rounded-lg border border-stone-200 px-3 py-2.5 text-base"
                    />
                    <input
                        name="amount_max"
                        defaultValue={koboFilterToNgnDisplay(filters.amount_max)}
                        placeholder="Max amount (₦)"
                        className="rounded-lg border border-stone-200 px-3 py-2.5 text-base"
                    />
                    <button type="submit" className="rounded-lg bg-brand px-4 py-2.5 text-base font-medium text-white">
                        Apply filters
                    </button>
                </form>

                <div className="mt-5 overflow-x-auto">
                    <table className="min-w-full text-left text-base">
                        <thead>
                            <tr className="border-b border-stone-200 text-sm font-semibold uppercase tracking-wide text-stone-500">
                                <th className="px-3 py-3">ID</th>
                                <th className="px-3 py-3">User</th>
                                <th className="px-3 py-3">Type</th>
                                <th className="px-3 py-3">Direction</th>
                                <th className="px-3 py-3">Amount</th>
                                <th className="min-w-[220px] px-3 py-3">Metadata</th>
                                <th className="px-3 py-3">When</th>
                            </tr>
                        </thead>
                        <tbody>
                            {rows.length === 0 ? (
                                <tr>
                                    <td colSpan={7} className="px-3 py-8 text-center text-base text-stone-500">
                                        No wallet transactions yet.
                                    </td>
                                </tr>
                            ) : (
                                rows.map((row) => (
                                    <tr
                                        key={row.id}
                                        className="cursor-pointer border-b border-stone-100 align-top hover:bg-stone-50"
                                        onClick={() => setActiveRow(row)}
                                    >
                                        <td className="px-3 py-3 font-medium text-stone-800">{row.id}</td>
                                        <td className="px-3 py-3">
                                            <div className="font-semibold text-stone-900">{row.user_name ?? '—'}</div>
                                            <div className="text-sm text-stone-500">{row.user_phone ?? row.user_email ?? ''}</div>
                                            {row.idempotency_key ? (
                                                <div className="mt-1 text-xs text-stone-400">Key: {row.idempotency_key}</div>
                                            ) : null}
                                        </td>
                                        <td className="px-3 py-3 capitalize text-stone-800">{row.type.replace(/_/g, ' ')}</td>
                                        <td className="px-3 py-3 capitalize text-stone-800">{row.direction}</td>
                                        <td className="px-3 py-3 font-semibold text-stone-900">{koboToNgn(row.amount_kobo)}</td>
                                        <td className="max-w-xs px-3 py-3">
                                            <code className="block whitespace-pre-wrap break-all rounded-lg bg-stone-50 px-2 py-1.5 text-xs leading-5 text-stone-700">
                                                {formatMetadata(row.metadata)}
                                            </code>
                                        </td>
                                        <td className="whitespace-nowrap px-3 py-3 text-stone-700">
                                            {row.created_at ? new Date(row.created_at).toLocaleString() : '—'}
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
            </div>

            <AdminDetailDrawer
                open={activeRow != null}
                eyebrow="Wallet transaction"
                title={
                    activeRow
                        ? `${activeRow.type.replace(/_/g, ' ')} · ${koboToNgn(activeRow.amount_kobo)}`
                        : 'Details'
                }
                onClose={() => setActiveRow(null)}
                widthClassName="max-w-md"
            >
                {activeRow ? (
                    <>
                        <AdminDetailSection title="ID">
                            <AdminDetailJson value={activeRow.id} />
                        </AdminDetailSection>
                        <AdminDetailSection title="User">
                            <p className="font-medium text-neutral-900">{activeRow.user_name ?? '—'}</p>
                            <p className="mt-1 text-xs text-neutral-600">{activeRow.user_phone ?? activeRow.user_email ?? '—'}</p>
                            {activeRow.user_id ? (
                                <Link
                                    href={`/admin/users/${activeRow.user_id}`}
                                    className="mt-2 inline-block text-xs font-semibold text-brand hover:underline"
                                    onClick={(e) => e.stopPropagation()}
                                >
                                    Open user profile →
                                </Link>
                            ) : null}
                        </AdminDetailSection>
                        <AdminDetailSection title="Type / direction">
                            <AdminDetailJson
                                value={`${activeRow.type.replace(/_/g, ' ')} · ${activeRow.direction}`}
                            />
                        </AdminDetailSection>
                        <AdminDetailSection title="Amount">
                            <AdminDetailJson value={koboToNgn(activeRow.amount_kobo)} />
                        </AdminDetailSection>
                        <AdminDetailSection title="Balances after">
                            <AdminDetailJson
                                value={{
                                    available:
                                        activeRow.available_after_kobo != null
                                            ? koboToNgn(activeRow.available_after_kobo)
                                            : null,
                                    escrow:
                                        activeRow.escrow_after_kobo != null
                                            ? koboToNgn(activeRow.escrow_after_kobo)
                                            : null,
                                }}
                            />
                        </AdminDetailSection>
                        <AdminDetailSection title="Reference">
                            <AdminDetailJson
                                value={{
                                    type: activeRow.reference_type,
                                    id: activeRow.reference_id,
                                    wallet_id: activeRow.wallet_id,
                                }}
                            />
                        </AdminDetailSection>
                        <AdminDetailSection title="Idempotency key">
                            <AdminDetailJson value={activeRow.idempotency_key} />
                        </AdminDetailSection>
                        <AdminDetailSection title="Created at">
                            <AdminDetailJson
                                value={
                                    activeRow.created_at
                                        ? new Date(activeRow.created_at).toLocaleString()
                                        : null
                                }
                            />
                        </AdminDetailSection>
                        <AdminDetailSection title="Metadata">
                            <AdminDetailJson value={activeRow.metadata ?? {}} />
                        </AdminDetailSection>
                    </>
                ) : null}
            </AdminDetailDrawer>
        </AdminLayout>
    );
}
