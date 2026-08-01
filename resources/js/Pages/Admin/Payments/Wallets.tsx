import AdminLayout from '@/Layouts/AdminLayout';
import AdminDetailDrawer, { AdminDetailJson, AdminDetailSection } from '@/components/admin/AdminDetailDrawer';
import StatsCard from '@/components/admin/StatsCard';
import { Link, router } from '@inertiajs/react';
import { FormEvent } from 'react';

type BankAccountRow = {
    id: number;
    label?: string | null;
    bank_name?: string | null;
    account_number?: string | null;
    account_number_masked?: string | null;
    account_name?: string | null;
    is_default?: boolean;
    is_verified?: boolean;
};

type WalletRow = {
    wallet_id: number;
    user_id?: number | null;
    user_name?: string | null;
    user_phone?: string | null;
    user_email?: string | null;
    user_type?: string | null;
    available_kobo: number;
    escrow_kobo: number;
    service_fee_reserved_kobo: number;
    currency?: string | null;
    status?: string | null;
    bank_accounts: BankAccountRow[];
};

type TransactionRow = {
    id: number;
    type: string;
    direction: string;
    amount_kobo: number;
    available_after_kobo?: number | null;
    escrow_after_kobo?: number | null;
    reference_type?: string | null;
    reference_id?: number | null;
    idempotency_key?: string | null;
    metadata?: Record<string, unknown> | null;
    created_at?: string | null;
};

type Paginated<T> = {
    data: T[];
    links?: { url: string | null; label: string; active: boolean }[];
    current_page?: number;
    last_page?: number;
};

type Filters = {
    search?: string;
    user_type?: string;
    has_balance?: string;
    has_banks?: string;
};

type Overview = {
    wallet_count: number;
    total_available_kobo: number;
    total_escrow_kobo: number;
    artisans_with_banks: number;
};

const ngnFmt = new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN', maximumFractionDigits: 2 });
const koboToNgn = (kobo: number) => ngnFmt.format(kobo / 100);

function bankSummary(row: WalletRow): string {
    const banks = row.bank_accounts ?? [];
    if (banks.length === 0) {
        return '—';
    }
    const def = banks.find((b) => b.is_default) ?? banks[0];
    const label = def.bank_name ?? 'Bank';
    if (banks.length === 1) {
        return `${label} · ${def.account_number_masked ?? '—'}`;
    }
    return `${label} · ${def.account_number_masked ?? '—'} (+${banks.length - 1})`;
}

function openWalletDrawer(walletId: number, txPage = 1) {
    const params: Record<string, string | number> = { wallet_id: walletId };
    if (txPage > 1) {
        params.tx_page = txPage;
    }
    router.get('/admin/payments/wallets', params, { preserveState: true, preserveScroll: true });
}

function closeWalletDrawer(filters: Filters) {
    router.get('/admin/payments/wallets', filters, { preserveState: true, preserveScroll: true });
}

