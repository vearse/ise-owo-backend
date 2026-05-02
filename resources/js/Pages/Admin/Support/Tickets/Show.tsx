import { router, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

import StatusBadge from '@/components/admin/StatusBadge';
import AdminLayout from '@/Layouts/AdminLayout';

type TicketPayload = {
    uuid: string;
    category?: string | null;
    subject: string | null;
    body: string | null;
    status: string;
    admin_reply: string | null;
    admin_replied_at?: string | null;
    created_at?: string | null;
    updated_at?: string | null;
    user?: { id: number; name: string | null; phone: string | null } | null;
};

type TicketStatusOpt = { value: string; label: string };

export default function Show({ ticket, ticketStatuses }: { ticket: TicketPayload; ticketStatuses: TicketStatusOpt[] }) {
    const { data, setData, patch, processing, errors } = useForm({
        admin_reply: ticket.admin_reply ?? '',
        status: ticket.status,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        patch(`/admin/support/tickets/${ticket.uuid}`, {
            preserveScroll: true,
        });
    };

    return (
        <AdminLayout title="Ticket detail">
            <div className="mb-8 flex flex-wrap items-start justify-between gap-4 rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                <div>
                    <div className="mb-3 flex flex-wrap items-center gap-2">
                        <StatusBadge raw={ticket.status} />
                        <span className="rounded-full bg-neutral-100 px-2 py-0.5 text-[11px] font-semibold uppercase text-neutral-600">
                            {ticket.category ?? 'General'}
                        </span>
                    </div>
                    <h1 className="text-xl font-semibold tracking-tight text-neutral-950">{ticket.subject}</h1>
                    <p className="mt-2 text-xs text-neutral-600">
                        {ticket.user?.name ?? 'Anonymous'} · {ticket.user?.phone ?? ''}
                    </p>
                </div>
                <button
                    type="button"
                    className="text-xs font-semibold text-brand underline"
                    onClick={() => router.visit('/admin/support/tickets')}
                >
                    ← Back to list
                </button>
            </div>

            <div className="grid gap-8 lg:grid-cols-[minmax(0,520px)_1fr]">
                <article className="rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                    <p className="text-xs font-semibold uppercase tracking-wide text-neutral-500">Customer message</p>
                    <p className="mt-3 whitespace-pre-wrap text-sm text-neutral-800">{ticket.body}</p>
                </article>

                <form onSubmit={submit} className="flex flex-col gap-6 rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                    <div>
                        <label className="block text-xs font-semibold uppercase tracking-wide text-neutral-600">
                            Reply to customer (optional revision)
                        </label>
                        <textarea
                            className="mt-2 min-h-[180px] w-full rounded-xl border border-neutral-300 px-3 py-2 text-sm outline-none ring-brand/30 focus:border-brand focus:ring-2"
                            value={data.admin_reply}
                            onChange={(e) => setData('admin_reply', e.target.value)}
                        />
                        {errors.admin_reply ? <p className="mt-2 text-xs text-red-700">{errors.admin_reply}</p> : null}
                    </div>

                    <div className="max-w-xs">
                        <label className="block text-xs font-semibold uppercase tracking-wide text-neutral-600">Status</label>
                        <select
                            className="mt-2 w-full rounded-xl border border-neutral-300 px-3 py-2 text-sm capitalize"
                            value={data.status}
                            onChange={(e) => setData('status', e.target.value)}
                        >
                            {ticketStatuses.map((s) => (
                                <option key={s.value} value={s.value}>
                                    {s.label}
                                </option>
                            ))}
                        </select>
                        {errors.status ? <p className="mt-2 text-xs text-red-700">{errors.status}</p> : null}
                    </div>

                    {ticket.admin_replied_at ? (
                        <p className="text-xs text-neutral-600">Previously replied at {ticket.admin_replied_at}</p>
                    ) : null}

                    <button
                        type="submit"
                        disabled={processing}
                        className="w-fit rounded-lg bg-brand px-5 py-2 text-sm font-semibold text-white disabled:opacity-40"
                    >
                        {processing ? 'Saving…' : 'Save changes'}
                    </button>
                    {typeof errors.form === 'string' ? <p className="text-xs text-red-700">{errors.form}</p> : null}
                </form>
            </div>
        </AdminLayout>
    );
}
