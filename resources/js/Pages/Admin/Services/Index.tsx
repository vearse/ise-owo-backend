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

type ServiceRow = {
    id: number;
    name: string;
    price?: string | number | null;
    catalog_group_label?: string | null;
    catalog_group_key?: string | null;
    category?: { name?: string | null; group?: string | null } | null;
};

export default function Index({ servicesPaginator }: { servicesPaginator: LaravelPaginator<ServiceRow> }) {
    return (
        <AdminLayout title="Service catalog">
            <div className="rounded-xl border border-neutral-200 bg-white shadow-sm">
                <table className="min-w-full divide-y text-sm">
                    <thead className="bg-neutral-50 text-left text-[11px] font-semibold uppercase tracking-wide text-neutral-600">
                        <tr>
                            <th className="px-4 py-3">Group</th>
                            <th className="px-4 py-3">Service</th>
                            <th className="px-4 py-3">Category</th>
                            <th className="px-4 py-3 text-right">Catalogue ₦</th>
                            <th className="px-4 py-3 text-right">Tools</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {servicesPaginator.data.map((row) => (
                            <tr key={row.id}>
                                <td className="px-4 py-3 text-xs text-neutral-600">{row.catalog_group_label ?? '—'}</td>
                                <td className="px-4 py-3 font-semibold">{row.name}</td>
                                <td className="px-4 py-3 text-xs">{row.category?.name ?? '—'}</td>
                                <td className="px-4 py-3 text-right text-xs">{row.price ?? '—'}</td>
                                <td className="px-4 py-3 text-right text-xs">
                                    <Link href={`/admin/services/${row.id}/tools`} className="font-semibold text-brand hover:underline">
                                        Manage
                                    </Link>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
            <div className="mt-4 flex justify-between text-xs text-neutral-600">
                <span>
                    Page {servicesPaginator.current_page}/{servicesPaginator.last_page}
                </span>
                <div className="flex gap-2">
                    <button
                        type="button"
                        disabled={!servicesPaginator.prev_page_url}
                        className="rounded border px-3 py-1 disabled:opacity-40"
                        onClick={() =>
                            servicesPaginator.prev_page_url && router.get(servicesPaginator.prev_page_url!, {}, { preserveScroll: true })
                        }
                    >
                        Prev
                    </button>
                    <button
                        type="button"
                        disabled={!servicesPaginator.next_page_url}
                        className="rounded border px-3 py-1 disabled:opacity-40"
                        onClick={() =>
                            servicesPaginator.next_page_url && router.get(servicesPaginator.next_page_url!, {}, { preserveScroll: true })
                        }
                    >
                        Next
                    </button>
                </div>
            </div>
        </AdminLayout>
    );
}