export default function Wallets({
    wallets,
    filters,
    overview,
    drawer,
    drawer_transactions,
    selected_wallet_id,
}: {
    wallets: Paginated<WalletRow>;
    filters: Filters;
    overview: Overview;
    drawer: WalletRow | null;
    drawer_transactions: Paginated<TransactionRow> | null;
    selected_wallet_id: number | null;
}) {
    const rows = wallets?.data ?? [];
    const txRows = drawer_transactions?.data ?? [];

    const applyFilters = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        const fd = new FormData(e.currentTarget);
        const next: Record<string, string> = {};
        fd.forEach((v, k) => {
            if (typeof v === 'string' && v.trim() !== '') {
                next[k] = v;
            }
        });
        router.get('/admin/payments/wallets', next, { preserveState: true });
    };

    return (
        <AdminLayout title="User wallets">
            <div className="mb-6 flex flex-wrap gap-2">
                <Link
                    href="/admin/payments"
                    prefetch
                    className="rounded-lg border border-neutral-200 bg-white px-3 py-2 text-sm font-semibold text-brand shadow-sm hover:bg-neutral-50"
                >
                    Payment ledger
                </Link>
                <Link
                    href="/admin/payments/payouts"
                    prefetch
                    className="rounded-lg border border-neutral-200 bg-white px-3 py-2 text-sm font-semibold text-brand shadow-sm hover:bg-neutral-50"
                >
                    Payout queue
                </Link>
            </div>

            <div className="mb-8">
                <p className="text-sm font-semibold uppercase tracking-wide text-stone-500">Wallet overview</p>
                <div className="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <StatsCard title="User wallets" value={String(overview.wallet_count)} subtitle="Customers and artisans" />
                    <StatsCard
                        title="Total available"
                        value={koboToNgn(overview.total_available_kobo)}
                        subtitle="Spendable balance across wallets"
                    />
                    <StatsCard
                        title="Total escrow"
                        value={koboToNgn(overview.total_escrow_kobo)}
                        subtitle="Held for active jobs"
                    />
                    <StatsCard
                        title="Artisans with banks"
                        value={String(overview.artisans_with_banks)}
                        subtitle="Wallets linked to payout accounts"
                    />
                </div>
            </div>

            <div className="rounded-xl border border-stone-200 bg-white p-5 shadow-sm">
                <div>
                    <h2 className="text-xl font-semibold text-stone-900">All user wallets</h2>
                    <p className="mt-1 text-base text-stone-500">
                        Balances and linked bank accounts. Click a row to view transaction history.
                    </p>
                </div>

                <form onSubmit={applyFilters} className="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    <input
                        name="search"
                        defaultValue={filters.search ?? ''}
                        placeholder="Search name, phone, email"
                        className="rounded-lg border border-stone-200 px-3 py-2.5 text-base lg:col-span-2"
                    />
                    <select
                        name="user_type"
                        defaultValue={filters.user_type ?? ''}
                        className="rounded-lg border border-stone-200 px-3 py-2.5 text-base"
                    >
                        <option value="">All user types</option>
                        <option value="user">Customer</option>
                        <option value="artisan">Artisan</option>
                    </select>
                    <label className="flex items-center gap-2 rounded-lg border border-stone-200 px-3 py-2.5 text-sm text-stone-700">
                        <input
                            type="checkbox"
                            name="has_balance"
                            value="1"
                            defaultChecked={filters.has_balance === '1'}
                            className="h-4 w-4 rounded border-stone-300 text-brand"
                        />
                        Has balance
                    </label>
                    <label className="flex items-center gap-2 rounded-lg border border-stone-200 px-3 py-2.5 text-sm text-stone-700">
                        <input
                            type="checkbox"
                            name="has_banks"
                            value="1"
                            defaultChecked={filters.has_banks === '1'}
                            className="h-4 w-4 rounded border-stone-300 text-brand"
                        />
                        Has bank accounts
                    </label>
                    <button
                        type="submit"
                        className="rounded-lg bg-brand px-4 py-2.5 text-base font-semibold text-white sm:col-span-2 lg:col-span-1"
                    >
                        Apply
                    </button>
                </form>

                <div className="mt-6 overflow-x-auto">
                    <table className="min-w-full text-left text-sm">
                        <thead className="border-b border-stone-200 text-xs uppercase tracking-wide text-stone-500">
                            <tr>
                                <th className="px-3 py-3">User</th>
                                <th className="px-3 py-3">Type</th>
                                <th className="px-3 py-3">Available</th>
                                <th className="px-3 py-3">Escrow</th>
                                <th className="px-3 py-3">Bank</th>
                                <th className="px-3 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            {rows.length === 0 ? (
                                <tr>
                                    <td colSpan={6} className="px-3 py-8 text-center text-base text-stone-500">
                                        No wallets match your filters.
                                    </td>
                                </tr>
                            ) : (
                                rows.map((row) => (
                                    <tr
                                        key={row.wallet_id}
                                        className={`cursor-pointer border-b border-stone-100 align-top hover:bg-stone-50 ${
                                            selected_wallet_id === row.wallet_id ? 'bg-brand/5' : ''
                                        }`}
                                        onClick={() => openWalletDrawer(row.wallet_id)}
                                    >
                                        <td className="px-3 py-3">
                                            <div className="font-semibold text-stone-900">{row.user_name ?? '—'}</div>
                                            <div className="text-sm text-stone-500">{row.user_phone ?? row.user_email ?? ''}</div>
                                        </td>
                                        <td className="px-3 py-3 capitalize text-stone-800">{row.user_type ?? '—'}</td>
                                        <td className="px-3 py-3 font-semibold text-stone-900">
                                            {koboToNgn(row.available_kobo)}
                                        </td>
                                        <td className="px-3 py-3 text-stone-800">{koboToNgn(row.escrow_kobo)}</td>
                                        <td className="px-3 py-3 text-stone-700">{bankSummary(row)}</td>
                                        <td className="px-3 py-3 capitalize text-stone-700">{row.status ?? '—'}</td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>

                {wallets.links && wallets.links.length > 3 ? (
                    <div className="mt-4 flex flex-wrap gap-1">
                        {wallets.links.map((link, i) =>
                            link.url ? (
                                <Link
                                    key={i}
                                    href={link.url}
                                    preserveScroll
                                    className={`rounded px-3 py-1 text-sm ${
                                        link.active ? 'bg-brand text-white' : 'bg-stone-100 text-stone-700 hover:bg-stone-200'
                                    }`}
                                    dangerouslySetInnerHTML={{ __html: link.label }}
                                />
                            ) : (
                                <span
                                    key={i}
                                    className="rounded px-3 py-1 text-sm text-stone-400"
                                    dangerouslySetInnerHTML={{ __html: link.label }}
                                />
                            ),
                        )}
                    </div>
                ) : null}
            </div>

            <AdminDetailDrawer
                open={drawer != null}
                eyebrow="User wallet"
                title={drawer?.user_name ?? 'Wallet details'}
                onClose={() => closeWalletDrawer(filters)}
                widthClassName="max-w-xl"
            >
                {drawer ? (
                    <>
                        <AdminDetailSection title="User">
                            <p className="font-medium text-neutral-900">{drawer.user_name ?? '—'}</p>
                            <p className="mt-1 text-xs text-neutral-600">{drawer.user_phone ?? drawer.user_email ?? '—'}</p>
                            {drawer.user_id ? (
                                <Link
                                    href={`/admin/users/${drawer.user_id}`}
                                    className="mt-2 inline-block text-xs font-semibold text-brand hover:underline"
                                >
                                    Open user profile →
                                </Link>
                            ) : null}
                        </AdminDetailSection>

                        <AdminDetailSection title="Balances">
                            <div className="space-y-1 text-sm">
                                <p>
                                    <span className="text-neutral-500">Available:</span>{' '}
                                    <span className="font-semibold">{koboToNgn(drawer.available_kobo)}</span>
                                </p>
                                <p>
                                    <span className="text-neutral-500">Escrow:</span>{' '}
                                    <span className="font-semibold">{koboToNgn(drawer.escrow_kobo)}</span>
                                </p>
                                <p>
                                    <span className="text-neutral-500">Service fee reserved:</span>{' '}
                                    <span className="font-semibold">{koboToNgn(drawer.service_fee_reserved_kobo)}</span>
                                </p>
                                <p>
                                    <span className="text-neutral-500">Status:</span>{' '}
                                    <span className="capitalize">{drawer.status ?? '—'}</span>
                                </p>
                            </div>
                        </AdminDetailSection>

                        <AdminDetailSection title="Bank accounts">
                            {drawer.bank_accounts.length === 0 ? (
                                <p className="text-sm text-neutral-600">No linked bank accounts.</p>
                            ) : (
                                <ul className="space-y-3">
                                    {drawer.bank_accounts.map((bank) => (
                                        <li
                                            key={bank.id}
                                            className="rounded-lg border border-neutral-200 bg-white px-3 py-2 text-sm"
                                        >
                                            <p className="font-semibold text-neutral-900">
                                                {bank.bank_name ?? 'Bank'}
                                                {bank.is_default ? (
                                                    <span className="ml-2 rounded bg-brand/10 px-1.5 py-0.5 text-[10px] font-bold uppercase text-brand">
                                                        Default
                                                    </span>
                                                ) : null}
                                                {bank.is_verified ? (
                                                    <span className="ml-1 rounded bg-emerald-100 px-1.5 py-0.5 text-[10px] font-bold uppercase text-emerald-800">
                                                        Verified
                                                    </span>
                                                ) : null}
                                            </p>
                                            <p className="mt-1 text-neutral-700">{bank.account_name ?? '—'}</p>
                                            <p className="text-xs text-neutral-500">{bank.account_number_masked ?? '—'}</p>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </AdminDetailSection>

                        <AdminDetailSection title="Transaction history">
                            {txRows.length === 0 ? (
                                <p className="text-sm text-neutral-600">No transactions yet.</p>
                            ) : (
                                <div className="overflow-x-auto">
                                    <table className="min-w-full text-left text-xs">
                                        <thead>
                                            <tr className="border-b border-neutral-200 text-neutral-500">
                                                <th className="py-2 pr-2">Type</th>
                                                <th className="py-2 pr-2">Dir</th>
                                                <th className="py-2 pr-2">Amount</th>
                                                <th className="py-2">When</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {txRows.map((tx) => (
                                                <tr key={tx.id} className="border-b border-neutral-100">
                                                    <td className="py-2 pr-2 capitalize">{tx.type.replace(/_/g, ' ')}</td>
                                                    <td className="py-2 pr-2 capitalize">{tx.direction}</td>
                                                    <td className="py-2 pr-2 font-semibold">{koboToNgn(tx.amount_kobo)}</td>
                                                    <td className="py-2 whitespace-nowrap">
                                                        {tx.created_at ? new Date(tx.created_at).toLocaleString() : '—'}
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            )}

                            {drawer_transactions?.links && drawer_transactions.links.length > 3 ? (
                                <div className="mt-3 flex flex-wrap gap-1">
                                    {drawer_transactions.links.map((link, i) =>
                                        link.url ? (
                                            <button
                                                key={i}
                                                type="button"
                                                onClick={() => {
                                                    if (!selected_wallet_id || !link.url) {
                                                        return;
                                                    }
                                                    const url = new URL(link.url, window.location.origin);
                                                    const txPage = url.searchParams.get('tx_page') ?? '1';
                                                    openWalletDrawer(selected_wallet_id, Number(txPage));
                                                }}
                                                className={`rounded px-2 py-0.5 text-xs ${
                                                    link.active
                                                        ? 'bg-brand text-white'
                                                        : 'bg-stone-100 text-stone-700 hover:bg-stone-200'
                                                }`}
                                                dangerouslySetInnerHTML={{ __html: link.label }}
                                            />
                                        ) : (
                                            <span
                                                key={i}
                                                className="rounded px-2 py-0.5 text-xs text-stone-400"
                                                dangerouslySetInnerHTML={{ __html: link.label }}
                                            />
                                        ),
                                    )}
                                </div>
                            ) : null}
                        </AdminDetailSection>

                        <AdminDetailSection title="Wallet ID">
                            <AdminDetailJson value={drawer.wallet_id} />
                        </AdminDetailSection>
                    </>
                ) : null}
            </AdminDetailDrawer>
        </AdminLayout>
    );
}
