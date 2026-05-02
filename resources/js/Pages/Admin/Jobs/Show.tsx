import { Link } from '@inertiajs/react';

import AdminLayout from '@/Layouts/AdminLayout';

function stringifyStatus(raw: unknown): string {
    if (raw && typeof raw === 'object' && 'value' in raw) {
        return String((raw as { value?: unknown }).value ?? '');
    }
    return String(raw ?? '');
}

export default function Show({ job }: { job: Record<string, unknown> }) {
    return (
        <AdminLayout title={(job.title as string) ?? `Job ${job.id ?? ''}`}>
            <div className="mb-4 flex items-center gap-4 text-sm">
                <Link href="/admin/jobs" className="font-semibold text-brand underline">
                    ← Jobs
                </Link>
                <span className="text-xs uppercase text-neutral-500">UUID · {(job.uuid as string) ?? '—'}</span>
            </div>
            <div className="grid gap-4 rounded-xl border border-neutral-200 bg-white p-6 shadow-sm lg:grid-cols-2">
                <dl className="space-y-3 text-xs text-neutral-700">
                    <Row label="Status" value={stringifyStatus(job.status)} />
                    <Row label="Customer" value={(job.customer as { name?: string })?.name ?? '—'} />
                    <Row label="Artisan" value={(job.artisan as { name?: string })?.name ?? 'Assigning'} />
                    <Row label="Location" value={[(job.area as string) ?? '', (job.street_address as string) ?? ''].join(' · ')} />
                </dl>
                <dl className="space-y-3 text-xs text-neutral-700">
                    <Row label="Agreed price" value={job.agreed_price ? `₦${String(job.agreed_price)}` : '—'} />
                    <Row label="Scheduled at" value={job.scheduled_at ? new Date(job.scheduled_at as string).toLocaleString() : '—'} />
                    <Row label="Completed at" value={job.completed_at ? new Date(job.completed_at as string).toLocaleString() : '—'} />
                </dl>
            </div>
        </AdminLayout>
    );
}

function Row({ label, value }: { label: string; value: string }) {
    return (
        <div>
            <dt className="text-[11px] font-semibold uppercase text-neutral-500">{label}</dt>
            <dd className="text-sm">{value}</dd>
        </div>
    );
}
