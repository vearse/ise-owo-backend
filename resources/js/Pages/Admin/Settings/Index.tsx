import { useForm } from '@inertiajs/react';
import { useEffect } from 'react';

import AdminLayout from '@/Layouts/AdminLayout';
import { useAdminCan } from '@/hooks/useAdminCan';

type JobStatusOption = { value: string; label: string };

const WEEKDAY_OPTIONS = [
    { value: 1, label: 'Monday' },
    { value: 2, label: 'Tuesday' },
    { value: 3, label: 'Wednesday' },
    { value: 4, label: 'Thursday' },
    { value: 5, label: 'Friday' },
    { value: 6, label: 'Saturday' },
    { value: 7, label: 'Sunday' },
] as const;

type Props = {
    customer_booking_kyc_job_threshold: number;
    chat_open_at_job_status: string;
    fees_free_until: string;
    fees_promo_active: boolean;
    pre_booking_inactivity_hours: number;
    pre_booking_expiry_nudge_hours: number;
    recurring_billing_weekly_day: number;
    recurring_billing_monthly_day: number;
    job_status_options: JobStatusOption[];
    canUpdate: boolean;
};

export default function Index({
    customer_booking_kyc_job_threshold,
    chat_open_at_job_status,
    fees_free_until,
    fees_promo_active,
    pre_booking_inactivity_hours,
    pre_booking_expiry_nudge_hours,
    recurring_billing_weekly_day,
    recurring_billing_monthly_day,
    job_status_options,
    canUpdate,
}: Props) {
    const canEdit = useAdminCan('platform_settings.update') && canUpdate;

    const form = useForm({
        customer_booking_kyc_job_threshold: customer_booking_kyc_job_threshold,
        chat_open_at_job_status: chat_open_at_job_status,
        fees_free_until: fees_free_until,
        pre_booking_inactivity_hours: pre_booking_inactivity_hours,
        pre_booking_expiry_nudge_hours: pre_booking_expiry_nudge_hours,
        recurring_billing_weekly_day: recurring_billing_weekly_day,
        recurring_billing_monthly_day: recurring_billing_monthly_day,
    });

    useEffect(() => {
        form.setData('customer_booking_kyc_job_threshold', customer_booking_kyc_job_threshold);
        form.setData('chat_open_at_job_status', chat_open_at_job_status);
        form.setData('fees_free_until', fees_free_until);
        form.setData('pre_booking_inactivity_hours', pre_booking_inactivity_hours);
        form.setData('pre_booking_expiry_nudge_hours', pre_booking_expiry_nudge_hours);
        form.setData('recurring_billing_weekly_day', recurring_billing_weekly_day);
        form.setData('recurring_billing_monthly_day', recurring_billing_monthly_day);
    }, [
        customer_booking_kyc_job_threshold,
        chat_open_at_job_status,
        fees_free_until,
        pre_booking_inactivity_hours,
        pre_booking_expiry_nudge_hours,
        recurring_billing_weekly_day,
        recurring_billing_monthly_day,
    ]);

    const onSave = () => {
        form.patch('/admin/settings', { preserveScroll: true });
    };

    return (
        <AdminLayout title="Platform settings">
            <div className="mb-6 max-w-xl">
                <h1 className="text-lg font-semibold text-neutral-900">Customer booking &amp; verification</h1>
                <p className="mt-1 text-sm text-neutral-600">
                    After a customer completes this many jobs as a booker, they must verify NIN and complete profile basics
                    before starting another booking (mobile app gate).
                </p>
            </div>

            <div className="max-w-md rounded-lg border border-neutral-200 bg-white p-5 shadow-sm">
                <label className="block text-xs font-medium uppercase tracking-wide text-neutral-500" htmlFor="kyc-threshold">
                    Completed jobs before verification required
                </label>
                <input
                    id="kyc-threshold"
                    type="number"
                    min={0}
                    max={500}
                    className="mt-2 w-full rounded-lg border border-neutral-300 px-3 py-2 text-neutral-900"
                    value={String(form.data.customer_booking_kyc_job_threshold)}
                    onChange={(e) =>
                        form.setData(
                            'customer_booking_kyc_job_threshold',
                            e.target.value === '' ? 0 : Number.parseInt(e.target.value, 10) || 0,
                        )
                    }
                    disabled={!canEdit}
                    readOnly={!canEdit}
                />
                {form.errors.customer_booking_kyc_job_threshold ? (
                    <p className="mt-2 text-sm text-red-600">{form.errors.customer_booking_kyc_job_threshold}</p>
                ) : null}
            </div>

            <div className="mt-8 mb-6 max-w-xl">
                <h2 className="text-lg font-semibold text-neutral-900">In-app chat</h2>
                <p className="mt-1 text-sm text-neutral-600">
                    Customer and artisan messaging opens once a booking reaches this status (or any later active status).
                    Default is <span className="font-medium">Accepted</span> — when the artisan accepts the job.
                </p>
            </div>

            <div className="max-w-md rounded-lg border border-neutral-200 bg-white p-5 shadow-sm">
                <label className="block text-xs font-medium uppercase tracking-wide text-neutral-500" htmlFor="chat-status">
                    Open chat at job status
                </label>
                <select
                    id="chat-status"
                    className="mt-2 w-full rounded-lg border border-neutral-300 px-3 py-2 text-neutral-900"
                    value={form.data.chat_open_at_job_status}
                    onChange={(e) => form.setData('chat_open_at_job_status', e.target.value)}
                    disabled={!canEdit}
                >
                    {job_status_options.map((option) => (
                        <option key={option.value} value={option.value}>
                            {option.label}
                        </option>
                    ))}
                </select>
                {form.errors.chat_open_at_job_status ? (
                    <p className="mt-2 text-sm text-red-600">{form.errors.chat_open_at_job_status}</p>
                ) : null}
            </div>

            <div className="mt-8 mb-6 max-w-xl">
                <h2 className="text-lg font-semibold text-neutral-900">Fees promotion</h2>
                <p className="mt-1 text-sm text-neutral-600">
                    Booking fee (customer) and service fee (artisan platform fee) are waived through this date, inclusive.
                    Normal fees apply from the following day.
                </p>
            </div>

            <div className="max-w-md rounded-lg border border-neutral-200 bg-white p-5 shadow-sm">
                <label className="block text-xs font-medium uppercase tracking-wide text-neutral-500" htmlFor="fees-free-until">
                    Fees free until
                </label>
                <input
                    id="fees-free-until"
                    type="date"
                    className="mt-2 w-full rounded-lg border border-neutral-300 px-3 py-2 text-neutral-900"
                    value={form.data.fees_free_until}
                    onChange={(e) => form.setData('fees_free_until', e.target.value)}
                    disabled={!canEdit}
                    readOnly={!canEdit}
                />
                <p className="mt-2 text-xs text-neutral-500">
                    {fees_promo_active
                        ? 'Promotion is currently active — both booking and service fees are waived.'
                        : 'Promotion has ended — standard fee rates apply.'}
                </p>
                {form.errors.fees_free_until ? (
                    <p className="mt-2 text-sm text-red-600">{form.errors.fees_free_until}</p>
                ) : null}
            </div>

            <div className="mt-8 mb-6 max-w-xl">
                <h2 className="text-lg font-semibold text-neutral-900">Recurring billing schedule</h2>
                <p className="mt-1 text-sm text-neutral-600">
                    Prepaid weekly and monthly recurring plans align billing periods to these days. Payment protection
                    prefunds T-2 days before each charge.
                </p>
            </div>

            <div className="max-w-md space-y-4 rounded-lg border border-neutral-200 bg-white p-5 shadow-sm">
                <div>
                    <label
                        className="block text-xs font-medium uppercase tracking-wide text-neutral-500"
                        htmlFor="recurring-weekly-day"
                    >
                        Weekly billing day
                    </label>
                    <select
                        id="recurring-weekly-day"
                        className="mt-2 w-full rounded-lg border border-neutral-300 px-3 py-2 text-neutral-900"
                        value={String(form.data.recurring_billing_weekly_day)}
                        onChange={(e) =>
                            form.setData('recurring_billing_weekly_day', Number.parseInt(e.target.value, 10) || 3)
                        }
                        disabled={!canEdit}
                    >
                        {WEEKDAY_OPTIONS.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </select>
                    {form.errors.recurring_billing_weekly_day ? (
                        <p className="mt-2 text-sm text-red-600">{form.errors.recurring_billing_weekly_day}</p>
                    ) : null}
                </div>
                <div>
                    <label
                        className="block text-xs font-medium uppercase tracking-wide text-neutral-500"
                        htmlFor="recurring-monthly-day"
                    >
                        Monthly billing day (1–28)
                    </label>
                    <input
                        id="recurring-monthly-day"
                        type="number"
                        min={1}
                        max={28}
                        className="mt-2 w-full rounded-lg border border-neutral-300 px-3 py-2 text-neutral-900"
                        value={String(form.data.recurring_billing_monthly_day)}
                        onChange={(e) =>
                            form.setData(
                                'recurring_billing_monthly_day',
                                e.target.value === '' ? 28 : Number.parseInt(e.target.value, 10) || 28,
                            )
                        }
                        disabled={!canEdit}
                        readOnly={!canEdit}
                    />
                    {form.errors.recurring_billing_monthly_day ? (
                        <p className="mt-2 text-sm text-red-600">{form.errors.recurring_billing_monthly_day}</p>
                    ) : null}
                </div>
            </div>

            <div className="mt-8 mb-6 max-w-xl">
                <h2 className="text-lg font-semibold text-neutral-900">Pre-booking chat</h2>
                <p className="mt-1 text-sm text-neutral-600">
                    How long an open pre-booking note stays active after the last message (inactivity reset). The expiry
                    nudge is sent this many hours before it expires.
                </p>
            </div>

            <div className="max-w-md space-y-4 rounded-lg border border-neutral-200 bg-white p-5 shadow-sm">
                <div>
                    <label className="block text-xs font-medium uppercase tracking-wide text-neutral-500" htmlFor="pre-booking-hours">
                        Inactivity reset (hours)
                    </label>
                    <input
                        id="pre-booking-hours"
                        type="number"
                        min={1}
                        max={720}
                        className="mt-2 w-full rounded-lg border border-neutral-300 px-3 py-2 text-neutral-900"
                        value={String(form.data.pre_booking_inactivity_hours)}
                        onChange={(e) =>
                            form.setData(
                                'pre_booking_inactivity_hours',
                                e.target.value === '' ? 72 : Number.parseInt(e.target.value, 10) || 72,
                            )
                        }
                        disabled={!canEdit}
                        readOnly={!canEdit}
                    />
                </div>
                <div>
                    <label className="block text-xs font-medium uppercase tracking-wide text-neutral-500" htmlFor="pre-booking-nudge">
                        Expiry nudge (hours before)
                    </label>
                    <input
                        id="pre-booking-nudge"
                        type="number"
                        min={1}
                        max={168}
                        className="mt-2 w-full rounded-lg border border-neutral-300 px-3 py-2 text-neutral-900"
                        value={String(form.data.pre_booking_expiry_nudge_hours)}
                        onChange={(e) =>
                            form.setData(
                                'pre_booking_expiry_nudge_hours',
                                e.target.value === '' ? 12 : Number.parseInt(e.target.value, 10) || 12,
                            )
                        }
                        disabled={!canEdit}
                        readOnly={!canEdit}
                    />
                </div>
            </div>

            {canEdit ? (
                <button
                    type="button"
                    className="mt-6 rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white hover:opacity-90 disabled:opacity-50"
                    disabled={form.processing}
                    onClick={() => void onSave()}
                >
                    Save settings
                </button>
            ) : (
                <p className="mt-6 text-xs text-neutral-500">You do not have permission to update platform settings.</p>
            )}
        </AdminLayout>
    );
}
