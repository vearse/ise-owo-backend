import { Link, router } from '@inertiajs/react';

import AdminLayout from '@/Layouts/AdminLayout';

type DayRow = {
    date: string;
    jobs: number;
    users_joined: number;
};

type SelectedDayRow = DayRow & {
    rebookings: number;
};

type Props = {
    month: string;
    month_label: string;
    prev_month: string;
    next_month: string;
    first_weekday: number;
    days_in_month: number;
    days: DayRow[];
    month_totals: { jobs: number; users_joined: number; rebookings: number };
    selected_date: string;
    selected_day: SelectedDayRow;
    can_jobs: boolean;
    can_users: boolean;
};

const WEEKDAYS = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as const;

function formatDayLabel(iso: string): string {
    const d = new Date(iso + 'T12:00:00');
    return d.toLocaleDateString(undefined, { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' });
}

export default function Index({
    month,
    month_label,
    prev_month,
    next_month,
    first_weekday,
    days,
    month_totals,
    selected_date,
    selected_day,
    can_jobs,
    can_users,
}: Props) {
    const goMonth = (m: string) => {
        router.get('/admin/daily-review', { month: m, date: selected_date.startsWith(m) ? selected_date : undefined }, { preserveState: true });
    };

    const selectDay = (date: string) => {
        router.get('/admin/daily-review', { month, date }, { preserveState: true });
    };

    const jobsDrillHref = `/admin/jobs?date_from=${selected_date}&date_to=${selected_date}`;
    const usersDrillHref = `/admin/users?date_from=${selected_date}&date_to=${selected_date}`;
    const rebookingsDrillHref = `/admin/collections/recurring-bookings?date_from=${selected_date}&date_to=${selected_date}`;

    const blanks = Array.from({ length: first_weekday }, (_, i) => (
        <div key={`blank-${i}`} className="min-h-[5.5rem] rounded-lg border border-transparent bg-neutral-50/40" />
    ));

    const cells = days.map((day) => {
        const isSelected = day.date === selected_date;
        const dayNum = parseInt(day.date.slice(8, 10), 10);

        return (
            <button
                key={day.date}
                type="button"
                onClick={() => selectDay(day.date)}
                className={[
                    'min-h-[5.5rem] rounded-lg border p-2 text-left transition',
                    isSelected
                        ? 'border-brand bg-brand/5 ring-2 ring-brand/40'
                        : 'border-neutral-200 bg-white hover:border-neutral-300 hover:bg-neutral-50',
                ].join(' ')}
            >
                <span className="text-sm font-semibold text-neutral-900">{dayNum}</span>
                <div className="mt-2 space-y-1 text-[11px] leading-tight text-neutral-600">
                    {can_jobs ? (
                        <p>
                            <span className="font-semibold text-neutral-800">{day.jobs}</span> job{day.jobs === 1 ? '' : 's'}
                        </p>
                    ) : null}
                    {can_users ? (
                        <p>
                            <span className="font-semibold text-neutral-800">{day.users_joined}</span> joined
                        </p>
                    ) : null}
                </div>
            </button>
        );
    });

    return (
        <AdminLayout title="Daily review">
            <p className="mb-6 max-w-2xl text-sm text-neutral-700">
                Month-at-a-glance for operational jobs created and new user signups. Rebooking counts appear in the day
                summary below — not on the calendar grid.
            </p>

            <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
                <div className="flex items-center gap-2">
                    <button
                        type="button"
                        onClick={() => goMonth(prev_month)}
                        className="rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm font-semibold text-neutral-800 hover:bg-neutral-50"
                    >
                        ←
                    </button>
                    <h2 className="min-w-[10rem] text-center text-lg font-semibold text-neutral-900">{month_label}</h2>
                    <button
                        type="button"
                        onClick={() => goMonth(next_month)}
                        className="rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm font-semibold text-neutral-800 hover:bg-neutral-50"
                    >
                        →
                    </button>
                </div>
                <div className="flex flex-wrap gap-4 text-sm text-neutral-700">
                    {can_jobs ? (
                        <span>
                            Month jobs: <strong className="text-neutral-900">{month_totals.jobs}</strong>
                        </span>
                    ) : null}
                    {can_users ? (
                        <span>
                            Month signups: <strong className="text-neutral-900">{month_totals.users_joined}</strong>
                        </span>
                    ) : null}
                </div>
            </div>

            <div className="mb-8 rounded-xl bg-white p-4 shadow-sm">
                <div className="mb-2 grid grid-cols-7 gap-1 text-center text-[11px] font-semibold uppercase tracking-wide text-neutral-500">
                    {WEEKDAYS.map((d) => (
                        <div key={d}>{d.trim()}</div>
                    ))}
                </div>

                <div className="grid grid-cols-7 gap-1">
                    {blanks}
                    {cells}
                </div>
            </div>

            <section className="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm">
                <h3 className="text-base font-semibold text-neutral-900">{formatDayLabel(selected_date)}</h3>
                {can_jobs ? (
                    <p className="mt-1 text-sm text-neutral-600">
                        {month_totals.rebookings} rebooking{month_totals.rebookings === 1 ? '' : 's'} published this month
                    </p>
                ) : null}
                <dl className="mt-4 flex flex-wrap gap-8">
                    {can_jobs ? (
                        <div>
                            <dt className="text-xs font-semibold uppercase text-neutral-500">Jobs created</dt>
                            <dd className="mt-1 text-2xl font-bold text-neutral-900">{selected_day.jobs}</dd>
                        </div>
                    ) : null}
                    {can_users ? (
                        <div>
                            <dt className="text-xs font-semibold uppercase text-neutral-500">Users joined</dt>
                            <dd className="mt-1 text-2xl font-bold text-neutral-900">{selected_day.users_joined}</dd>
                        </div>
                    ) : null}
                    {can_jobs ? (
                        <div>
                            <dt className="text-xs font-semibold uppercase text-neutral-500">Rebookings published</dt>
                            <dd className="mt-1 text-2xl font-bold text-neutral-900">{selected_day.rebookings}</dd>
                        </div>
                    ) : null}
                </dl>
                <div className="mt-6 flex flex-wrap gap-3">
                    {can_jobs && selected_day.jobs > 0 ? (
                        <Link
                            href={jobsDrillHref}
                            prefetch
                            className="rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white hover:opacity-90"
                        >
                            View jobs
                        </Link>
                    ) : null}
                    {can_jobs ? (
                        <Link
                            href={jobsDrillHref}
                            prefetch
                            className="rounded-lg border border-neutral-300 px-4 py-2 text-sm font-semibold text-neutral-800 hover:bg-neutral-50"
                        >
                            Jobs list (this day)
                        </Link>
                    ) : null}
                    {can_users ? (
                        <Link
                            href={usersDrillHref}
                            prefetch
                            className="rounded-lg border border-neutral-300 px-4 py-2 text-sm font-semibold text-neutral-800 hover:bg-neutral-50"
                        >
                            View signups
                        </Link>
                    ) : null}
                    {can_jobs ? (
                        <Link
                            href={rebookingsDrillHref}
                            prefetch
                            className="rounded-lg border border-neutral-300 px-4 py-2 text-sm font-semibold text-neutral-800 hover:bg-neutral-50"
                        >
                            View rebookings
                        </Link>
                    ) : null}
                </div>
            </section>
        </AdminLayout>
    );
}
