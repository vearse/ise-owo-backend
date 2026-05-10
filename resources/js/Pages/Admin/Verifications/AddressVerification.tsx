import { Link, router } from '@inertiajs/react';
import { useState } from 'react';

import AdminLayout from '@/Layouts/AdminLayout';
import StatusBadge from '@/components/admin/StatusBadge';

type LaravelPaginator<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    per_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

type LocationRow = {
    id: number;
    user_id: number;
    user_name: string;
    user_phone: string | null | undefined;
    user_email: string | null | undefined;
    user_type: string | null | undefined;
    label: string | null;
    street_address: string | null;
    area: string | null;
    state_name: string | null | undefined;
    lga_name: string | null | undefined;
    country_name: string | null | undefined;
    address_verification_status: string;
    address_verified: boolean;
    reference_id: string | null;
    updated_at: string | null;
};

export default function AddressVerification({
    locationsPaginator,
}: {
    locationsPaginator: LaravelPaginator<LocationRow>;
    filters: { per_page: number };
}) {
    const [notes, setNotes] = useState<Record<number, string>>({});
    const [busyId, setBusyId] = useState<number | null>(null);

    const verify = (row: LocationRow) => {
        const note = (notes[row.id] ?? '').trim();
        if (!note) {
            return;
        }
        setBusyId(row.id);
        router.patch(
            `/admin/verification/addresses/${row.id}/verify`,
            { note },
            {
                preserveScroll: true,
                onFinish: () => setBusyId(null),
            }
        );
    };

    return (
        <AdminLayout title="Address verification">
            <div className="mb-6">
                <Link href="/admin/verification" className="text-sm font-semibold text-brand underline">
                    ← Artisan verification
                </Link>
                <h1 className="mt-2 text-2xl font-bold text-neutral-900">Address verification</h1>
                <p className="mt-1 text-sm text-neutral-600">
                    All saved user locations where <strong className="font-semibold">address verified</strong> is still false.
                    Mark verified after review; a note is required for the audit trail.
                </p>
            </div>

            <div className="overflow-auto rounded-xl border border-neutral-200 bg-white shadow-sm">
                <table className="min-w-full divide-y text-sm">
                    <thead className="bg-neutral-50 text-left text-[11px] font-semibold uppercase tracking-wide text-neutral-600">
                        <tr>
                            <th className="px-4 py-3">User</th>
                            <th className="px-4 py-3">Location</th>
                            <th className="px-4 py-3">Status</th>
                            <th className="px-4 py-3 min-w-[220px]">Admin note &amp; action</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {locationsPaginator.data.length === 0 ? (
                            <tr>
                                <td colSpan={4} className="px-4 py-10 text-center text-neutral-500">
                                    No unverified addresses — all saved locations are verified.
                                </td>
                            </tr>
                        ) : (
                            locationsPaginator.data.map((row) => (
                                <tr key={row.id} className="align-top hover:bg-neutral-50/60">
                                    <td className="px-4 py-3">
                                        <Link
                                            href={`/admin/users/${row.user_id}`}
                                            className="font-semibold text-brand hover:underline"
                                        >
                                            {row.user_name}
                                        </Link>
                                        <div className="mt-1 text-xs text-neutral-600">
                                            {row.user_type ? <span className="uppercase">{row.user_type}</span> : null}
                                            {row.user_phone ? <div>{row.user_phone}</div> : null}
                                            {row.user_email ? <div className="truncate max-w-[200px]">{row.user_email}</div> : null}
                                        </div>
                                    </td>
                                    <td className="px-4 py-3 text-xs text-neutral-700">
                                        {[row.label, row.street_address, row.area].filter(Boolean).join(' · ') || '—'}
                                        <div className="mt-1 text-neutral-500">
                                            {[row.lga_name, row.state_name, row.country_name].filter(Boolean).join(', ') || null}
                                        </div>
                                        {row.reference_id ? (
                                            <div className="mt-1 font-mono text-[10px] text-neutral-400">Ref: {row.reference_id}</div>
                                        ) : null}
                                    </td>
                                    <td className="px-4 py-3">
                                        <StatusBadge raw={row.address_verification_status} />
                                        <div className="mt-1 text-[11px] text-neutral-500">
                                            Updated {row.updated_at ? new Date(row.updated_at).toLocaleString() : '—'}
                                        </div>
                                    </td>
                                    <td className="px-4 py-3">
                                        <textarea
                                            className="mb-2 w-full rounded-lg border border-neutral-300 px-2 py-1.5 text-xs"
                                            rows={3}
                                            placeholder="Required note (audit)"
                                            value={notes[row.id] ?? ''}
                                            onChange={(e) => setNotes((prev) => ({ ...prev, [row.id]: e.target.value }))}
                                        />
                                        <button
                                            type="button"
                                            disabled={busyId === row.id || !(notes[row.id] ?? '').trim()}
                                            className="rounded-lg bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white disabled:opacity-50"
                                            onClick={() => verify(row)}
                                        >
                                            {busyId === row.id ? 'Saving…' : 'Mark verified'}
                                        </button>
                                    </td>
                                </tr>
                            ))
                        )}
                    </tbody>
                </table>
            </div>

            <div className="mt-4 flex items-center justify-between text-sm text-neutral-600">
                <span>
                    Page {locationsPaginator.current_page} of {locationsPaginator.last_page} ({locationsPaginator.total} total)
                </span>
                <div className="flex gap-2">
                    {locationsPaginator.prev_page_url ? (
                        <Link href={locationsPaginator.prev_page_url} className="rounded-lg border px-3 py-1 font-semibold hover:bg-neutral-50">
                            Previous
                        </Link>
                    ) : null}
                    {locationsPaginator.next_page_url ? (
                        <Link href={locationsPaginator.next_page_url} className="rounded-lg border px-3 py-1 font-semibold hover:bg-neutral-50">
                            Next
                        </Link>
                    ) : null}
                </div>
            </div>
        </AdminLayout>
    );
}
