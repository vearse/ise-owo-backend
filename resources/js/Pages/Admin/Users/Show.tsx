import { Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

import AdminLayout from '@/Layouts/AdminLayout';
import { useAdminCan, useAdminCanAny, useIsSuperRole } from '@/hooks/useAdminCan';

function normalizeKycToken(value: string | null | undefined): string {
    return String(value ?? '')
        .trim()
        .toLowerCase();
}

type AdminLocationRow = {
    id: number;
    is_default: boolean;
    label?: string | null;
    area?: string | null;
    street_address?: string | null;
    state?: { id?: number; name?: string | null } | null;
    lga?: { id?: number; name?: string | null } | null;
    country?: { id?: number; name?: string | null } | null;
    latitude?: string | null;
    longitude?: string | null;
    place_id?: string | null;
    map_provider?: string | null;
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
    nin_verified_at?: string | null;
    kyc_approved_at?: string | null;
    kyc_rejection_reason?: string | null;
    nin_first_name?: string | null;
    nin_last_name?: string | null;
    nin_date_of_birth?: string | null;
    nin_age?: number | null;
    nin_failure_reason?: string | null;
    nin_photo_url?: string | null;
    face_verified?: boolean;
    alt_id_type?: string | null;
    alt_id_verified?: boolean;
    alt_id_masked?: string | null;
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

type PlanRow = {
    id: number;
    title: string;
    status: string;
    remind_at: string | null;
};

type BookingRow = {
    id: number;
    uuid?: string;
    title?: string | null;
    status?: string | { value?: string } | null;
    agreed_price?: string | number | null;
    artisan?: { name?: string | null };
    service?: { name?: string | null };
    created_at?: string | null;
};

type AdminActivityRow = {
    id: number;
    description: string | null;
    created_at: string | null;
    causer_label: string | null;
    properties: Record<string, unknown>;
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
    referred_by?: { id: number; name: string } | null;
    code_of_conduct_publish_accepted_at?: string | null;
    code_of_conduct_artisan_accepted_at?: string | null;
    pin_set?: boolean;
    require_pin_for_sensitive_actions?: boolean;
    artisan_profile?: ArtisanProfileSlice | null;
    locations?: AdminLocationRow[];
    kyc?: KycSlice | null;
    kyc_awaits_admin_approval?: boolean;
    plans?: PlanRow[];
};

function statusLabel(status: BookingRow['status']): string {
    if (status && typeof status === 'object' && 'value' in status) {
        return String((status as { value?: string }).value ?? '');
    }
    return String(status ?? '');
}

function kycStatusLabel(status: string | null | undefined, awaitsAdminApproval: boolean): string {
    const norm = normalizeKycToken(status);
    if (norm === 'approved') return 'Approved';
    if (awaitsAdminApproval) return 'Under review';
    if (norm === 'pending') return 'Under review';
    return status?.replace(/_/g, ' ') ?? '—';
}

export default function Show({
    user,
    bookings,
    adminActivities,
}: {
    user: DetailUser;
    bookings: BookingRow[];
    adminActivities?: AdminActivityRow[];
}) {
    const canSuspend = useAdminCan('users.suspend');
    const canAddressVerify = useAdminCanAny(['identity.address_verify', 'artisans.verify']);
    const canApproveKyc = useAdminCanAny(['users.kyc_approve', 'artisans.verify']);
    const canJobs = useAdminCan('jobs.view');
    const isSuperAdmin = useIsSuperRole();
    const [kycModalOpen, setKycModalOpen] = useState(false);
    const approveKycForm = useForm({ note: '' });
    const kycAwaitingApproval = Boolean(user.kyc && user.kyc_awaits_admin_approval);

    const submitApproveKyc = () => {
        approveKycForm.patch(`/admin/users/${user.id}/kyc/approve`, {
            preserveScroll: true,
            onSuccess: () => {
                setKycModalOpen(false);
                approveKycForm.reset();
            },
        });
    };

    return (
        <AdminLayout title={user.name}>
            <div className="mx-auto max-w-6xl space-y-6">
                <div className="grid gap-6 lg:grid-cols-[minmax(0,320px)_1fr]">
                    <aside className="space-y-4">
                        <div className="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm">
                            <div className="flex items-start gap-4">
                                <div className="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-neutral-100 text-xs font-semibold uppercase text-neutral-700">
                                    {user.avatar ? (
                                        <img alt="" src={user.avatar} className="h-full w-full object-cover" />
                                    ) : (
                                        user.name.slice(0, 2)
                                    )}
                                </div>
                                <div className="min-w-0">
                                    <p className="truncate text-lg font-semibold text-neutral-900">{user.name}</p>
                                    <div className="mt-2 flex flex-wrap gap-2">
                                        <span className="inline-flex rounded-full bg-neutral-100 px-2 py-0.5 text-[10px] font-semibold uppercase text-neutral-800">
                                            {user.user_type.replace('_', ' ')}
                                        </span>
                                        <span
                                            className={`inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase ${
                                                user.is_active ? 'bg-emerald-100 text-emerald-900' : 'bg-red-100 text-red-900'
                                            }`}
                                        >
                                            {user.is_active ? 'Active' : 'Suspended'}
                                        </span>
                                    </div>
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
                                {(user.first_name || user.last_name) && (
                                    <div>
                                        <dt className="font-semibold text-neutral-500">Structured name</dt>
                                        <dd className="text-sm">
                                            {[user.first_name, user.middle_name, user.last_name].filter(Boolean).join(' ') || '—'}
                                        </dd>
                                    </div>
                                )}
                                <div>
                                    <dt className="font-semibold text-neutral-500">WhatsApp</dt>
                                    <dd className="text-sm">
                                        {user.whatsapp_number ?? '—'}
                                        {user.whatsapp_optin ? ' · opt-in' : ''}
                                        {user.whatsapp_linked_at
                                            ? ` · linked ${new Date(user.whatsapp_linked_at).toLocaleString()}`
                                            : ''}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="font-semibold text-neutral-500">Referral</dt>
                                    <dd className="text-sm">
                                        Code: {user.referral_code ?? '—'} · {user.referral_signup_count ?? 0} signups
                                        {user.referred_by ? (
                                            <>
                                                {' '}
                                                · Referred by{' '}
                                                <Link href={`/admin/users/${user.referred_by.id}`} className="font-semibold text-brand underline">
                                                    {user.referred_by.name}
                                                </Link>
                                            </>
                                        ) : null}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="font-semibold text-neutral-500">Joined</dt>
                                    <dd className="text-sm">{new Date(user.created_at).toLocaleString()}</dd>
                                </div>
                                <div>
                                    <dt className="font-semibold text-neutral-500">Last used</dt>
                                    <dd className="text-sm">
                                        {user.last_seen_at ? new Date(user.last_seen_at).toLocaleString() : '—'}
                                    </dd>
                                </div>
                            </dl>
                            {user.artisan_profile ? (
                                <div className="mt-4 rounded-lg border border-emerald-100 bg-emerald-50/50 p-4 text-xs">
                                    <div className="font-semibold text-emerald-950">Artisan profile</div>
                                    <p className="mt-2 text-neutral-700">
                                        Status:{' '}
                                        <strong className="uppercase">{user.artisan_profile.profile_status.replace(/_/g, ' ')}</strong>
                                        {user.artisan_profile.tier ? ` · ${user.artisan_profile.tier}` : ''}
                                    </p>
                                    {user.artisan_profile.brand_name ? <p className="mt-1">Brand: {user.artisan_profile.brand_name}</p> : null}
                                    <Link
                                        href={`/admin/artisans/${user.artisan_profile.id}`}
                                        className="mt-2 inline-block font-semibold text-brand hover:underline"
                                    >
                                        Open artisan record →
                                    </Link>
                                    <Link href="/admin/verification" className="mt-2 block font-semibold text-brand hover:underline">
                                        Verification queue →
                                    </Link>
                                </div>
                            ) : null}
                            <div className="mt-6 flex flex-col gap-2 sm:flex-row sm:gap-3">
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

                    <div className="space-y-4">
                        {user.kyc ? (
                            <div className="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm">
                                <div className="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <h2 className="text-lg font-semibold tracking-tight text-neutral-900">KYC / identity</h2>
                                        <p className="mt-1 text-xs text-neutral-500">
                                            To approve: open this user from <strong>Users</strong>, then use the button here when overall KYC or NIN workflow is
                                            waiting on the team.
                                        </p>
                                    </div>
                                    {kycAwaitingApproval ? (
                                        canApproveKyc ? (
                                            <button
                                                type="button"
                                                className="rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-dark"
                                                onClick={() => setKycModalOpen(true)}
                                            >
                                                Approve KYC
                                            </button>
                                        ) : (
                                            <button
                                                type="button"
                                                disabled
                                                title="Requires users.kyc_approve or artisans.verify"
                                                className="cursor-not-allowed rounded-lg border border-neutral-300 bg-neutral-100 px-4 py-2 text-sm font-semibold text-neutral-500"
                                            >
                                                Approve KYC
                                            </button>
                                        )
                                    ) : null}
                                </div>
                                {kycAwaitingApproval && !canApproveKyc ? (
                                    <p className="mt-2 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-950">
                                        This user&apos;s KYC is <strong>pending review</strong>. Approve actions need{' '}
                                        <span className="font-mono">users.kyc_approve</span> or{' '}
                                        <span className="font-mono">artisans.verify</span> (e.g. verification admin).
                                    </p>
                                ) : null}
                                <p className="mt-1 text-xs text-neutral-600">
                                    Overall KYC:{' '}
                                    <span className="font-semibold capitalize text-neutral-800">
                                        {kycStatusLabel(user.kyc.kyc_status, kycAwaitingApproval)}
                                    </span>
                                    {user.kyc.kyc_approved_at
                                        ? ` · approved ${new Date(user.kyc.kyc_approved_at).toLocaleString()}`
                                        : ''}
                                </p>
                                <dl className="mt-4 grid gap-3 text-sm text-neutral-800 sm:grid-cols-2">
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
                                    <div>
                                        <dt className="text-xs font-semibold uppercase text-neutral-500">NIN verified at</dt>
                                        <dd>{user.kyc.nin_verified_at ? new Date(user.kyc.nin_verified_at).toLocaleString() : '—'}</dd>
                                    </div>
                                    <div>
                                        <dt className="text-xs font-semibold uppercase text-neutral-500">Face verified</dt>
                                        <dd>{user.kyc.face_verified ? 'Yes' : 'No'}</dd>
                                    </div>
                                    <div>
                                        <dt className="text-xs font-semibold uppercase text-neutral-500">Alt ID</dt>
                                        <dd>
                                            {user.kyc.alt_id_type ?? '—'} · {user.kyc.alt_id_verified ? 'verified' : 'not verified'}
                                            {user.kyc.alt_id_masked ? ` · ${user.kyc.alt_id_masked}` : ''}
                                        </dd>
                                    </div>
                                    <div className="sm:col-span-2">
                                        <dt className="text-xs font-semibold uppercase text-neutral-500">Name on ID (NIN)</dt>
                                        <dd>
                                            {[user.kyc.nin_first_name, user.kyc.nin_last_name].filter(Boolean).join(' ') || '—'}
                                            {isSuperAdmin && user.kyc.nin_date_of_birth
                                                ? ` · DOB ${user.kyc.nin_date_of_birth}`
                                                : user.kyc.nin_age != null
                                                  ? ` · Age ${user.kyc.nin_age}`
                                                  : ''}
                                        </dd>
                                    </div>
                                    {user.kyc.nin_failure_reason ? (
                                        <div className="sm:col-span-2">
                                            <dt className="text-xs font-semibold uppercase text-neutral-500">NIN failure reason</dt>
                                            <dd className="text-red-800">{user.kyc.nin_failure_reason}</dd>
                                        </div>
                                    ) : null}
                                    {user.kyc.kyc_rejection_reason ? (
                                        <div className="sm:col-span-2">
                                            <dt className="text-xs font-semibold uppercase text-neutral-500">KYC rejection reason</dt>
                                            <dd className="text-amber-900">{user.kyc.kyc_rejection_reason}</dd>
                                        </div>
                                    ) : null}
                                </dl>
                                {user.kyc.nin_photo_url ? (
                                    <div className="mt-4">
                                        <p className="text-xs font-semibold uppercase text-neutral-500">NIN photo</p>
                                        <img
                                            src={user.kyc.nin_photo_url}
                                            alt=""
                                            className="mt-2 max-h-48 rounded-lg border border-neutral-200 object-contain"
                                        />
                                    </div>
                                ) : null}
                                {user.kyc.nin_admin_verification_detail ? (
                                    <div className="mt-4 rounded-lg bg-neutral-50 p-3 text-xs">
                                        <div className="font-semibold text-neutral-800">Admin verification detail (NIN override)</div>
                                        <p className="mt-1 whitespace-pre-wrap text-neutral-700">{user.kyc.nin_admin_verification_detail}</p>
                                    </div>
                                ) : null}
                            </div>
                        ) : (
                            <div className="rounded-xl border border-dashed border-neutral-300 bg-white p-6 text-sm text-neutral-600 shadow-sm">
                                No KYC record for this user.
                            </div>
                        )}

                        <div className="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm">
                            <h2 className="text-lg font-semibold tracking-tight text-neutral-900">Saved addresses</h2>
                            {canAddressVerify ? (
                                <p className="mt-2 text-xs text-neutral-600">
                                    Manual verification queue:{' '}
                                    <Link href="/admin/verification/addresses" className="font-semibold text-brand underline">
                                        Open address verification
                                    </Link>
                                </p>
                            ) : null}
                            <ul className="mt-4 space-y-4 divide-y divide-neutral-100">
                                {!user.locations?.length ? (
                                    <li className="py-2 text-sm text-neutral-600">No saved locations.</li>
                                ) : null}
                                {user.locations?.map((loc) => (
                                    <li key={loc.id} className="pt-4 text-sm first:pt-2">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <span className="font-semibold text-neutral-900">{loc.label || `Location #${loc.id}`}</span>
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
                                        {loc.latitude || loc.longitude ? (
                                            <p className="mt-1 font-mono text-[11px] text-neutral-500">
                                                {loc.latitude ?? '—'}, {loc.longitude ?? '—'}
                                                {loc.map_provider ? ` · ${loc.map_provider}` : ''}
                                                {loc.place_id ? ` · ${loc.place_id}` : ''}
                                            </p>
                                        ) : null}
                                        {loc.address_manual_verification_note ? (
                                            <p className="mt-2 rounded bg-neutral-50 p-2 text-xs text-neutral-600">
                                                Admin note: {loc.address_manual_verification_note}
                                            </p>
                                        ) : null}
                                    </li>
                                ))}
                            </ul>
                        </div>

                        <div className="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm">
                            <h2 className="text-lg font-semibold tracking-tight text-neutral-900">Compliance &amp; security</h2>
                            <dl className="mt-4 space-y-2 text-sm text-neutral-800">
                                <div>
                                    <dt className="text-xs font-semibold uppercase text-neutral-500">Code of conduct (customer path)</dt>
                                    <dd>
                                        {user.code_of_conduct_publish_accepted_at
                                            ? new Date(user.code_of_conduct_publish_accepted_at).toLocaleString()
                                            : '—'}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-xs font-semibold uppercase text-neutral-500">Code of conduct (artisan path)</dt>
                                    <dd>
                                        {user.code_of_conduct_artisan_accepted_at
                                            ? new Date(user.code_of_conduct_artisan_accepted_at).toLocaleString()
                                            : '—'}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-xs font-semibold uppercase text-neutral-500">PIN</dt>
                                    <dd>
                                        {user.pin_set ? 'Set' : 'Not set'}
                                        {user.require_pin_for_sensitive_actions ? ' · required for sensitive actions' : ''}
                                    </dd>
                                </div>
                            </dl>
                        </div>

                        <div className="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm">
                            <h2 className="text-lg font-semibold tracking-tight text-neutral-900">In-app plans &amp; reminders</h2>
                            <p className="mt-1 text-xs text-neutral-500">User-scheduled reminders in the app — not billing.</p>
                            {!user.plans?.length ? (
                                <p className="mt-4 text-sm text-neutral-600">No plans recorded.</p>
                            ) : (
                                <ul className="mt-4 divide-y divide-neutral-100">
                                    {user.plans.map((plan) => (
                                        <li key={plan.id} className="flex flex-wrap items-start justify-between gap-2 py-3 first:pt-0">
                                            <div>
                                                <p className="font-medium text-neutral-900">{plan.title}</p>
                                                <p className="text-xs text-neutral-600">
                                                    Remind at: {plan.remind_at ? new Date(plan.remind_at).toLocaleString() : '—'}
                                                </p>
                                            </div>
                                            <span className="rounded-full bg-neutral-100 px-2 py-0.5 text-[10px] font-semibold uppercase text-neutral-800">
                                                {plan.status}
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </div>

                        <div className="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm">
                            <div className="flex flex-wrap items-center justify-between gap-3">
                                <h2 className="text-lg font-semibold tracking-tight text-neutral-900">Bookings</h2>
                                <div className="flex flex-wrap items-center gap-3">
                                    {canJobs ? (
                                        <Link
                                            href={`/admin/users/${user.id}/jobs`}
                                            prefetch
                                            className="text-sm font-semibold text-brand underline-offset-4 hover:underline"
                                        >
                                            View all jobs
                                        </Link>
                                    ) : null}
                                    <Link href="/admin/users" className="text-sm font-semibold text-brand underline-offset-4 hover:underline">
                                        Back to list
                                    </Link>
                                </div>
                            </div>
                            <ul className="mt-4 divide-y divide-neutral-100">
                                {!bookings.length ? <li className="py-4 text-sm text-neutral-600">No bookings yet.</li> : null}
                                {bookings.map((job) => (
                                    <li key={job.id} className="py-4">
                                        <div className="flex flex-col gap-2 sm:flex-row sm:justify-between">
                                            <div>
                                                <Link
                                                    href={`/admin/jobs/${job.id}`}
                                                    className="font-semibold text-brand hover:underline"
                                                >
                                                    {job.title ?? `Job #${job.id}`}
                                                </Link>
                                                <p className="text-xs text-neutral-600">{job.service?.name ?? 'Service'}</p>
                                                <p className="text-xs text-neutral-600">Artisan: {job.artisan?.name ?? '—'}</p>
                                                {job.uuid ? (
                                                    <p className="mt-1 font-mono text-[10px] text-neutral-400">{job.uuid}</p>
                                                ) : null}
                                            </div>
                                            <div className="sm:text-right">
                                                <p className="text-xs font-semibold uppercase text-neutral-500">{statusLabel(job.status)}</p>
                                                <p className="text-xs text-neutral-600">
                                                    {job.created_at ? new Date(job.created_at).toLocaleString() : ''}
                                                </p>
                                                {job.agreed_price ? (
                                                    <p className="text-xs text-neutral-800">Agreed ₦{String(job.agreed_price)}</p>
                                                ) : null}
                                            </div>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        </div>

                        {adminActivities?.length ? (
                            <div className="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm">
                                <h2 className="text-lg font-semibold tracking-tight text-neutral-900">Activity</h2>
                                <p className="mt-1 text-xs text-neutral-500">Recent events logged for this user (requires activity log permission).</p>
                                <ul className="mt-4 space-y-3 border-t border-neutral-100 pt-4">
                                    {adminActivities.map((row) => (
                                        <li key={row.id} className="text-sm">
                                            <div className="flex flex-wrap items-baseline justify-between gap-2">
                                                <span className="font-mono text-xs font-semibold text-neutral-800">{row.description}</span>
                                                <span className="text-[10px] text-neutral-500">
                                                    {row.created_at ? new Date(row.created_at).toLocaleString() : ''}
                                                </span>
                                            </div>
                                            {row.causer_label ? (
                                                <p className="mt-0.5 text-xs text-neutral-600">by {row.causer_label}</p>
                                            ) : null}
                                            {Object.keys(row.properties).length > 0 ? (
                                                <pre className="mt-2 max-h-32 overflow-auto rounded bg-neutral-50 p-2 text-[10px] text-neutral-600">
                                                    {JSON.stringify(row.properties, null, 2)}
                                                </pre>
                                            ) : null}
                                        </li>
                                    ))}
                                </ul>
                            </div>
                        ) : null}
                    </div>
                </div>
            </div>

            {kycModalOpen ? (
                <div
                    className="fixed inset-0 z-50 flex items-end justify-center bg-black/40 p-4 sm:items-center"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="kyc-approve-title"
                >
                    <div className="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                        <h3 id="kyc-approve-title" className="text-lg font-semibold text-neutral-900">
                            Approve KYC
                        </h3>
                        <p className="mt-2 text-sm text-neutral-600">
                            This marks overall KYC as approved, sets NIN workflow to verified, turns on the NIN verified flag, and records timestamps. Optional
                            note is stored on the activity log.
                        </p>
                        <label className="mt-4 block text-xs font-semibold uppercase text-neutral-500">
                            Note (optional)
                            <textarea
                                className="mt-1 w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm text-neutral-900 shadow-sm"
                                rows={3}
                                value={approveKycForm.data.note}
                                onChange={(e) => approveKycForm.setData('note', e.target.value)}
                            />
                        </label>
                        {approveKycForm.errors.note ? (
                            <p className="mt-1 text-xs text-red-700">{approveKycForm.errors.note}</p>
                        ) : null}
                        <div className="mt-6 flex justify-end gap-2">
                            <button
                                type="button"
                                className="rounded-lg border border-neutral-300 px-4 py-2 text-sm font-semibold text-neutral-800 hover:bg-neutral-50"
                                onClick={() => {
                                    setKycModalOpen(false);
                                    approveKycForm.reset();
                                }}
                            >
                                Cancel
                            </button>
                            <button
                                type="button"
                                disabled={approveKycForm.processing}
                                className="rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-dark disabled:opacity-60"
                                onClick={() => submitApproveKyc()}
                            >
                                {approveKycForm.processing ? 'Saving…' : 'Confirm approval'}
                            </button>
                        </div>
                    </div>
                </div>
            ) : null}
        </AdminLayout>
    );
}
