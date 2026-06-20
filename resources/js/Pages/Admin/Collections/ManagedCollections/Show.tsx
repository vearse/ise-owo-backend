import { router, useForm } from '@inertiajs/react';
import { FormEvent } from 'react';

import StatusBadge from '@/components/admin/StatusBadge';
import AdminLayout from '@/Layouts/AdminLayout';
import { useAdminCan } from '@/hooks/useAdminCan';

import { BundleDetailSections } from '../UserBundles/Show';

type BundlePayload = {
    uuid: string;
    name: string;
    description: string | null;
    status: string;
    status_label: string;
    managed_by_platform: boolean;
    enable_customer_tracking: boolean;
    internal_notes: string | null;
    event_scheduled_date: string | null;
    event_scheduled_time: string | null;
    created_at: string | null;
    customer?: { id: number; name: string; phone: string } | null;
    template?: { id: number; name: string; slug: string } | null;
    tier?: { id: number; name: string; price: string } | null;
    location: { label?: string | null; street_address?: string | null };
    items: Array<{
        id: number;
        step_order: number;
        is_enabled: boolean;
        scheduled_date: string | null;
        scheduled_time: string | null;
        service?: { id: number; name: string };
        job?: { id: number; uuid: string; title: string | null; status: string } | null;
    }>;
    jobs: Array<{ id: number; uuid: string; title: string | null; status: string }>;
};

export default function Show({ bundle }: { bundle: BundlePayload }) {
    const canUpdate = useAdminCan('collections.manage') || useAdminCan('jobs.override');
    const notesForm = useForm({ internal_notes: bundle.internal_notes ?? '' });

    const submitNotes = (e: FormEvent) => {
        e.preventDefault();
        notesForm.patch(`/admin/collections/managed/${bundle.uuid}/notes`, { preserveScroll: true });
    };

    return (
        <AdminLayout title={bundle.name}>
            <div className="mb-6 flex flex-wrap items-start justify-between gap-4 rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                <div>
                    <div className="mb-2 flex flex-wrap items-center gap-2">
                        <StatusBadge raw={bundle.status} />
                        <span className="rounded-full bg-brand/10 px-2 py-0.5 text-[11px] font-bold uppercase text-brand">Ise Owo managed</span>
                    </div>
                    <h1 className="text-xl font-semibold text-neutral-950">{bundle.name}</h1>
                    <p className="mt-1 text-xs text-neutral-600">
                        {bundle.customer?.name ?? '—'} · {bundle.customer?.phone ?? ''}
                    </p>
                </div>
                <button type="button" className="text-xs font-semibold text-brand underline" onClick={() => router.visit('/admin/collections/managed')}>
                    ← Back to list
                </button>
            </div>

            <form onSubmit={submitNotes} className="mb-6 rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                <h2 className="text-sm font-semibold uppercase tracking-wide text-neutral-600">Internal notes</h2>
                <textarea
                    className="mt-3 min-h-[120px] w-full rounded-xl border border-neutral-300 px-3 py-2 text-sm"
                    value={notesForm.data.internal_notes}
                    disabled={!canUpdate || notesForm.processing}
                    onChange={(e) => notesForm.setData('internal_notes', e.target.value)}
                />
                {canUpdate ? (
                    <button type="submit" disabled={notesForm.processing} className="mt-3 rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white hover:opacity-90 disabled:opacity-50">
                        Save notes
                    </button>
                ) : (
                    <p className="mt-3 text-xs text-neutral-500">Read-only · requires jobs.override</p>
                )}
            </form>

            <BundleDetailSections bundle={bundle} />
        </AdminLayout>
    );
}
