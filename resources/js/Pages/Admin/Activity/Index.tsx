import { router } from '@inertiajs/react';

import AdminLayout from '@/Layouts/AdminLayout';

type LaravelPaginator<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

export default function Index({ activitiesPaginator }: { activitiesPaginator: LaravelPaginator<Record<string, unknown>> }) {
    return (
        <AdminLayout title="Activity log">
            <div className="overflow-auto rounded-xl border border-neutral-200 bg-white">
                <table className="min-w-full divide-y text-xs">
                    <thead className="bg-neutral-50 text-left font-semibold uppercase tracking-wide text-neutral-600">
                        <tr>
                            <th className="px-3 py-3">Who</th>
                            <th className="px-3 py-3">Event</th>
                            <th className="px-3 py-3">Target</th>
                            <th className="px-3 py-3 text-right">When</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y text-neutral-800">
                        {activitiesPaginator.data.map((row) => (
                            <tr key={(row.id as number) ?? 0}>
                                <td className="px-3 py-3">{String(row.causer_id ?? '') || 'system'}</td>
                                <td className="px-3 py-3">{String(row.description ?? '')}</td>
                                <td className="px-3 py-3">{String(row.subject_type ?? '')}</td>
                                <td className="px-3 py-3 text-right">
                                    {(row.created_at as string | undefined)?.replace('T', ' ').slice(0, 19) ?? '—'}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
            <div className="mt-4 flex justify-between text-[11px] text-neutral-600">
                <span>
                    Page {activitiesPaginator.current_page}/{activitiesPaginator.last_page}
                </span>
                <div className="flex gap-2">
                    <button
                        type="button"
                        className="rounded border px-2 py-1 disabled:opacity-40"
                        disabled={!activitiesPaginator.prev_page_url}
                        onClick={() =>
                            activitiesPaginator.prev_page_url && router.get(activitiesPaginator.prev_page_url!, {}, { preserveScroll: true })
                        }
                    >
                        Prev
                    </button>
                    <button
                        type="button"
                        className="rounded border px-2 py-1 disabled:opacity-40"
                        disabled={!activitiesPaginator.next_page_url}
                        onClick={() =>
                            activitiesPaginator.next_page_url && router.get(activitiesPaginator.next_page_url!, {}, { preserveScroll: true })
                        }
                    >
                        Next
                    </button>
                </div>
            </div>
        </AdminLayout>
    );
}
