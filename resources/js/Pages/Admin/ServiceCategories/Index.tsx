
import { router } from '@inertiajs/react';

import AdminLayout from '@/Layouts/AdminLayout';

type LaravelPaginator<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
};

type Cat = {
    id: number;
    name: string;
    slug: string;
    is_active: boolean;
    services_count?: number;
};

export default function Index({ categoriesPaginator }: { categoriesPaginator: LaravelPaginator<Cat> }) {
    return (
        <AdminLayout title="Service categories">
            <p className="mb-4 max-w-xl text-sm text-neutral-700">
                Read-only catalogue surface for auditing categories bundled with downstream services counts. Structured CRUD can land on this route next.
            </p>
            <div className="overflow-auto rounded-xl border border-neutral-200 bg-white shadow-sm">
                <table className="min-w-full divide-y text-sm">
                    <thead className="bg-neutral-50 text-left text-[11px] font-semibold uppercase tracking-wide text-neutral-600">
                        <tr>
                            <th className="px-4 py-3">Name</th>
                            <th className="px-4 py-3">Slug</th>
                            <th className="px-4 py-3">Services</th>
                            <th className="px-4 py-3">Active</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-neutral-100">
                        {categoriesPaginator.data.map((row) => (
                            <tr key={row.id} className="hover:bg-neutral-50/70">
                                <td className="px-4 py-3 font-medium text-neutral-900">{row.name}</td>
                                <td className="px-4 py-3 text-neutral-700">{row.slug}</td>
                                <td className="px-4 py-3 tabular-nums text-neutral-800">{row.services_count ?? 0}</td>
                                <td className="px-4 py-3">
                                    <span
                                        className={`rounded-full px-2 py-0.5 text-xs font-semibold ${
                                            row.is_active ? 'bg-emerald-50 text-emerald-900' : 'bg-neutral-100 text-neutral-700'
                                        }`}
                                    >
                                        {row.is_active ? 'yes' : 'no'}
                                    </span>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
            <div className="mt-4 flex items-center justify-between text-xs text-neutral-600">
                <span>
                    Page {categoriesPaginator.current_page}/{categoriesPaginator.last_page} ({categoriesPaginator.total} rows)
                </span>
                <div className="flex gap-2">
                    <button
                        type="button"
                        className="rounded border bg-white px-3 py-1 disabled:opacity-40"
                        disabled={!categoriesPaginator.prev_page_url}
                        onClick={() =>
                            categoriesPaginator.prev_page_url && router.get(categoriesPaginator.prev_page_url!, {}, { preserveScroll: true })
                        }
                    >
                        Previous
                    </button>
                    <button
                        type="button"
                        className="rounded border bg-white px-3 py-1 disabled:opacity-40"
                        disabled={!categoriesPaginator.next_page_url}
                        onClick={() =>
                            categoriesPaginator.next_page_url && router.get(categoriesPaginator.next_page_url!, {}, { preserveScroll: true })
                        }
                    >
                        Next
                    </button>
                </div>
            </div>
        </AdminLayout>
    );
}
