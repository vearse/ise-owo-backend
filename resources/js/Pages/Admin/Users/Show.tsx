import { Link, router } from '@inertiajs/react';

import AdminLayout from '@/Layouts/AdminLayout';
import { useAdminCan } from '@/hooks/useAdminCan';

type LocationSlice = {
    is_default?: boolean;
    street_address?: string | null;
    area?: string | null;
    state?: { name?: string | null };
    lga?: { name?: string | null };
    country?: { name?: string | null };
};

type KycSlice = {
    nin_status?: string | null;
    nin_verified?: boolean;
    kyc_status?: string | null;
};

type BookingRow = {
    id: number;
    title?: string | null;
    status?: string | { value?: string } | null;
    agreed_price?: string | number | null;
    artisan?: { name?: string | null };
    service?: { name?: string | null };
    created_at?: string | null;
};

type DetailUser = {
    id: number;
    name: string;
    phone: string | null;
    email: string | null;
    username: string | null;
    user_type: string;
    is_active: boolean;
    created_at: string;
    last_seen_at: string | null;
    avatar: string | null;
    artisan_profile?: { id: number; profile_status?: string };
    locations?: LocationSlice[];
    kyc?: KycSlice | null;
};

function statusLabel(status: BookingRow['status']): string {
    if (status && typeof status === 'object' && 'value' in status) {
        return String((status as { value?: string }).value ?? '');
    }
    return String(status ?? '');
}

