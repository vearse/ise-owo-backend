import { useForm, usePage } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import { Eye, EyeOff } from 'lucide-react';

import AdminAuthLayout from '@/Layouts/AdminAuthLayout';

type LoginPageProps = {
    otpRequired: boolean;
    otpPending: boolean;
    maskedEmail: string | null;
    flash?: {
        success?: string | null;
        error?: string | null;
    };
};

export default function Login({ otpRequired, otpPending, maskedEmail }: LoginPageProps) {
    const { flash } = usePage<LoginPageProps>().props;
    const [hidden, setHidden] = useState(true);

    const credentialsForm = useForm({
        email: '',
        password: '',
        remember: false,
        remember_device: false,
    });

    const otpForm = useForm({
        otp: '',
    });

    const submitting = credentialsForm.processing || otpForm.processing;
    const credentialError = useMemo(
        () => credentialsForm.errors.email ?? credentialsForm.errors.password,
        [credentialsForm.errors],
    );
    const otpError = useMemo(() => otpForm.errors.otp, [otpForm.errors]);

    if (otpPending) {
        return (
            <AdminAuthLayout>
                <div className="rounded-2xl border border-brand-light/20 bg-neutral-950/40 p-8 shadow-xl backdrop-blur">
                    <div className="mb-8 flex flex-col items-center text-center">
                        <div className="mb-4 flex h-14 items-center justify-center">
                            <img
                                src="/images/logo.png"
                                alt="Ise Owo"
                                className="h-12 w-auto max-w-[200px] object-contain"
                                width={200}
                                height={48}
                            />
                        </div>
                        <p className="text-xl font-semibold text-brand-light">Verify sign-in</p>
                        {maskedEmail ? (
                            <p className="mt-2 text-sm text-neutral-400">
                                Enter the 6-digit code sent to <span className="text-brand-light">{maskedEmail}</span>
                            </p>
                        ) : null}
                    </div>

                    {flash?.success ? <p className="mb-4 text-xs text-emerald-400">{flash.success}</p> : null}

                    <form
                        className="space-y-4"
                        onSubmit={(event) => {
                            event.preventDefault();
                            otpForm.post('/admin/login/verify-otp', { preserveScroll: true });
                        }}
                    >
                        <div>
                            <label className="text-xs font-medium text-brand-light">Sign-in code</label>
                            <input
                                type="text"
                                inputMode="numeric"
                                autoComplete="one-time-code"
                                value={otpForm.data.otp}
                                onChange={(event) => otpForm.setData('otp', event.target.value.replace(/\D/g, '').slice(0, 6))}
                                className="mt-1 w-full rounded-lg border border-neutral-700 bg-neutral-950/60 px-3 py-2 text-center text-lg tracking-[0.35em] text-neutral-50 outline-none focus:border-[#1A6B4A]"
                                placeholder="000000"
                                maxLength={6}
                                required
                            />
                        </div>
                        {otpError ? <p className="text-xs text-red-400">{otpError}</p> : null}
                        <button
                            type="submit"
                            disabled={submitting}
                            className="w-full rounded-lg bg-[#1A6B4A] py-3 text-sm font-semibold text-white transition hover:bg-[#134f37] disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {submitting ? 'Verifying…' : 'Verify and continue'}
                        </button>
                    </form>

                    <div className="mt-4 flex items-center justify-between gap-3 text-xs">
                        <button
                            type="button"
                            disabled={submitting}
                            onClick={() => otpForm.post('/admin/login/resend-otp', { preserveScroll: true })}
                            className="font-semibold text-brand-light hover:text-white disabled:opacity-60"
                        >
                            Resend code
                        </button>
                        <button
                            type="button"
                            disabled={submitting}
                            onClick={() => otpForm.post('/admin/login/cancel-otp', { preserveScroll: true })}
                            className="text-neutral-400 hover:text-neutral-200 disabled:opacity-60"
                        >
                            Back to sign in
                        </button>
                    </div>
                </div>
            </AdminAuthLayout>
        );
    }

    return (
        <AdminAuthLayout>
            <div className="rounded-2xl border border-brand-light/20 bg-neutral-950/40 p-8 shadow-xl backdrop-blur">
                <div className="mb-8 flex flex-col items-center text-center">
                    <div className="mb-4 flex h-14 items-center justify-center">
                        <img
                            src="/images/logo.png"
                            alt="Ise Owo"
                            className="h-12 w-auto max-w-[200px] object-contain"
                            width={200}
                            height={48}
                        />
                    </div>
                    <p className="text-xl font-semibold text-brand-light">Admin Portal</p>
                </div>
                <form
                    className="space-y-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        credentialsForm.post('/admin/login', { preserveScroll: true });
                    }}
                >
                    <div>
                        <label className="text-xs font-medium text-brand-light">Email</label>
                        <input
                            type="email"
                            value={credentialsForm.data.email}
                            onChange={(event) => credentialsForm.setData('email', event.target.value)}
                            autoComplete="username"
                            className="mt-1 w-full rounded-lg border border-neutral-700 bg-neutral-950/60 px-3 py-2 text-sm text-neutral-50 outline-none focus:border-[#1A6B4A]"
                            required
                        />
                    </div>
                    <div>
                        <label className="text-xs font-medium text-brand-light">Password</label>
                        <div className="relative mt-1">
                            <input
                                type={hidden ? 'password' : 'text'}
                                value={credentialsForm.data.password}
                                onChange={(event) => credentialsForm.setData('password', event.target.value)}
                                autoComplete="current-password"
                                className="w-full rounded-lg border border-neutral-700 bg-neutral-950/60 px-3 py-2 pr-11 text-sm text-neutral-50 outline-none focus:border-[#1A6B4A]"
                                required
                            />
                            <button
                                type="button"
                                onClick={() => setHidden((previous) => !previous)}
                                className="absolute right-2 top-1/2 -translate-y-1/2 rounded p-1 text-neutral-400 hover:bg-white/5"
                                aria-label={hidden ? 'Show password' : 'Hide password'}
                            >
                                {hidden ? (
                                    <Eye strokeWidth={1.8} className="h-4 w-4" />
                                ) : (
                                    <EyeOff strokeWidth={1.8} className="h-4 w-4" />
                                )}
                            </button>
                        </div>
                    </div>
                    <label className="flex items-center gap-2 text-xs text-brand-light">
                        <input
                            type="checkbox"
                            checked={credentialsForm.data.remember}
                            onChange={(event) => credentialsForm.setData('remember', event.target.checked)}
                            className="rounded border-neutral-700 bg-neutral-950/60 text-[#1A6B4A] focus:ring-[#1A6B4A]"
                        />
                        Remember session
                    </label>
                    {otpRequired ? (
                        <label className="flex items-center gap-2 text-xs text-brand-light">
                            <input
                                type="checkbox"
                                checked={credentialsForm.data.remember_device}
                                onChange={(event) => credentialsForm.setData('remember_device', event.target.checked)}
                                className="rounded border-neutral-700 bg-neutral-950/60 text-[#1A6B4A] focus:ring-[#1A6B4A]"
                            />
                            Remember this device (skip email code next time)
                        </label>
                    ) : null}
                    {credentialError ? <p className="text-xs text-red-400">{credentialError}</p> : null}
                    <button
                        type="submit"
                        disabled={submitting}
                        className="w-full rounded-lg bg-[#1A6B4A] py-3 text-sm font-semibold text-white transition hover:bg-[#134f37] disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        {submitting ? 'Signing in…' : otpRequired ? 'Continue' : 'Sign in to admin'}
                    </button>
                </form>
            </div>
        </AdminAuthLayout>
    );
}
