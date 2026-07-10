import AdminLayout from '@/Layouts/AdminLayout';
import StatsCard from '@/components/admin/StatsCard';
import { router } from '@inertiajs/react';
import { FormEvent } from 'react';

type LedgerRow = {
    id: number;
    type: string;
    direction: string;
    amount_kobo: number;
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

export default function Index({
    transactions,
    filters,
    summary,
}: {
    transactions: Paginated<LedgerRow>;
    filters: Filters;
    summary: FinanceSummary;
}) {
    const rows = transactions?.data ?? [];
    const period = summaryPeriodLabel(filters);

    const applyFilters = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        const fd = new FormData(e.currentTarget);
        const next: Record<string, string> = {};
        fd.forEach((v, k) => {
            if (typeof v === 'string' && v.trim() !== '') next[k] = v;
        });
        router.get(route('admin.payments.index'), next, { preserveState: true });
    };

    const exportCsv = () => {
        const params = new URLSearchParams();
        Object.entries(filters).forEach(([k, v]) => {
            if (v) params.set(k, String(v));
        });
        window.location.href = `${route('admin.payments.export')}?${params.toString()}`;
    };

    return (
        <AdminLayout title="Payments">
            <div className="mb-6">
                <p className="text-xs font-medium uppercase tracking-wide text-stone-500">Finance summary · {period}</p>
                <div className="mt-3 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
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

            <div className="rounded-xl border border-stone-200 bg-white p-4 shadow-sm">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 className="text-lg font-semibold text-stone-900">Wallet transaction ledger</h2>
                        <p className="mt-1 text-sm text-stone-500">Immutable wallet movements across customers and artisans.</p>
                    </div>
                    <button
                        type="button"
                        onClick={exportCsv}
                        className="rounded-lg border border-stone-200 px-3 py-2 text-sm font-medium text-brand"
                    >
                        Export CSV
                    </button>
                </div>

                <form onSubmit={applyFilters} className="mt-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
                    <input
                        name="search"
                        defaultValue={filters.search ?? ''}
                        placeholder="Search user or idempotency key"
                        className="rounded-lg border border-stone-200 px-3 py-2 text-sm"
                    />
                    <input
                        name="type"
                        defaultValue={filters.type ?? ''}
                        placeholder="Type (e.g. payout)"
                        className="rounded-lg border border-stone-200 px-3 py-2 text-sm"
                    />
                    <select name="direction" defaultValue={filters.direction ?? ''} className="rounded-lg border border-stone-200 px-3 py-2 text-sm">
                        <option value="">All directions</option>
                        <option value="credit">Credit</option>
                        <option value="debit">Debit</option>
                    </select>
                    <input
                        name="date_from"
                        type="date"
                        defaultValue={filters.date_from ?? ''}
                        className="rounded-lg border border-stone-200 px-3 py-2 text-sm"
                    />
                    <input
                        name="date_to"
                        type="date"
                        defaultValue={filters.date_to ?? ''}
                        className="rounded-lg border border-stone-200 px-3 py-2 text-sm"
                    />
                    <input
                        name="amount_min"
                        defaultValue={filters.amount_min ?? ''}
                        placeholder="Min kobo"
                        className="rounded-lg border border-stone-200 px-3 py-2 text-sm"
                    />
                    <input
                        name="amount_max"
                        defaultValue={filters.amount_max ?? ''}
                        placeholder="Max kobo"
                        className="rounded-lg border border-stone-200 px-3 py-2 text-sm"
                    />
                    <button type="submit" className="rounded-lg bg-brand px-3 py-2 text-sm font-medium text-white">
                        Apply filters
                    </button>
                </form>

                <div className="mt-4 overflow-x-auto">
                    <table className="min-w-full text-left text-sm">
                        <thead>
                            <tr className="border-b border-stone-200 text-stone-500">
                                <th className="px-2 py-2">ID</th>
                                <th className="px-2 py-2">User</th>
                                <th className="px-2 py-2">Type</th>
                                <th className="px-2 py-2">Direction</th>
                                <th className="px-2 py-2">Amount (kobo)</th>
                                <th className="px-2 py-2">When</th>
                            </tr>
                        </thead>
                        <tbody>
                            {rows.length === 0 ? (
                                <tr>
                                    <td colSpan={6} className="px-2 py-6 text-center text-stone-500">
                                        No wallet transactions yet.
                                    </td>
                                </tr>
                            ) : (
                                rows.map((row) => (
                                    <tr key={row.id} className="border-b border-stone-100">
                                        <td className="px-2 py-2">{row.id}</td>
                                        <td className="px-2 py-2">
                                            <div className="font-medium text-stone-900">{row.user_name ?? '—'}</div>
                                            <div className="text-xs text-stone-500">{row.user_phone ?? row.user_email ?? ''}</div>
                                        </td>
                                        <td className="px-2 py-2">{row.type}</td>
                                        <td className="px-2 py-2">{row.direction}</td>
                                        <td className="px-2 py-2">{row.amount_kobo.toLocaleString()}</td>
                                        <td className="px-2 py-2">{row.created_at ? new Date(row.created_at).toLocaleString() : '—'}</td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
            </div>
        </AdminLayout>
    );
}