export default function Show({ user, bookings }: { user: DetailUser; bookings: BookingRow[] }) {
    const canSuspend = useAdminCan('users.suspend');
    const defaultLoc =
        user.locations?.find((entry) => entry.is_default) ?? user.locations?.[0];

    return (
        <AdminLayout title={user.name}>
            <div className="mx-auto grid max-w-6xl gap-6 lg:grid-cols-[minmax(0,340px)_1fr]">
                <aside className="space-y-4">
                    <div className="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm">
                        <div className="flex items-start gap-4">
                            <div className="flex h-14 w-14 items-center justify-center rounded-xl bg-neutral-100 text-xs font-semibold uppercase text-neutral-700">
                                {user.avatar ? <img alt="" src={user.avatar} className="h-14 w-14 rounded-xl object-cover" /> : user.name.slice(0, 2)}
                            </div>
                            <div className="min-w-0">
                                <p className="truncate text-lg font-semibold">{user.name}</p>
                                <span className="inline-flex rounded-full bg-neutral-100 px-2 py-0.5 text-[10px] font-semibold uppercase text-neutral-800">
                                    {user.user_type.replace('_', ' ')}
                                </span>
                            </div>
                        </div>
                        <dl className="mt-6 space-y-3 text-xs text-neutral-700">
                            <div>
                                <dt className="font-semibold text-neutral-500">Phone</dt>
                                <dd className="font-mono text-sm">{user.phone ?? '—'}</dd>
                            </div>
                            <div>
                                <dt className="font-semibold text-neutral-500">Email</dt>
                                <dd className="text-sm">{user.email ?? '—'}</dd>
                            </div>
                            <div>
                                <dt className="font-semibold text-neutral-500">Joined</dt>
                                <dd className="text-sm">{new Date(user.created_at).toLocaleString()}</dd>
                            </div>
                            <div>
                                <dt className="font-semibold text-neutral-500">Last seen</dt>
                                <dd className="text-sm">{user.last_seen_at ? new Date(user.last_seen_at).toLocaleString() : '—'}</dd>
                            </div>
                        </dl>
                        <div className="mt-6 border-t border-neutral-100 pt-4">
                            <p className="text-[11px] font-semibold uppercase tracking-wide text-neutral-500">Default address</p>
                            <p className="mt-2 text-sm text-neutral-700">
                                {defaultLoc?.country?.name ?? 'Nigeria'}
                                {' → '}
                                {defaultLoc?.state?.name ?? '—'}
                                {' → '}
                                {defaultLoc?.lga?.name ?? '—'}
                            </p>
                            <p className="mt-2 text-xs text-neutral-600">
                                {defaultLoc?.area ?? ''}
                                {defaultLoc?.street_address ? ` · ${defaultLoc.street_address}` : ''}
                            </p>
                        </div>
                        {user.kyc ? (
                            <div className="mt-4 rounded-lg bg-neutral-50 p-4 text-xs text-neutral-700">
                                <div className="font-semibold text-neutral-900">Identity</div>
                                <div className="mt-2 space-y-1">
                                    <div>
                                        KYC status: <span className="font-semibold">{user.kyc.kyc_status ?? '—'}</span>
                                    </div>
                                    <div>
                                        NIN: <span className="font-semibold">{user.kyc.nin_status ?? '—'}</span>{' '}
                                        {user.kyc.nin_verified ? '(verified)' : ''}
                                    </div>
                                </div>
                            </div>
                        ) : null}
                        <div className="mt-6 flex gap-3">
                            {canSuspend && user.is_active ? (
                                <button
                                    type="button"
                                    className="flex-1 rounded-lg border border-red-200 px-4 py-2 text-sm font-semibold text-red-800 hover:bg-red-50"
                                    onClick={() => {
                                        if (window.confirm(`Suspend ${user.name}?`)) {
                                            router.patch(`/admin/users/${user.id}/suspend`, {}, { preserveScroll: true });
                                        }
                                    }}
                                >
                                    Suspend
                                </button>
                            ) : null}
                            {canSuspend && !user.is_active ? (
                                <button
                                    type="button"
                                    className="flex-1 rounded-lg border border-emerald-200 px-4 py-2 text-sm font-semibold text-emerald-800 hover:bg-emerald-50"
                                    onClick={() => router.patch(`/admin/users/${user.id}/reinstate`, {}, { preserveScroll: true })}
                                >
                                    Reinstate
                                </button>
                            ) : null}
                        </div>
                    </div>
                </aside>
                <section className="space-y-4">
                    <div className="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm">
                        <div className="flex items-center justify-between gap-3">
                            <h2 className="text-lg font-semibold tracking-tight">Bookings</h2>
                            <Link href="/admin/users" className="text-sm font-semibold text-brand underline-offset-4 hover:underline">
                                Back to list
                            </Link>
                        </div>
                        <ul className="mt-4 divide-y divide-neutral-100">
                            {!bookings.length ? <li className="py-4 text-sm text-neutral-600">No bookings yet.</li> : null}
                            {bookings.map((job) => (
                                <li key={job.id} className="py-4">
                                    <div className="flex flex-col gap-2 sm:flex-row sm:justify-between">
                                        <div>
                                            <p className="font-semibold text-neutral-900">{job.title ?? `Job #${job.id}`}</p>
                                            <p className="text-xs text-neutral-600">{job.service?.name ?? 'Service'}</p>
                                            <p className="text-xs text-neutral-600">Artisan: {job.artisan?.name ?? '—'}</p>
                                        </div>
                                        <div className="sm:text-right">
                                            <p className="text-xs font-semibold uppercase text-neutral-500">{statusLabel(job.status)}</p>
                                            <p className="text-xs text-neutral-600">{job.created_at ? new Date(job.created_at).toLocaleString() : ''}</p>
                                            {job.agreed_price ? (
                                                <p className="text-xs text-neutral-800">Agreed ₦{String(job.agreed_price)}</p>
                                            ) : null}
                                        </div>
                                    </div>
                                </li>
                            ))}
                        </ul>
                    </div>
                    <PlaceholderActivity />
                </section>
            </div>
        </AdminLayout>
    );
}

function PlaceholderActivity() {
    return (
        <div className="rounded-xl border border-dashed border-neutral-300 bg-white p-6 text-sm text-neutral-600 shadow-sm">
            <h3 className="text-base font-semibold text-neutral-900">Activity</h3>
            <p className="mt-2">OTP / audit timeline hook-up can land here alongside Spatie activity queries.</p>
        </div>
    );
}
