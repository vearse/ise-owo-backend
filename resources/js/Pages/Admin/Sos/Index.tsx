import { Link, router } from '@inertiajs/react';

import AdminLayout from '@/Layouts/AdminLayout';

type LaravelPaginator<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

type Row = {
    uuid: string;
    started_at: string | null;
    role: string;
    last_latitude: string | null;
    last_longitude: string | null;
    last_accuracy: string | null;
    job: {
        id: number;
        uuid: string;
        title: string | null;
        status: string;
        customer?: { id: number; name?: string; phone?: string };
        artisan?: { id: number; name?: string; phone?: string };
    } | null;
    raised_by?: { id: number; name?: string; phone?: string };
};

export default function SosDeskIndex({ alertsPaginator }: { alertsPaginator: LaravelPaginator<Row> }) {
    return (
        <AdminLayout title="SOS alerts">
            <div className="mb-4 flex flex-wrap items-center gap-x-6 gap-y-2 text-sm">
                <Link href="/admin" className="font-semibold text-brand underline">
                    ← Dashboard
                </Link>
                <Link href="/admin/jobs" className="font-semibold text-brand underline">
                    All jobs
                </Link>
            </div>
            <p className="mb-4 text-sm text-neutral-600">Live safety sessions with no end time yet.</p>
            <div className="overflow-auto rounded-xl border border-neutral-200 bg-white shadow-sm">
                <table className="min-w-full divide-y divide-neutral-100 text-sm">
                    <thead className="bg-neutral-50 text-left text-[11px] font-semibold uppercase tracking-wide text-neutral-600">
                        <tr>
                            <th className="px-4 py-3">Started</th>
                            <th className="px-4 py-3">Job</th>
                            <th className="px-4 py-3">Raiser</th>
                            <th className="px-4 py-3">Last position</th>
                            <th className="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {alertsPaginator.data.map((row) => (
                            <tr key={row.uuid} className="hover:bg-neutral-50/70">
                                <td className="whitespace-nowrap px-4 py-3 text-xs text-neutral-700">
                                    {row.started_at ? new Date(row.started_at).toLocaleString() : '—'}
                                </td>
                                <td className="px-4 py-3">
                                    {row.job ? (
                                        <>
                                            <Link href={`/admin/jobs/${row.job.id}`} className="font-semibold text-brand hover:underline">
                                                {row.job.title ?? `#${row.job.id}`}
                                            </Link>
                                            <div className="text-[11px] text-neutral-500">{row.job.status}</div>
                                        </>
                                    ) : (
                                        '—'
                                    )}
                                </td>
                                <td className="px-4 py-3 text-xs">
                                    <span className="uppercase text-neutral-500">{row.role}</span>
                                    <div>{row.raised_by?.name ?? '—'}</div>
                                </td>
                                <td className="px-4 py-3 text-xs text-neutral-600">
                                    {row.last_latitude != null && row.last_longitude != null ? (
                                        <>
                                            <div className="mb-1 font-mono text-[11px] text-neutral-500">
                                                {row.last_latitude}, {row.last_longitude}
                                                {row.last_accuracy != null ? ` · ±${row.last_accuracy}m` : ''}
                                            </div>
                                            <a
                                                href={`https://www.google.com/maps?q=${row.last_latitude},${row.last_longitude}`}
                                                target="_blank"
                                                rel="noreferrer"
                                                className="text-brand underline"
                                            >
                                                Open map
                                            </a>
                                        </>
                                    ) : (
                                        '—'
                                    )}
                                </td>
                                <td className="px-4 py-3 text-right">
                                    <Link
                                        href={`/admin/sos/${row.uuid}`}
                                        prefetch
                                        className="inline-block rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-bold uppercase tracking-wide text-white hover:bg-rose-700"
                                    >
                                        Full detail
                                    </Link>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
            <div className="mt-4 flex items-center justify-between text-xs text-neutral-600">
                <span>
                    Page {alertsPaginator.current_page}/{alertsPaginator.last_page} ({alertsPaginator.total} open)
                </span>
                <div className="flex gap-2">
                    <button
                        type="button"
                        className="rounded border px-3 py-1 disabled:opacity-40"
                        disabled={!alertsPaginator.prev_page_url}
                        onClick={() =>
                            alertsPaginator.prev_page_url && router.get(alertsPaginator.prev_page_url!, {}, { preserveScroll: true })
                        }
                    >
                        Previous
                    </button>
                    <button
                        type="button"
                        className="rounded border px-3 py-1 disabled:opacity-40"
                        disabled={!alertsPaginator.next_page_url}
                        onClick={() =>
                            alertsPaginator.next_page_url && router.get(alertsPaginator.next_page_url!, {}, { preserveScroll: true })
                        }
                    >
                        Next
                    </button>
                </div>
            </div>
        </AdminLayout>
    );
}
