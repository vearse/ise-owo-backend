import { useForm } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import { Eye, EyeOff } from 'lucide-react';

import AdminAuthLayout from '@/Layouts/AdminAuthLayout';

export default function Login() {
    const [hidden, setHidden] = useState(true);
    const form = useForm({
        email: '',
        password: '',
        remember: false,
    });

    const submitting = form.processing;
    const errorMessage = useMemo(() => form.errors.email ?? form.errors.password, [form.errors]);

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
                        form.post('/admin/login', { preserveScroll: true });
                    }}
                >
                    <div>
                        <label className="text-xs font-medium text-brand-light">Email</label>
                        <input
                            type="email"
                            value={form.data.email}
                            onChange={(event) => form.setData('email', event.target.value)}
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
                                value={form.data.password}
                                onChange={(event) => form.setData('password', event.target.value)}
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
                            checked={form.data.remember}
                            onChange={(event) => form.setData('remember', event.target.checked)}
                            className="rounded border-neutral-700 bg-neutral-950/60 text-[#1A6B4A] focus:ring-[#1A6B4A]"
                        />
                        Remember device
                    </label>
                    {errorMessage ? <p className="text-xs text-red-400">{errorMessage}</p> : null}
                    <button
                        type="submit"
                        disabled={submitting}
                        className="w-full rounded-lg bg-[#1A6B4A] py-3 text-sm font-semibold text-white transition hover:bg-[#134f37] disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        {submitting ? 'Signing in…' : 'Sign in to admin'}
                    </button>
                </form>
            </div>
        </AdminAuthLayout>
    );
}
