import { Link, router } from '@inertiajs/react';
import { useMemo, useState } from 'react';

import SimpleTrendChart from '@/components/admin/SimpleTrendChart';
import AdminLayout from '@/Layouts/AdminLayout';

type DayRow = {
    date: string;
    jobs: number;
    users_joined: number;
    pre_bookings: number;
};

type SelectedDayRow = DayRow & {
    rebookings: number;
};

type TrendSeries = {
    key: string;
    label: string;
    strokeClassName: string;
    fillClassName: string;
    points: Array<{ label: string; value: number }>;
};

type ViewMode = 'calendar' | 'chart';

type Props = {
    month: string;
    month_label: string;
    prev_month: string;
    next_month: string;
    first_weekday: number;
    days_in_month: number;
    days: DayRow[];
    month_totals: { jobs: number; users_joined: number; rebookings: number; pre_bookings: number };
    trend_series: TrendSeries[];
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

function daySummaryParts(day: DayRow, canJobs: boolean, canUsers: boolean): string[] {
    const parts: string[] = [];
    if (canJobs) {
        parts.push(`${day.jobs} job${day.jobs === 1 ? '' : 's'}`);
        parts.push(`${day.pre_bookings} pre`);
    }
    if (canUsers) {
        parts.push(`${day.users_joined} joined`);
    }

    return parts;
}

export default function Index({
    month,
    month_label,
    prev_month,
    next_month,
    first_weekday,
    days,
    month_totals,
    trend_series,
    selected_date,
    selected_day,
    can_jobs,
    can_users,
}: Props) {
    const [viewMode, setViewMode] = useState<ViewMode>('calendar');

    const goMonth = (m: string) => {
        router.get('/admin/daily-review', { month: m, date: selected_date.startsWith(m) ? selected_date : undefined }, { preserveState: true });
    };

    const selectDay = (date: string) => {
        router.get('/admin/daily-review', { month, date }, { preserveState: true });
    };

    const jobsDrillHref = `/admin/jobs?date_from=${selected_date}&date_to=${selected_date}`;
    const usersDrillHref = `/admin/users?date_from=${selected_date}&date_to=${selected_date}`;
    const rebookingsDrillHref = `/admin/collections/recurring-bookings?date_from=${selected_date}&date_to=${selected_date}`;
    const preBookingsDrillHref = `/admin/pre-bookings?date_from=${selected_date}&date_to=${selected_date}`;

    const monthSummary = useMemo(() => {
        const parts: string[] = [];
        if (can_jobs) {
            parts.push(`${month_totals.jobs} jobs`);
            parts.push(`${month_totals.pre_bookings} pre-bookings`);
        }
        if (can_users) {
            parts.push(`${month_totals.users_joined} signups`);
        }

        return parts.join(' · ');
    }, [can_jobs, can_users, month_totals.jobs, month_totals.pre_bookings, month_totals.users_joined]);

    const chartTotals = useMemo(() => {
        return trend_series.map((series) => ({
            key: series.key,
            label: series.label,
            total: series.points.reduce((sum, point) => sum + point.value, 0),
        }));
    }, [trend_series]);

    const blanks = Array.from({ length: first_weekday }, (_, i) => (
        <div key={`blank-${i}`} className="min-h-[5.5rem] rounded-lg border border-transparent bg-neutral-50/40" />
    ));

    const cells = days.map((day) => {
        const isSelected = day.date === selected_date;
        const dayNum = parseInt(day.date.slice(8, 10), 10);
        const summary = daySummaryParts(day, can_jobs, can_users).join(' · ');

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
                <p className="mt-2 line-clamp-3 text-[11px] leading-tight text-neutral-600">{summary || '—'}</p>
            </button>
        );
    });

    return (
        <AdminLayout title="Daily review">
            <p className="mb-6 max-w-3xl text-sm text-neutral-700">
                Month-at-a-glance for operational jobs, pre-booking inquiries, and new user signups. Rebooking counts appear
                in the day summary below.
            </p>

            <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
                <div className="flex flex-wrap items-center gap-2">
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
                <div className="flex flex-wrap items-center gap-3">
                    <div className="inline-flex rounded-lg border border-neutral-200 bg-neutral-100 p-1">
                        <button
                            type="button"
                            onClick={() => setViewMode('calendar')}
                            className={`rounded-md px-3 py-1.5 text-xs font-semibold transition ${
                                viewMode === 'calendar' ? 'bg-white text-brand shadow-sm' : 'text-neutral-600 hover:text-neutral-900'
                            }`}
                        >
                            Calendar
                        </button>
                        <button
                            type="button"
                            onClick={() => setViewMode('chart')}
                            className={`rounded-md px-3 py-1.5 text-xs font-semibold transition ${
                                viewMode === 'chart' ? 'bg-white text-brand shadow-sm' : 'text-neutral-600 hover:text-neutral-900'
                            }`}
                        >
                            Chart
                        </button>
                    </div>
                    <p className="text-sm text-neutral-700">
                        Month totals: <strong className="text-neutral-900">{monthSummary}</strong>
                    </p>
                </div>
            </div>

            {viewMode === 'chart' ? (
                <section className="mb-8 rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                    <div className="mb-4 flex flex-wrap items-end justify-between gap-3">
                        <div>
                            <h3 className="text-base font-semibold text-neutral-900">Daily trend</h3>
                            <p className="mt-1 text-sm text-neutral-600">
                                Compare jobs, pre-bookings, and signups across the month. Use the legend and click a day on
                                the chart to inspect details.
                            </p>
                        </div>
                    </div>
                    {chartTotals.length > 0 ? (
                        <div className="mb-5 flex flex-wrap gap-3">
                            {chartTotals.map((row) => (
                                <span
                                    key={row.key}
                                    className="rounded-full border border-neutral-200 bg-neutral-50 px-3 py-1 text-xs font-medium text-neutral-700"
                                >
                                    {row.label}: <strong className="text-neutral-900">{row.total}</strong>
                                </span>
                            ))}
                        </div>
                    ) : null}
                    <SimpleTrendChart series={trend_series} onDaySelect={selectDay} selectedDate={selected_date} days={days} />
                </section>
            ) : (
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
            )}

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
                    {can_jobs ? (
                        <div>
                            <dt className="text-xs font-semibold uppercase text-neutral-500">Pre-bookings</dt>
                            <dd className="mt-1 text-2xl font-bold text-neutral-900">{selected_day.pre_bookings}</dd>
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
                    {can_jobs ? (
                        <Link
                            href={preBookingsDrillHref}
                            prefetch
                            className="rounded-lg border border-neutral-300 px-4 py-2 text-sm font-semibold text-neutral-800 hover:bg-neutral-50"
                        >
                            View pre-bookings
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
