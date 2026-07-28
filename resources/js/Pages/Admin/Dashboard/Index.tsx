import { Link, router } from '@inertiajs/react';
import { useEffect } from 'react';

import AdminLayout from '@/Layouts/AdminLayout';
import AuditLogTimeline, { type AuditLogRow } from '@/components/admin/AuditLogTimeline';
import StatsCard from '@/components/admin/StatsCard';
import { useAdminCan, useAdminCanAny } from '@/hooks/useAdminCan';

type Metrics = Partial<{
    total_users: number;
    active_users_last_two_months: number;
    total_artisans: number;
    active_artisans_approved: number;
    active_jobs: number;
    pending_jobs: number;
    completed_jobs: number;
    jobs_today: number;
    pre_bookings_today?: number;
    open_pre_bookings?: number;
    users_joined_today: number;
    admin_wallet_kobo: number;
    booking_fees_kobo: number;
    platform_fees_kobo: number;
    refunds_issued_kobo: number;
    completed_job_value_kobo: number;
    pending_verification: number;
    open_sos_alerts: number;
    unverified_addresses: number;
    pending_payouts: number;
    open_support_tickets?: number;
    open_support_suggestions?: number;
}>;

type RecentUser = {
    id: number;
    name: string;
    phone: string | null;
    avatar_url: string | null;
    created_at: string | null;
    location_label: string | null;
};

type RecentArtisan = {
    id: number;
    user_id: number | null;
    name: string;
    avatar_url: string | null;
    profile_status: string;
    created_at: string | null;
};

type RecentJobRow = {
    id: number;
    uuid: string;
    title: string | null;
    status: string;
    customer_name: string;
    service_name: string;
    created_at: string | null;
};

type SosPreviewRow = {
    uuid: string;
    started_at: string | null;
    job_id: number;
    job_uuid: string;
    job_title: string | null;
    customer_name: string;
};

type QueueBucket = {
    count: number;
    items: RecentJobRow[] | VerificationRow[] | SosPreviewRow[];
};

type VerificationRow = {
    id: number;
    user_id: number | null;
    name: string;
    updated_at: string | null;
};

type QuickAction = { label: string; href: string; permission: string };

type Props = {
    metrics: Metrics;
    recent: {
        users: RecentUser[] | null;
        artisans: RecentArtisan[] | null;
        jobs: RecentJobRow[] | null;
    };
    action_queue: {
        pending_jobs: QueueBucket | null;
        unassigned_jobs: QueueBucket | null;
        pending_verifications: QueueBucket | null;
        open_sos_alerts: { count: number; items: SosPreviewRow[] } | null;
    };
    quick_actions: QuickAction[];
    recent_activity?: AuditLogRow[] | null;
    generated_at: string;
};

const RELOAD_KEYS: (keyof Props)[] = ['metrics', 'recent', 'recent_activity', 'action_queue', 'generated_at', 'quick_actions'];

