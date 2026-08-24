import { useForm } from '@inertiajs/react';
import { type ReactNode, useEffect } from 'react';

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
    mobile_latest_version: string;
    mobile_require_latest: boolean;
    mobile_latest_version_default: string;
    job_status_options: JobStatusOption[];
    artisan_browse_card_section_header: string;
    artisan_browse_card_headlines: string[];
    artisan_browse_card_headline_rotate_hours: number;
    artisan_browse_card_promo_line_2: string;
    artisan_browse_card_promo_line_3: string;
    video_upload_max_mb: number;
    showcase_max_active: number;
    showcase_lifetime_hours: number;
    showcase_open: boolean;
    showcase_opens_at: string;
    canUpdate: boolean;
};

/** Convert ISO / server datetime into a value accepted by datetime-local inputs. */
function toDatetimeLocalValue(raw: string | null | undefined): string {
    const value = (raw ?? '').trim();
    if (!value) {
        return '';
    }
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) {
        // Already looks like YYYY-MM-DDTHH:mm
        return value.length >= 16 ? value.slice(0, 16) : value;
    }
    const pad = (n: number) => String(n).padStart(2, '0');
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

function SettingCard({
    title,
    description,
    children,
}: {
    title: string;
    description: string;
    children: ReactNode;
}) {
    return (
        <section className="flex h-full flex-col rounded-lg border border-neutral-200 bg-white p-5 shadow-sm">
            <h2 className="text-base font-semibold text-neutral-900">{title}</h2>
            <p className="mt-1 text-sm text-neutral-600">{description}</p>
            <div className="mt-4 flex-1">{children}</div>
        </section>
    );
}

function FieldLabel({ htmlFor, children }: { htmlFor: string; children: ReactNode }) {
    return (
        <label className="block text-xs font-medium uppercase tracking-wide text-neutral-500" htmlFor={htmlFor}>
            {children}
        </label>
    );
}

