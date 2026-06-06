import PublicLayout from '@/Layouts/PublicLayout';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import { FormEvent } from 'react';

type ReasonOption = {
    value: string;
    label: string;
};

type PageProps = {
    reasons: ReasonOption[];
    supportEmail: string;
    flash?: {
        success?: string | null;
        error?: string | null;
    };
};

export default function DeleteAccount() {
    const { reasons, supportEmail, flash } = usePage<PageProps>().props;
    const successMessage = flash?.success ?? null;

    const form = useForm({
        phone: '',
        email: '',
        reason: '',
        comments: '',
        confirm: false,
        company: '',
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post('/delete-account', {
            preserveScroll: true,
            onSuccess: () => {
                if (!form.data.company) {
                    form.reset('phone', 'email', 'reason', 'comments', 'confirm');
                }
            },
        });
    };

    return (
        <PublicLayout>
            <Head title="Delete Your Account" />

            <div className="bg-white px-4 py-16 sm:px-6 lg:py-24">
                <div className="mx-auto w-full max-w-lg">
                    <div className="rounded-2xl border border-neutral-200 bg-white p-6 shadow-sm sm:p-8">
                        <h1 className="font-display text-3xl font-bold tracking-tight text-neutral-900">
                            Delete Your Account
                        </h1>

                        {successMessage ? (
                            <>
                                <div
                                    className="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900"
                                    role="status"
                                >
                                    {successMessage}
                                </div>
                                <p className="mt-4 text-sm leading-relaxed text-neutral-600">
                                    If you submitted this request by mistake, contact{' '}
                                    <a
                                        href={`mailto:${supportEmail}`}
                                        className="font-semibold text-brand hover:underline"
                                    >
                                        {supportEmail}
                                    </a>{' '}
                                    as soon as possible.
                                </p>
                            </>
                        ) : (
                            <>
                                <p className="mt-4 text-sm leading-relaxed text-neutral-600">
                                    Submitting this form queues your Ise Owo account for deletion within{' '}
                                    <strong className="font-semibold text-neutral-800">30 days</strong>. This includes
                                    your personal data, bookings, and profile information. This action is{' '}
                                    <strong className="font-semibold text-neutral-800">irreversible</strong> once
                                    processed.
                                </p>

                                <form onSubmit={submit} className="mt-8 space-y-5" noValidate>
                                    <div className="absolute left-[-9999px] h-px w-px overflow-hidden" aria-hidden>
                                        <label htmlFor="company">Company</label>
                                        <input
                                            type="text"
                                            id="company"
                                            name="company"
                                            tabIndex={-1}
                                            autoComplete="off"
                                            value={form.data.company}
                                            onChange={(e) => form.setData('company', e.target.value)}
                                        />
                                    </div>

                                    <div>
                                        <label htmlFor="phone" className="block text-sm font-semibold text-neutral-900">
                                            Registered Phone Number
                                        </label>
                                        <input
                                            id="phone"
                                            type="tel"
                                            inputMode="tel"
                                            autoComplete="tel"
                                            maxLength={32}
                                            placeholder="e.g. 08012345678"
                                            value={form.data.phone}
                                            onChange={(e) => form.setData('phone', e.target.value)}
                                            required
                                            className={`mt-1.5 w-full rounded-xl border px-3.5 py-3 text-sm text-neutral-900 outline-none transition focus:border-brand focus:ring-2 focus:ring-brand/20 ${
                                                form.errors.phone ? 'border-red-400' : 'border-neutral-200'
                                            }`}
                                        />
                                        {form.errors.phone ? (
                                            <p className="mt-1.5 text-xs text-red-700">{form.errors.phone}</p>
                                        ) : (
                                            <p className="mt-1.5 text-xs text-neutral-500">
                                                Use the mobile number linked to your Ise Owo account.
                                            </p>
                                        )}
                                    </div>

                                    <div>
                                        <label htmlFor="email" className="block text-sm font-semibold text-neutral-900">
                                            Email Address (optional)
                                        </label>
                                        <input
                                            id="email"
                                            type="email"
                                            autoComplete="email"
                                            maxLength={255}
                                            placeholder="you@example.com"
                                            value={form.data.email}
                                            onChange={(e) => form.setData('email', e.target.value)}
                                            className={`mt-1.5 w-full rounded-xl border px-3.5 py-3 text-sm text-neutral-900 outline-none transition focus:border-brand focus:ring-2 focus:ring-brand/20 ${
                                                form.errors.email ? 'border-red-400' : 'border-neutral-200'
                                            }`}
                                        />
                                        {form.errors.email ? (
                                            <p className="mt-1.5 text-xs text-red-700">{form.errors.email}</p>
                                        ) : (
                                            <p className="mt-1.5 text-xs text-neutral-500">
                                                Optional — helps us match your account if provided on your profile.
                                            </p>
                                        )}
                                    </div>

                                    <div>
                                        <label htmlFor="reason" className="block text-sm font-semibold text-neutral-900">
                                            Reason for deletion
                                        </label>
                                        <select
                                            id="reason"
                                            required
                                            value={form.data.reason}
                                            onChange={(e) => form.setData('reason', e.target.value)}
                                            className={`mt-1.5 w-full rounded-xl border bg-white px-3.5 py-3 text-sm text-neutral-900 outline-none transition focus:border-brand focus:ring-2 focus:ring-brand/20 ${
                                                form.errors.reason ? 'border-red-400' : 'border-neutral-200'
                                            }`}
                                        >
                                            <option value="" disabled>
                                                Select a reason…
                                            </option>
                                            {reasons.map((option) => (
                                                <option key={option.value} value={option.value}>
                                                    {option.label}
                                                </option>
                                            ))}
                                        </select>
                                        {form.errors.reason ? (
                                            <p className="mt-1.5 text-xs text-red-700">{form.errors.reason}</p>
                                        ) : null}
                                    </div>

                                    <div>
                                        <label
                                            htmlFor="comments"
                                            className="block text-sm font-semibold text-neutral-900"
                                        >
                                            Any additional comments
                                        </label>
                                        <textarea
                                            id="comments"
                                            maxLength={500}
                                            rows={4}
                                            placeholder="Optional — max 500 characters"
                                            value={form.data.comments}
                                            onChange={(e) => form.setData('comments', e.target.value)}
                                            className={`mt-1.5 w-full resize-y rounded-xl border px-3.5 py-3 text-sm text-neutral-900 outline-none transition focus:border-brand focus:ring-2 focus:ring-brand/20 ${
                                                form.errors.comments ? 'border-red-400' : 'border-neutral-200'
                                            }`}
                                        />
                                        {form.errors.comments ? (
                                            <p className="mt-1.5 text-xs text-red-700">{form.errors.comments}</p>
                                        ) : null}
                                    </div>

                                    <div className="flex items-start gap-3 pt-1">
                                        <input
                                            id="confirm"
                                            type="checkbox"
                                            checked={form.data.confirm}
                                            onChange={(e) => form.setData('confirm', e.target.checked)}
                                            className="mt-1 h-4 w-4 rounded border-neutral-300 text-brand focus:ring-brand"
                                        />
                                        <label htmlFor="confirm" className="text-sm leading-relaxed text-neutral-700">
                                            I understand this action is permanent and cannot be undone
                                        </label>
                                    </div>
                                    {form.errors.confirm ? (
                                        <p className="-mt-3 text-xs text-red-700">{form.errors.confirm}</p>
                                    ) : null}

                                    <button
                                        type="submit"
                                        disabled={form.processing}
                                        className="w-full rounded-xl bg-brand px-4 py-3.5 text-sm font-semibold text-white transition hover:bg-brand-dark disabled:cursor-not-allowed disabled:opacity-60"
                                    >
                                        {form.processing ? 'Submitting…' : 'Submit Deletion Request'}
                                    </button>
                                </form>
                            </>
                        )}

                        <p className="mt-8 text-center text-xs text-neutral-500">
                            &copy; {new Date().getFullYear()} Ise Owo &middot;{' '}
                            <Link href="/privacy-policy" className="font-medium text-brand hover:underline">
                                Privacy Policy
                            </Link>
                        </p>
                    </div>
                </div>
            </div>
        </PublicLayout>
    );
}
