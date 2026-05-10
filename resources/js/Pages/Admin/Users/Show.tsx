import { Link, router } from '@inertiajs/react';

import AdminLayout from '@/Layouts/AdminLayout';
import { useAdminCan, useAdminCanAny } from '@/hooks/useAdminCan';

type AdminLocationRow = {
    id: number;
    is_default: boolean;
    label?: string | null;
    area?: string | null;
    street_address?: string | null;
    state?: { id?: number; name?: string | null } | null;
    lga?: { id?: number; name?: string | null } | null;
    country?: { id?: number; name?: string | null } | null;
    address_verified?: boolean;
    address_verification_status?: string | null;
    address_verified_at?: string | null;
    address_manual_verified_at?: string | null;
    address_manual_verification_note?: string | null;
};

type KycSlice = {
    nin_status?: string | null;
    nin_verified?: boolean;
    kyc_status?: string | null;
    nin_masked?: string | null;
    nin_admin_verification_detail?: string | null;
};

type ArtisanProfileSlice = {
    id: number;
    profile_status: string;
    tier?: string | null;
    bio?: string | null;
    brand_name?: string | null;
    is_available?: boolean;
    average_rating?: string | null;
    total_jobs?: number | null;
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
    first_name?: string | null;
    middle_name?: string | null;
    last_name?: string | null;
    phone: string | null;
    email: string | null;
    username: string | null;
    user_type: string;
    is_active: boolean;
    is_phone_verified?: boolean;
    created_at: string;
    last_seen_at: string | null;
    avatar: string | null;
    whatsapp_number?: string | null;
    whatsapp_optin?: boolean;
    whatsapp_linked_at?: string | null;
    referral_code?: string | null;
    referral_signup_count?: number;
    artisan_profile?: ArtisanProfileSlice | null;
    locations?: AdminLocationRow[];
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
    const canAddressVerify = useAdminCanAny(['identity.address_verify', 'artisans.verify']);
    const defaultLoc = user.locations?.find((entry) => entry.is_default) ?? user.locations?.[0];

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
                                <dd className="font-mono text-sm">
                                    {user.phone ?? '—'}
                                    {user.is_phone_verified ? <span className="ml-2 text-emerald-700">Verified</span> : null}
                                </dd>
                            </div>
                            <div>
                                <dt className="font-semibold text-neutral-500">Email</dt>
                                <dd className="text-sm">{user.email ?? '—'}</dd>
                            </div>
                            {user.username ? (
                                <div>
                                    <dt className="font-semibold text-neutral-500">Username</dt>
                                    <dd className="text-sm">{user.username}</dd>
                                </div>
                            ) : null}
                            <div>
                                <dt className="font-semibold text-neutral-500">WhatsApp</dt>
                                <dd className="text-sm">
                                    {user.whatsapp_number ?? '—'}
                                    {user.whatsapp_optin ? ' · opt-in' : ''}
                                    {user.whatsapp_linked_at ? ` · linked ${new Date(user.whatsapp_linked_at).toLocaleString()}` : ''}
                                </dd>
                            </div>
                            <div>
                                <dt className="font-semibold text-neutral-500">Referral</dt>
                                <dd className="text-sm">
                                    {user.referral_code ?? '—'} · {user.referral_signup_count ?? 0} signups
                                </dd>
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
                        {user.artisan_profile ? (
                            <div className="mt-4 rounded-lg border border-emerald-100 bg-emerald-50/50 p-4 text-xs">
                                <div className="font-semibold text-emerald-950">Artisan profile</div>
                                <p className="mt-2 text-neutral-700">
                                    Status: <strong className="uppercase">{user.artisan_profile.profile_status.replace(/_/g, ' ')}</strong>
                                    {user.artisan_profile.tier ? ` · ${user.artisan_profile.tier}` : ''}
                                </p>
                                {user.artisan_profile.brand_name ? <p className="mt-1">Brand: {user.artisan_profile.brand_name}</p> : null}
                                <Link href={`/admin/artisans/${user.artisan_profile.id}`} className="mt-2 inline-block font-semibold text-brand hover:underline">
                                    Open artisan record →
                                </Link>
                                <Link href="/admin/verification" className="mt-2 block font-semibold text-brand hover:underline">
                                    Verification queue →
                                </Link>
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
                        <h2 className="text-lg font-semibold tracking-tight">Saved addresses</h2>
                        {canAddressVerify ? (
                            <p className="mt-2 text-xs text-neutral-600">
                                Manual verification queue:{' '}
                                <Link href="/admin/verification/addresses" className="font-semibold text-brand underline">
                                    Open address verification
                                </Link>
                            </p>
                        ) : null}
                        <ul className="mt-4 space-y-4 divide-y divide-neutral-100">
                            {!user.locations?.length ? <li className="py-2 text-sm text-neutral-600">No saved locations.</li> : null}
                            {user.locations?.map((loc) => (
                                <li key={loc.id} className="pt-4 text-sm">
                                    <div className="flex flex-wrap items-center gap-2">
                                        <span className="font-semibold text-neutral-900">
                                            {loc.label || `Location #${loc.id}`}
                                        </span>
                                        {loc.is_default ? (
                                            <span className="rounded-full bg-neutral-100 px-2 py-0.5 text-[10px] font-bold uppercase text-neutral-700">
                                                Default
                                            </span>
                                        ) : null}
                                        <span
                                            className={`rounded-full px-2 py-0.5 text-[10px] font-bold uppercase ${loc.address_verified ? 'bg-emerald-100 text-emerald-900' : 'bg-amber-100 text-amber-950'}`}
                                        >
                                            {loc.address_verification_status ?? '—'}
                                        </span>
                                    </div>
                                    <p className="mt-1 text-xs text-neutral-600">
                                        {[loc.country?.name, loc.state?.name, loc.lga?.name].filter(Boolean).join(' → ')}
                                    </p>
                                    <p className="mt-1 text-xs text-neutral-700">
                                        {[loc.area, loc.street_address].filter(Boolean).join(' · ') || '—'}
                                    </p>
                                    {loc.address_manual_verification_note ? (
                                        <p className="mt-2 rounded bg-neutral-50 p-2 text-xs text-neutral-600">
                                            Admin note: {loc.address_manual_verification_note}
                                        </p>
                                    ) : null}
                                </li>
                            ))}
                        </ul>
                    </div>

                    {user.kyc ? (
                        <div className="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm">
                            <h2 className="text-lg font-semibold tracking-tight">KYC / NIN</h2>
                            <dl className="mt-4 space-y-2 text-sm text-neutral-700">
                                <div>
                                    <dt className="text-xs font-semibold uppercase text-neutral-500">KYC status</dt>
                                    <dd>{user.kyc.kyc_status ?? '—'}</dd>
                                </div>
                                <div>
                                    <dt className="text-xs font-semibold uppercase text-neutral-500">NIN (masked)</dt>
                                    <dd className="font-mono">{user.kyc.nin_masked ?? '—'}</dd>
                                </div>
                                <div>
                                    <dt className="text-xs font-semibold uppercase text-neutral-500">NIN workflow</dt>
                                    <dd>
                                        {user.kyc.nin_status ?? '—'} {user.kyc.nin_verified ? '· verified flag' : ''}
                                    </dd>
                                </div>
                                {user.kyc.nin_admin_verification_detail ? (
                                    <div className="rounded-lg bg-neutral-50 p-3 text-xs">
                                        <div className="font-semibold text-neutral-800">Admin verification detail</div>
                                        <p className="mt-1 whitespace-pre-wrap text-neutral-700">{user.kyc.nin_admin_verification_detail}</p>
                                    </div>
                                ) : null}
                            </dl>
                        </div>
                    ) : null}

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
                                            {job.agreed_price ? <p className="text-xs text-neutral-800">Agreed ₦{String(job.agreed_price)}</p> : null}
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