export default function Index({
    customer_booking_kyc_job_threshold,
    chat_open_at_job_status,
    fees_free_until,
    fees_promo_active,
    pre_booking_inactivity_hours,
    pre_booking_expiry_nudge_hours,
    recurring_billing_weekly_day,
    recurring_billing_monthly_day,
    mobile_latest_version,
    mobile_require_latest,
    mobile_latest_version_default,
    job_status_options,
    artisan_browse_card_section_header,
    artisan_browse_card_headlines,
    artisan_browse_card_headline_rotate_hours,
    artisan_browse_card_promo_line_2,
    artisan_browse_card_promo_line_3,
    video_upload_max_mb,
    showcase_max_active,
    showcase_lifetime_hours,
    showcase_open,
    showcase_opens_at,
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
        mobile_latest_version: mobile_latest_version,
        mobile_require_latest: mobile_require_latest,
        artisan_browse_card_section_header: artisan_browse_card_section_header,
        artisan_browse_card_headlines: artisan_browse_card_headlines.join('\n'),
        artisan_browse_card_headline_rotate_hours: artisan_browse_card_headline_rotate_hours,
        artisan_browse_card_promo_line_2: artisan_browse_card_promo_line_2,
        artisan_browse_card_promo_line_3: artisan_browse_card_promo_line_3,
        video_upload_max_mb: video_upload_max_mb,
        showcase_max_active: showcase_max_active,
        showcase_lifetime_hours: showcase_lifetime_hours,
        showcase_open: showcase_open,
        showcase_opens_at: showcase_opens_at,
    });

    useEffect(() => {
        form.setData('customer_booking_kyc_job_threshold', customer_booking_kyc_job_threshold);
        form.setData('chat_open_at_job_status', chat_open_at_job_status);
        form.setData('fees_free_until', fees_free_until);
        form.setData('pre_booking_inactivity_hours', pre_booking_inactivity_hours);
        form.setData('pre_booking_expiry_nudge_hours', pre_booking_expiry_nudge_hours);
        form.setData('recurring_billing_weekly_day', recurring_billing_weekly_day);
        form.setData('recurring_billing_monthly_day', recurring_billing_monthly_day);
        form.setData('mobile_latest_version', mobile_latest_version);
        form.setData('mobile_require_latest', mobile_require_latest);
        form.setData('artisan_browse_card_section_header', artisan_browse_card_section_header);
        form.setData('artisan_browse_card_headlines', artisan_browse_card_headlines.join('\n'));
        form.setData('artisan_browse_card_headline_rotate_hours', artisan_browse_card_headline_rotate_hours);
        form.setData('artisan_browse_card_promo_line_2', artisan_browse_card_promo_line_2);
        form.setData('artisan_browse_card_promo_line_3', artisan_browse_card_promo_line_3);
        form.setData('video_upload_max_mb', video_upload_max_mb);
        form.setData('showcase_max_active', showcase_max_active);
        form.setData('showcase_lifetime_hours', showcase_lifetime_hours);
        form.setData('showcase_open', showcase_open);
        form.setData('showcase_opens_at', showcase_opens_at);
    }, [
        customer_booking_kyc_job_threshold,
        chat_open_at_job_status,
        fees_free_until,
        pre_booking_inactivity_hours,
        pre_booking_expiry_nudge_hours,
        recurring_billing_weekly_day,
        recurring_billing_monthly_day,
        mobile_latest_version,
        mobile_require_latest,
        artisan_browse_card_section_header,
        artisan_browse_card_headlines,
        artisan_browse_card_headline_rotate_hours,
        artisan_browse_card_promo_line_2,
        artisan_browse_card_promo_line_3,
        video_upload_max_mb,
        showcase_max_active,
        showcase_lifetime_hours,
        showcase_open,
        showcase_opens_at,
    ]);

    const onSave = () => {
        form.patch('/admin/settings', { preserveScroll: true });
    };

    const inputClass =
        'mt-2 w-full rounded-lg border border-neutral-300 px-3 py-2 text-neutral-900 disabled:bg-neutral-50';

    return (
        <AdminLayout title="Platform settings">
            <div className="mb-6 max-w-4xl">
                <h1 className="text-lg font-semibold text-neutral-900">Platform settings</h1>
                <p className="mt-1 text-sm text-neutral-600">
                    Configure customer gates, chat, fees, recurring pay schedules, and mobile app updates.
                </p>
            </div>

            <div className="grid max-w-5xl gap-6 md:grid-cols-2">
                <SettingCard
                    title="Customer booking & verification"
                    description="After this many completed jobs as a booker, customers must verify NIN and complete profile basics before another booking."
                >
                    <FieldLabel htmlFor="kyc-threshold">Completed jobs before verification required</FieldLabel>
                    <input
                        id="kyc-threshold"
                        type="number"
                        min={0}
                        max={500}
                        className={inputClass}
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
                </SettingCard>

                <SettingCard
                    title="In-app chat"
                    description="Messaging opens once a booking reaches this status (or any later active status). Default is Accepted."
                >
                    <FieldLabel htmlFor="chat-status">Open chat at job status</FieldLabel>
                    <select
                        id="chat-status"
                        className={inputClass}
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
                </SettingCard>

                <SettingCard
                    title="Fees promotion"
                    description="Booking fee (customer) and service fee (artisan) are waived through this date, inclusive. Normal fees apply from the following day."
                >
                    <FieldLabel htmlFor="fees-free-until">Fees free until</FieldLabel>
                    <input
                        id="fees-free-until"
                        type="date"
                        className={inputClass}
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
                </SettingCard>

                <SettingCard
                    title="Recurring booking pay schedule"
                    description="Weekly and monthly recurring plans charge customers and pay artisans on these days. Payment protection prefunds T-2 days before each charge."
                >
                    <div className="space-y-4">
                        <div>
                            <FieldLabel htmlFor="recurring-weekly-day">Weekly pay / withdrawal day</FieldLabel>
                            <select
                                id="recurring-weekly-day"
                                className={inputClass}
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
                            <FieldLabel htmlFor="recurring-monthly-day">Monthly pay / withdrawal day (1–28)</FieldLabel>
                            <input
                                id="recurring-monthly-day"
                                type="number"
                                min={1}
                                max={28}
                                className={inputClass}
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
                </SettingCard>

                <SettingCard
                    title="Pre-booking chat"
                    description="How long an open pre-booking note stays active after the last message. The expiry nudge is sent before it expires."
                >
                    <div className="space-y-4">
                        <div>
                            <FieldLabel htmlFor="pre-booking-hours">Inactivity reset (hours)</FieldLabel>
                            <input
                                id="pre-booking-hours"
                                type="number"
                                min={1}
                                max={720}
                                className={inputClass}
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
                            <FieldLabel htmlFor="pre-booking-nudge">Expiry nudge (hours before)</FieldLabel>
                            <input
                                id="pre-booking-nudge"
                                type="number"
                                min={1}
                                max={168}
                                className={inputClass}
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
                </SettingCard>

                <SettingCard
                    title="Mobile app version"
                    description={`Latest store version users should run. Env default is ${mobile_latest_version_default}. When "Require latest" is on, outdated apps see an update prompt (users can still dismiss).`}
                >
                    <div className="space-y-4">
                        <div>
                            <FieldLabel htmlFor="mobile-latest-version">Latest app version</FieldLabel>
                            <input
                                id="mobile-latest-version"
                                type="text"
                                inputMode="decimal"
                                placeholder="1.1.3"
                                className={inputClass}
                                value={form.data.mobile_latest_version}
                                onChange={(e) => form.setData('mobile_latest_version', e.target.value.trim())}
                                disabled={!canEdit}
                                readOnly={!canEdit}
                            />
                            {form.errors.mobile_latest_version ? (
                                <p className="mt-2 text-sm text-red-600">{form.errors.mobile_latest_version}</p>
                            ) : null}
                        </div>
                        <label className="flex cursor-pointer items-start gap-3 rounded-lg border border-neutral-200 bg-neutral-50 px-3 py-3">
                            <input
                                type="checkbox"
                                className="mt-0.5 h-4 w-4 rounded border-neutral-300 text-brand focus:ring-brand"
                                checked={form.data.mobile_require_latest}
                                onChange={(e) => form.setData('mobile_require_latest', e.target.checked)}
                                disabled={!canEdit}
                            />
                            <span>
                                <span className="block text-sm font-medium text-neutral-900">Require latest version</span>
                                <span className="mt-0.5 block text-xs text-neutral-600">
                                    Prompt users on older builds to update from the App Store or Play Store.
                                </span>
                            </span>
                        </label>
                        {form.errors.mobile_require_latest ? (
                            <p className="text-sm text-red-600">{form.errors.mobile_require_latest}</p>
                        ) : null}
                    </div>
                </SettingCard>

                <SettingCard
                    title="Artisan home browse card"
                    description="Copy shown on the artisan dashboard card that encourages switching to customer mode. Headlines rotate on the interval below. Promo line 1 (“Book another service and earn rewards”) is fixed in the app."
                >
                    <div className="space-y-4">
                        <div>
                            <FieldLabel htmlFor="browse-section-header">Section header</FieldLabel>
                            <input
                                id="browse-section-header"
                                type="text"
                                maxLength={120}
                                className={inputClass}
                                value={form.data.artisan_browse_card_section_header}
                                onChange={(e) => form.setData('artisan_browse_card_section_header', e.target.value)}
                                disabled={!canEdit}
                                readOnly={!canEdit}
                            />
                            {form.errors.artisan_browse_card_section_header ? (
                                <p className="mt-2 text-sm text-red-600">{form.errors.artisan_browse_card_section_header}</p>
                            ) : null}
                        </div>
                        <div>
                            <FieldLabel htmlFor="browse-headlines">Rotating headlines (one per line, max 10)</FieldLabel>
                            <textarea
                                id="browse-headlines"
                                rows={4}
                                className={inputClass}
                                value={form.data.artisan_browse_card_headlines}
                                onChange={(e) => form.setData('artisan_browse_card_headlines', e.target.value)}
                                disabled={!canEdit}
                                readOnly={!canEdit}
                            />
                            {form.errors.artisan_browse_card_headlines ? (
                                <p className="mt-2 text-sm text-red-600">{form.errors.artisan_browse_card_headlines}</p>
                            ) : null}
                        </div>
                        <div>
                            <FieldLabel htmlFor="browse-rotate-hours">Headline rotate interval (hours)</FieldLabel>
                            <input
                                id="browse-rotate-hours"
                                type="number"
                                min={1}
                                max={168}
                                className={inputClass}
                                value={String(form.data.artisan_browse_card_headline_rotate_hours)}
                                onChange={(e) =>
                                    form.setData(
                                        'artisan_browse_card_headline_rotate_hours',
                                        e.target.value === '' ? 24 : Number.parseInt(e.target.value, 10) || 24,
                                    )
                                }
                                disabled={!canEdit}
                                readOnly={!canEdit}
                            />
                            {form.errors.artisan_browse_card_headline_rotate_hours ? (
                                <p className="mt-2 text-sm text-red-600">
                                    {form.errors.artisan_browse_card_headline_rotate_hours}
                                </p>
                            ) : null}
                        </div>
                        <div>
                            <FieldLabel htmlFor="browse-promo-2">Promo line 2</FieldLabel>
                            <input
                                id="browse-promo-2"
                                type="text"
                                maxLength={120}
                                className={inputClass}
                                value={form.data.artisan_browse_card_promo_line_2}
                                onChange={(e) => form.setData('artisan_browse_card_promo_line_2', e.target.value)}
                                disabled={!canEdit}
                                readOnly={!canEdit}
                            />
                            {form.errors.artisan_browse_card_promo_line_2 ? (
                                <p className="mt-2 text-sm text-red-600">{form.errors.artisan_browse_card_promo_line_2}</p>
                            ) : null}
                        </div>
                        <div>
                            <FieldLabel htmlFor="browse-promo-3">Promo line 3</FieldLabel>
                            <input
                                id="browse-promo-3"
                                type="text"
                                maxLength={120}
                                className={inputClass}
                                value={form.data.artisan_browse_card_promo_line_3}
                                onChange={(e) => form.setData('artisan_browse_card_promo_line_3', e.target.value)}
                                disabled={!canEdit}
                                readOnly={!canEdit}
                            />
                            {form.errors.artisan_browse_card_promo_line_3 ? (
                                <p className="mt-2 text-sm text-red-600">{form.errors.artisan_browse_card_promo_line_3}</p>
                            ) : null}
                        </div>
                    </div>
                </SettingCard>

                <SettingCard
                    title="Video uploads"
                    description="Maximum size for artisan showcase and other direct video uploads (Bunny Stream). Default is 100 MB. Showcase active limit can be 1 or 2."
                >
                    <FieldLabel htmlFor="video-upload-max-mb">Max upload size (MB)</FieldLabel>
                    <input
                        id="video-upload-max-mb"
                        type="number"
                        min={1}
                        max={500}
                        className={inputClass}
                        value={String(form.data.video_upload_max_mb)}
                        onChange={(e) =>
                            form.setData(
                                'video_upload_max_mb',
                                e.target.value === '' ? 100 : Number.parseInt(e.target.value, 10) || 100,
                            )
                        }
                        disabled={!canEdit}
                        readOnly={!canEdit}
                    />
                    {form.errors.video_upload_max_mb ? (
                        <p className="mt-2 text-sm text-red-600">{form.errors.video_upload_max_mb}</p>
                    ) : null}
                    <div className="mt-4">
                        <FieldLabel htmlFor="showcase-max-active">Max active showcase videos</FieldLabel>
                        <input
                            id="showcase-max-active"
                            type="number"
                            min={1}
                            max={2}
                            className={inputClass}
                            value={String(form.data.showcase_max_active)}
                            onChange={(e) =>
                                form.setData(
                                    'showcase_max_active',
                                    e.target.value === '' ? 1 : Number.parseInt(e.target.value, 10) || 1,
                                )
                            }
                            disabled={!canEdit}
                            readOnly={!canEdit}
                        />
                        {form.errors.showcase_max_active ? (
                            <p className="mt-2 text-sm text-red-600">{form.errors.showcase_max_active}</p>
                        ) : null}
                    </div>
                    <div className="mt-4">
                        <FieldLabel htmlFor="showcase-lifetime-hours">Showcase lifetime (hours)</FieldLabel>
                        <input
                            id="showcase-lifetime-hours"
                            type="number"
                            min={1}
                            max={720}
                            className={inputClass}
                            value={String(form.data.showcase_lifetime_hours)}
                            onChange={(e) =>
                                form.setData(
                                    'showcase_lifetime_hours',
                                    e.target.value === '' ? 72 : Number.parseInt(e.target.value, 10) || 72,
                                )
                            }
                            disabled={!canEdit}
                            readOnly={!canEdit}
                        />
                        <p className="mt-1 text-xs text-neutral-500">
                            How long a live showcase stays on the feed before moving to portfolio (default 72).
                        </p>
                        {form.errors.showcase_lifetime_hours ? (
                            <p className="mt-2 text-sm text-red-600">{form.errors.showcase_lifetime_hours}</p>
                        ) : null}
                    </div>
                    <div className="mt-4 rounded-lg border border-neutral-200 bg-neutral-50 p-3">
                        <label className="flex items-center gap-3">
                            <input
                                type="checkbox"
                                className="h-4 w-4 rounded border-neutral-300 text-brand focus:ring-brand"
                                checked={Boolean(form.data.showcase_open)}
                                onChange={(e) => form.setData('showcase_open', e.target.checked)}
                                disabled={!canEdit}
                            />
                            <span className="text-sm font-semibold text-neutral-900">
                                Showcase is open for artisans
                            </span>
                        </label>
                        <p className="mt-2 text-xs text-neutral-500">
                            When off, artisans will not see Showcase on mobile and cannot publish new clips.
                        </p>
                        {form.errors.showcase_open ? (
                            <p className="mt-2 text-sm text-red-600">{form.errors.showcase_open}</p>
                        ) : null}
                        <div className="mt-3">
                            <FieldLabel htmlFor="showcase-opens-at">Opens at (optional)</FieldLabel>
                            <input
                                id="showcase-opens-at"
                                type="datetime-local"
                                className={inputClass}
                                value={toDatetimeLocalValue(form.data.showcase_opens_at)}
                                onChange={(e) => form.setData('showcase_opens_at', e.target.value)}
                                disabled={!canEdit}
                                readOnly={!canEdit}
                            />
                            <p className="mt-1 text-xs text-neutral-500">
                                If set in the future while Showcase is enabled, artisans stay locked out until this
                                time. Clear the field for no schedule.
                            </p>
                            {form.errors.showcase_opens_at ? (
                                <p className="mt-2 text-sm text-red-600">{form.errors.showcase_opens_at}</p>
                            ) : null}
                            {canEdit && form.data.showcase_opens_at ? (
                                <button
                                    type="button"
                                    className="mt-2 text-xs font-semibold text-brand hover:underline"
                                    onClick={() => form.setData('showcase_opens_at', '')}
                                >
                                    Clear open time
                                </button>
                            ) : null}
                        </div>
                    </div>
                </SettingCard>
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
