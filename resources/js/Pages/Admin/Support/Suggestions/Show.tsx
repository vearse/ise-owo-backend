import { router, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

import StatusBadge from '@/components/admin/StatusBadge';
import AdminLayout from '@/Layouts/AdminLayout';

type Sug = {
    uuid: string;
    topic?: string | null;
    subject: string | null;
    message: string | null;
    status: string;
    admin_response: string | null;
    admin_responded_at?: string | null;
    created_at?: string | null;
    updated_at?: string | null;
    user?: { id: number; name: string | null };
};

export default function Show({ suggestion }: { suggestion: Sug }) {
    const { data, setData, patch, processing, errors } = useForm({
        admin_response: suggestion.admin_response ?? '',
    });

    const answered =
        suggestion.admin_response !== null && suggestion.admin_response !== undefined && suggestion.admin_response.trim() !== '';

    const submit = (e: FormEvent) => {
        e.preventDefault();
        patch(`/admin/support/suggestions/${suggestion.uuid}`, {
            preserveScroll: true,
        });
    };

    return (
        <AdminLayout title="Suggestion">
            <div className="mb-8 flex flex-wrap items-start justify-between gap-4 rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                <div>
                    <StatusBadge raw={suggestion.status} />
                    <h1 className="mt-3 text-xl font-semibold tracking-tight text-neutral-950">{suggestion.subject}</h1>
                    <p className="mt-1 text-xs text-neutral-600">{suggestion.topic}</p>
                    <p className="mt-4 text-xs text-neutral-600">{suggestion.user?.name ?? 'User'}</p>
                </div>
                <button
                    type="button"
                    className="text-xs font-semibold text-brand underline"
                    onClick={() => router.visit('/admin/support/suggestions')}
                >
                    ← Back
                </button>
            </div>

            <div className="grid gap-8 lg:grid-cols-[minmax(0,460px)_1fr]">
                <article className="rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                    <p className="text-xs font-semibold uppercase tracking-wide text-neutral-500">Message</p>
                    <p className="mt-3 whitespace-pre-wrap text-sm text-neutral-800">{suggestion.message}</p>
                </article>

                {answered ? (
                    <div className="rounded-xl border border-emerald-100 bg-emerald-50 p-5 text-sm shadow-sm">
                        <p className="font-semibold text-emerald-900">Admin reply</p>
                        <p className="mt-3 whitespace-pre-wrap text-emerald-950">{suggestion.admin_response}</p>
                        <p className="mt-4 text-xs text-emerald-800">{suggestion.admin_responded_at}</p>
                    </div>
                ) : (
                    <form onSubmit={submit} className="rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                        <label className="block text-xs font-semibold uppercase tracking-wide text-neutral-600">Your reply</label>
                        <textarea
                            className="mt-2 min-h-[180px] w-full rounded-xl border border-neutral-300 px-3 py-2 text-sm outline-none ring-brand/30 focus:border-brand focus:ring-2"
                            required
                            value={data.admin_response}
                            onChange={(e) => setData('admin_response', e.target.value)}
                        />
                        {errors.admin_response ? (
                            <p className="mt-2 text-xs text-red-700">{errors.admin_response}</p>
                        ) : null}
                        <button
                            type="submit"
                            disabled={processing}
                            className="mt-4 rounded-lg bg-brand px-5 py-2 text-sm font-semibold text-white disabled:opacity-40"
                        >
                            Submit answer
                        </button>
                    </form>
                )}
            </div>
        </AdminLayout>
    );
}