export default function Dashboard({ metrics, recent, recent_activity, action_queue, quick_actions, generated_at }: Props) {
    const canVerify = useAdminCan('artisans.verify');
    const canJobs = useAdminCan('jobs.view');
    const canArtisans = useAdminCan('artisans.view');
    const canActivity = useAdminCan('activity_logs.view');
    const canSeeAddressVerification = useAdminCanAny(['identity.address_verify', 'artisans.verify']);
    const canPayments = useAdminCan('payments.view');
    const canTickets = useAdminCan('support.tickets.view');
    const canSuggestions = useAdminCan('support.suggestions.view');

    useEffect(() => {
        const id = window.setInterval(() => {
            router.reload({
                preserveScroll: true,
                only: [...RELOAD_KEYS],
            });
        }, 60000);

        return () => window.clearInterval(id);
    }, []);

    const ngnFmt = new Intl.NumberFormat('en-NG', { style: 'currency', currency: 'NGN', maximumFractionDigits: 2 });
    const koboToNgn = (kobo: number) => ngnFmt.format(kobo / 100);

    const todayIso = new Date().toISOString().slice(0, 10);
    const dailyReviewTodayHref = `/admin/daily-review?date=${todayIso}`;
    const usersJoinedTodayHref = `/admin/users?date_from=${todayIso}&date_to=${todayIso}`;
    const jobsTodayHref = `/admin/jobs?date_from=${todayIso}&date_to=${todayIso}`;
    const preBookingsTodayHref = `/admin/pre-bookings?date_from=${todayIso}&date_to=${todayIso}`;

    const fmtDt = (iso: string | null) =>
        iso ? new Date(iso).toLocaleString(undefined, { dateStyle: 'medium', timeStyle: 'short' }) : '—';

    const openTicketCount = metrics.open_support_tickets ?? 0;

    // const completedJobsCard =
    //     metrics.completed_jobs != null ? (
    //         <StatsCard
    //             title="Completed jobs"
    //             value={String(metrics.completed_jobs)}
    //             subtitle="All time"
    //             href="/admin/jobs?status=completed"
    //         />
    //     ) : null;
    const completedJobsCard = null;

    const supportCard =
        (canTickets || canSuggestions) &&
        (metrics.open_support_tickets != null || metrics.open_support_suggestions != null) ? (
            <StatsCard
                title="Open tickets / suggestions"
                value={`${metrics.open_support_tickets ?? 0} / ${metrics.open_support_suggestions ?? 0}`}
                subtitle="Needs admin response (open only)"
                href={
                    canTickets && openTicketCount > 0
                        ? '/admin/support/tickets?status=open'
                        : canSuggestions
                          ? '/admin/support/suggestions?status=submitted'
                          : '/admin/support/tickets?status=open'
                }
            />
        ) : null;

    return (
        <AdminLayout title="Dashboard">
            <div className="mb-10 space-y-8">
                {/* 1 — Today update */}
                <section>
                    <h2 className="mb-3 text-xs font-bold uppercase tracking-wide text-neutral-500">Today update</h2>
                    <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        {metrics.users_joined_today != null || metrics.jobs_today != null || metrics.pre_bookings_today != null ? (
                            <div className="flex flex-col gap-3 rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                                <p className="text-xs font-medium uppercase tracking-wide text-neutral-500">Today</p>
                                <p className="flex flex-wrap items-baseline gap-2 text-3xl font-bold tracking-tight text-neutral-900">
                                    {metrics.users_joined_today != null ? (
                                        <Link href={usersJoinedTodayHref} prefetch className="text-brand hover:underline">
                                            {String(metrics.users_joined_today)}
                                        </Link>
                                    ) : null}
                                    {metrics.users_joined_today != null &&
                                    (metrics.jobs_today != null || metrics.pre_bookings_today != null) ? (
                                        <span className="font-light text-neutral-400">/</span>
                                    ) : null}
                                    {metrics.jobs_today != null ? (
                                        <Link href={jobsTodayHref} prefetch className="text-brand hover:underline">
                                            {String(metrics.jobs_today)}
                                        </Link>
                                    ) : null}
                                    {metrics.jobs_today != null && metrics.pre_bookings_today != null ? (
                                        <span className="font-light text-neutral-400">/</span>
                                    ) : null}
                                    {metrics.pre_bookings_today != null ? (
                                        <Link href={preBookingsTodayHref} prefetch className="text-brand hover:underline">
                                            {String(metrics.pre_bookings_today)}
                                        </Link>
                                    ) : null}
                                </p>
                                <p className="text-xs text-neutral-600">
                                    Users joined / Jobs / Pre-bookings ·{' '}
                                    <Link href={dailyReviewTodayHref} prefetch className="text-brand hover:underline">
                                        daily review
                                    </Link>
                                </p>
                            </div>
                        ) : null}
                        {metrics.total_users != null && metrics.active_users_last_two_months != null ? (
                            <div className="flex flex-col gap-3 rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                                <p className="text-xs font-medium uppercase tracking-wide text-neutral-500">Users</p>
                                <p className="flex flex-wrap items-baseline gap-2 text-3xl font-bold tracking-tight text-neutral-900">
                                    <Link href="/admin/users?user_type=user" prefetch className="text-brand hover:underline">
                                        {String(metrics.total_users)}
                                    </Link>
                                    <span className="font-light text-neutral-400">/</span>
                                    <Link href="/admin/users?user_type=user" prefetch className="text-brand hover:underline">
                                        {String(metrics.active_users_last_two_months)}
                                    </Link>
                                </p>
                                <p className="text-xs text-neutral-600">Customers / Total Active (2 mo)</p>
                            </div>
                        ) : null}
                        {canArtisans && metrics.total_artisans != null && metrics.active_artisans_approved != null ? (
                            <div className="flex flex-col gap-3 rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                                <p className="text-xs font-medium uppercase tracking-wide text-neutral-500">Artisans</p>
                                <p className="flex flex-wrap items-baseline gap-2 text-3xl font-bold tracking-tight text-neutral-900">
                                    <Link
                                        href="/admin/artisans?profile_status=approved"
                                        prefetch
                                        className="text-brand hover:underline"
                                    >
                                        {String(metrics.active_artisans_approved)}
                                    </Link>
                                    <span className="font-light text-neutral-400">/</span>
                                    <Link href="/admin/artisans" prefetch className="text-brand hover:underline">
                                        {String(metrics.total_artisans)}
                                    </Link>
                                </p>
                                <p className="text-xs text-neutral-600">Approved / Registered</p>
                            </div>
                        ) : null}
                        {metrics.active_jobs != null ? (
                            <StatsCard
                                title="Active jobs"
                                value={String(metrics.active_jobs)}
                                subtitle={
                                    metrics.open_pre_bookings != null && metrics.open_pre_bookings > 0
                                        ? `Accepted → in progress · ${metrics.open_pre_bookings} open pre-booking${metrics.open_pre_bookings === 1 ? '' : 's'}`
                                        : 'Accepted → in progress'
                                }
                                href="/admin/jobs?status=active"
                            />
                        ) : null}
                    </div>
                </section>

                {/* 2 — Quick action / response (outlined attention cards) */}
                <section>
                    <h2 className="mb-3 text-xs font-bold uppercase tracking-wide text-neutral-500">
                        Quick action / response
                    </h2>
                    <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        {canVerify && metrics.pending_verification != null ? (
                            <StatsCard
                                title="Awaiting verification"
                                value={String(metrics.pending_verification)}
                                subtitle="Artisan profiles in review"
                                href="/admin/verification"
                                className={metrics.pending_verification > 0 ? 'ring-2 ring-amber-400/60' : undefined}
                            />
                        ) : null}
                        {canSeeAddressVerification && metrics.unverified_addresses != null ? (
                            <Link href="/admin/verification/addresses" prefetch className="block">
                                <StatsCard
                                    title="Unverified addresses"
                                    value={String(metrics.unverified_addresses)}
                                    subtitle="User locations with address not verified · open list"
                                    className={metrics.unverified_addresses > 0 ? 'ring-2 ring-sky-400/60' : undefined}
                                />
                            </Link>
                        ) : null}
                        {metrics.pending_jobs != null ? (
                            <StatsCard
                                title="Pending jobs"
                                value={String(metrics.pending_jobs)}
                                subtitle="Awaiting pickup / dispatch"
                                href="/admin/jobs?status=pending"
                                className={metrics.pending_jobs > 0 ? 'ring-2 ring-amber-400/60' : undefined}
                            />
                        ) : null}
                        {canJobs && metrics.open_sos_alerts != null ? (
                            <StatsCard
                                title="Open SOS"
                                value={String(metrics.open_sos_alerts)}
                                subtitle="Live safety sessions"
                                href="/admin/sos"
                                className={metrics.open_sos_alerts > 0 ? 'ring-2 ring-rose-400/70' : undefined}
                            />
                        ) : null}
                    </div>
                </section>

                {/* 3 — Platform totals (Admin wallet last, spans) */}
                <section>
                    <h2 className="mb-3 text-xs font-bold uppercase tracking-wide text-neutral-500">Platform totals</h2>
                    <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                        {openTicketCount > 0 ? (
                            <>
                                {supportCard}
                                {completedJobsCard}
                            </>
                        ) : (
                            <>
                                {completedJobsCard}
                                {supportCard}
                            </>
                        )}
                        {canPayments && metrics.pending_payouts != null ? (
                            <Link href="/admin/payments/payouts" prefetch className="block">
                                <StatsCard
                                    title="Pending payouts"
                                    value={String(metrics.pending_payouts)}
                                    subtitle="Queued or processing artisan withdrawals"
                                    className={metrics.pending_payouts > 0 ? 'ring-2 ring-violet-400/60' : undefined}
                                />
                            </Link>
                        ) : null}
                        {metrics.admin_wallet_kobo != null ? (
                            <div className="sm:col-span-2">
                                <StatsCard
                                    title="Admin wallet"
                                    value={koboToNgn(metrics.admin_wallet_kobo)}
                                    subtitle={
                                        metrics.booking_fees_kobo != null && metrics.platform_fees_kobo != null
                                            ? `This month · booking ${koboToNgn(metrics.booking_fees_kobo)} + service ${koboToNgn(metrics.platform_fees_kobo)}`
                                            : 'Platform fees collected this month'
                                    }
                                    href="/admin/payments"
                                />
                            </div>
                        ) : null}
                    </div>
                </section>
            </div>

            {quick_actions.length > 0 ? (
                <div className="mb-10 flex flex-wrap gap-2">
                    {quick_actions.map((qa) => (
                        <Link
                            key={qa.href}
                            href={qa.href}
                            prefetch
                            className="rounded-lg border border-neutral-200 bg-white px-3 py-2 text-sm font-semibold text-brand shadow-sm hover:bg-neutral-50"
                        >
                            {qa.label}
                        </Link>
                    ))}
                </div>
            ) : null}

            {canJobs && metrics.pending_jobs != null && metrics.pending_jobs > 0 ? (
                <Link
                    href="/admin/jobs?status=pending"
                    prefetch
                    className="mb-8 block rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-950 shadow-sm hover:bg-amber-100/80"
                >
                    There are{' '}
                    <span className="font-semibold">{metrics.pending_jobs}</span> job{metrics.pending_jobs === 1 ? '' : 's'} pending or dispatching —
                    open filtered list →
                </Link>
            ) : null}

            {canJobs && metrics.open_sos_alerts != null && metrics.open_sos_alerts > 0 ? (
                <Link
                    href="/admin/sos"
                    prefetch
                    className="mb-8 block rounded-xl border border-rose-300 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-950 shadow-sm hover:bg-rose-100/80"
                >
                    <span className="font-semibold">{metrics.open_sos_alerts}</span> open SOS
                    {metrics.open_sos_alerts === 1 ? '' : ' alerts'} — open SOS desk for maps, contacts, and ping trail →
                </Link>
            ) : null}

            {canVerify && metrics.pending_verification != null && metrics.pending_verification > 0 ? (
                <div className="mb-8 rounded-xl border border-amber-200 bg-amber-50 p-6 text-sm text-amber-950">
                    <span className="font-semibold">{metrics.pending_verification}</span> artisan profile
                    {metrics.pending_verification === 1 ? '' : 's'} pending verification —
                    <Link href="/admin/verification" className="ml-2 font-semibold text-brand underline underline-offset-2">
                        Open queue
                    </Link>
                </div>
            ) : null}

            {canSeeAddressVerification && metrics.unverified_addresses != null && metrics.unverified_addresses > 0 ? (
                <div className="mb-8 rounded-xl border border-sky-200 bg-sky-50 p-6 text-sm text-sky-950">
                    <span className="font-semibold">{metrics.unverified_addresses}</span> user location
                    {metrics.unverified_addresses === 1 ? '' : 's'} with address not verified —
                    <Link
                        href="/admin/verification/addresses"
                        className="ml-2 font-semibold text-brand underline underline-offset-2"
                    >
                        Address verification
                    </Link>
                </div>
            ) : null}

            {canPayments && metrics.pending_payouts != null && metrics.pending_payouts > 0 ? (
                <div className="mb-8 rounded-xl border border-violet-200 bg-violet-50 p-6 text-sm text-violet-950">
                    <span className="font-semibold">{metrics.pending_payouts}</span> artisan payout
                    {metrics.pending_payouts === 1 ? '' : 's'} awaiting bank transfer —
                    <Link
                        href="/admin/payments/payouts"
                        className="ml-2 font-semibold text-brand underline underline-offset-2"
                    >
                        Payout queue
                    </Link>
                </div>
            ) : null}

            {canActivity && recent_activity ? (
                <div className="mb-10">
                    <AuditLogTimeline
                        rows={recent_activity}
                        title="Recent activity"
                        description="Latest platform actions across users and admins."
                        maxHeight="none"
                        emptyMessage="No recent activity recorded yet."
                        viewAllHref="/admin/activity"
                    />
                </div>
            ) : null}

            <div className="mb-10 grid gap-8 lg:grid-cols-2">
                {action_queue.pending_jobs && canJobs ? (
                    <QueuePreview title={`Pending (${action_queue.pending_jobs.count})`} href="/admin/jobs?status=pending" rows={action_queue.pending_jobs.items} />
                ) : null}
                {action_queue.unassigned_jobs && canJobs ? (
                    <QueuePreview
                        title={`Unassigned (${action_queue.unassigned_jobs.count})`}
                        href="/admin/dispatch"
                        rows={action_queue.unassigned_jobs.items}
                    />
                ) : null}
            </div>

            {action_queue.open_sos_alerts && canJobs && action_queue.open_sos_alerts.count > 0 ? (
                <div className="mb-10 overflow-auto rounded-xl border border-rose-200 bg-white shadow-sm">
                    <div className="flex items-center justify-between border-b border-rose-100 bg-rose-50/80 px-4 py-3">
                        <h3 className="text-sm font-semibold text-rose-950">Open SOS alerts</h3>
                        <Link href="/admin/sos" prefetch className="text-xs font-semibold text-brand hover:underline">
                            View all
                        </Link>
                    </div>
                    <table className="min-w-full divide-y text-sm">
                        <thead className="bg-neutral-50 text-left text-[11px] font-semibold uppercase tracking-wide text-neutral-600">
                            <tr>
                                <th className="px-4 py-2">Started</th>
                                <th className="px-4 py-2">Customer</th>
                                <th className="px-4 py-2">Job</th>
                                <th className="px-4 py-2">Detail</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {action_queue.open_sos_alerts.items.map((row) => (
                                <tr key={row.uuid} className="hover:bg-rose-50/40">
                                    <td className="whitespace-nowrap px-4 py-2 text-xs text-neutral-700">{fmtDt(row.started_at)}</td>
                                    <td className="px-4 py-2 text-xs">{row.customer_name}</td>
                                    <td className="px-4 py-2">
                                        {canJobs ? (
                                            <Link href={`/admin/jobs/${row.job_id}`} className="font-medium text-brand hover:underline">
                                                {row.job_title ?? `#${row.job_id}`}
                                            </Link>
                                        ) : (
                                            <span className="font-medium text-neutral-800">{row.job_title ?? `#${row.job_id}`}</span>
                                        )}
                                    </td>
                                    <td className="px-4 py-2">
                                        <Link
                                            href={`/admin/sos/${row.uuid}`}
                                            prefetch
                                            className="text-xs font-semibold text-brand underline"
                                        >
                                            Full detail & map
                                        </Link>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            ) : null}

            {action_queue.pending_verifications && canVerify ? (
                <div className="mb-12 overflow-auto rounded-xl border border-neutral-200 bg-white shadow-sm">
                    <div className="flex items-center justify-between border-b px-4 py-3">
                        <h3 className="text-sm font-semibold text-neutral-800">Verification queue preview</h3>
                        <Link href="/admin/verification" prefetch className="text-xs font-semibold text-brand hover:underline">
                            View all
                        </Link>
                    </div>
                    <table className="min-w-full divide-y text-sm">
                        <thead className="bg-neutral-50 text-left text-[11px] font-semibold uppercase tracking-wide text-neutral-600">
                            <tr>
                                <th className="px-4 py-2">Artisan</th>
                                <th className="px-4 py-2">Updated</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {(action_queue.pending_verifications.items as VerificationRow[]).map((r) => (
                                <tr key={r.id}>
                                    <td className="px-4 py-2">
                                        <Link href={`/admin/artisans/${r.id}`} className="font-medium text-brand hover:underline">
                                            {r.name}
                                        </Link>
                                    </td>
                                    <td className="px-4 py-2 text-xs text-neutral-600">{fmtDt(r.updated_at)}</td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            ) : null}

            <div className="grid gap-8 xl:grid-cols-3">
                <RecentTable title="Recent users" rows={recent.users ?? []} />
                <RecentArtisanTable rows={recent.artisans ?? []} />
                {canJobs ? <RecentJobsTable rows={recent.jobs ?? []} fmtDt={fmtDt} /> : null}
            </div>

            <p className="mt-8 text-[11px] text-neutral-500">Snapshot updated {fmtDt(generated_at)} · auto-refresh every 60s</p>
        </AdminLayout>
    );
}

function QueuePreview({ title, href, rows }: { title: string; href: string; rows: RecentJobRow[] | VerificationRow[] }) {
    return (
        <div className="overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-sm">
            <div className="flex items-center justify-between border-b px-4 py-3">
                <h3 className="text-sm font-semibold text-neutral-800">{title}</h3>
                <Link href={href} prefetch className="text-xs font-semibold text-brand hover:underline">
                    Open
                </Link>
            </div>
            <ul className="divide-y divide-neutral-100">
                {(rows as RecentJobRow[]).map((job) => (
                    <li key={job.id} className="px-4 py-2.5">
                        <Link href={`/admin/jobs/${job.id}`} className="block text-sm font-medium text-brand hover:underline">
                            {job.title ?? `#${job.id}`}
                        </Link>
                        <p className="text-xs text-neutral-600">
                            {job.customer_name} · {job.service_name} · <span className="uppercase">{job.status}</span>
                        </p>
                    </li>
                ))}
            </ul>
        </div>
    );
}

function RecentTable({ title, rows }: { title: string; rows: RecentUser[] }) {
    if (!rows.length) return null;
    return (
        <div className="overflow-auto rounded-xl border border-neutral-200 bg-white shadow-sm">
            <h3 className="border-b bg-neutral-50 px-4 py-3 text-sm font-semibold text-neutral-800">{title}</h3>
            <ul className="divide-y divide-neutral-100">
                {rows.map((u) => (
                    <li key={u.id} className="flex gap-3 px-4 py-3">
                        <Avatar url={u.avatar_url} fallback={u.name.charAt(0)} />
                        <div className="min-w-0 flex-1">
                            <Link href={`/admin/users/${u.id}`} className="truncate text-sm font-medium text-brand hover:underline">
                                {u.name}
                            </Link>
                            <p className="truncate text-xs text-neutral-600">
                                {u.phone ?? ''} · {u.location_label ?? '—'}
                            </p>
                        </div>
                    </li>
                ))}
            </ul>
        </div>
    );
}

function RecentArtisanTable({ rows }: { rows: RecentArtisan[] }) {
    if (!rows.length) return null;
    return (
        <div className="overflow-auto rounded-xl border border-neutral-200 bg-white shadow-sm">
            <h3 className="border-b bg-neutral-50 px-4 py-3 text-sm font-semibold text-neutral-800">Recent artisans</h3>
            <ul className="divide-y divide-neutral-100">
                {rows.map((a) => (
                    <li key={a.id} className="flex gap-3 px-4 py-3">
                        <Avatar url={a.avatar_url} fallback={a.name.charAt(0)} />
                        <div className="min-w-0 flex-1">
                            <Link href={`/admin/artisans/${a.id}`} className="truncate text-sm font-medium text-brand hover:underline">
                                {a.name}
                            </Link>
                            <p className="truncate text-xs text-neutral-600 uppercase">{a.profile_status.replace(/_/g, ' ')}</p>
                        </div>
                    </li>
                ))}
            </ul>
        </div>
    );
}

function RecentJobsTable({ rows, fmtDt }: { rows: RecentJobRow[]; fmtDt: (s: string | null) => string }) {
    if (!rows.length) return null;
    return (
        <div className="overflow-auto rounded-xl border border-neutral-200 bg-white shadow-sm xl:col-span-1">
            <h3 className="border-b bg-neutral-50 px-4 py-3 text-sm font-semibold text-neutral-800">Recent jobs</h3>
            <ul className="divide-y divide-neutral-100">
                {rows.map((j) => (
                    <li key={j.id} className="px-4 py-3">
                        <Link href={`/admin/jobs/${j.id}`} className="text-sm font-medium text-brand hover:underline">
                            {j.title ?? `#${j.id}`}
                        </Link>
                        <p className="text-xs text-neutral-600">
                            {j.customer_name} · {j.service_name} · {fmtDt(j.created_at)}
                        </p>
                    </li>
                ))}
            </ul>
        </div>
    );
}

function Avatar({ url, fallback }: { url: string | null; fallback: string }) {
    if (url) {
        return <img src={url} alt="" className="h-10 w-10 shrink-0 rounded-full object-cover" />;
    }

    return (
        <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-neutral-200 text-xs font-bold text-neutral-700">
            {fallback.toUpperCase()}
        </span>
    );
}
