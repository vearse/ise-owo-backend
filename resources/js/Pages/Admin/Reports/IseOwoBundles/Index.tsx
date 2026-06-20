import { Link } from '@inertiajs/react';

import AdminLayout from '@/Layouts/AdminLayout';
import StatusBadge from '@/components/admin/StatusBadge';

type CollectionRow = {
    id: number;
    slug: string;
    name: string;
    description: string | null;
    group_label: string;
    is_active: boolean;
    services_count: number;
    tiers_count: number;
    sort_order: number;
};

export default function Index({ collections }: { collections: CollectionRow[] }) {
    return (
        <AdminLayout title="Ise Owo bundles">
            <div className="mb-6 rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
                <h1 className="text-lg font-semibold text-neutral-900">Platform bundle templates</h1>
                <p className="mt-1 max-w-2xl text-sm text-neutral-600">
                    Curated multi-service bundles shown to customers when creating a collection. Manage services and
                    visibility for each template.
                </p>
            </div>

            <div className="overflow-auto rounded-xl border border-neutral-200 bg-white shadow-sm">
                <table className="min-w-full divide-y divide-neutral-100 text-sm">
                    <thead className="sticky top-0 bg-neutral-50 text-left text-[11px] font-semibold uppercase tracking-wide text-neutral-600">
                        <tr>
                            <th className="px-4 py-3">Bundle</th>
                            <th className="px-4 py-3">Group</th>
                            <th className="px-4 py-3">Services</th>
                            <th className="px-4 py-3">Tiers</th>
                            <th className="px-4 py-3">Status</th>
                            <th className="px-4 py-3 text-right"></th>
                        </tr>
                    </thead>
                    <tbody className="divide-y divide-neutral-100">
                        {collections.map((row) => (
                            <tr key={row.id} className="hover:bg-neutral-50/70">
                                <td className="max-w-[320px] px-4 py-3">
                                    <p className="font-semibold text-neutral-900">{row.name}</p>
                                    <p className="mt-0.5 line-clamp-2 text-xs text-neutral-500">{row.description ?? '—'}</p>
                                    <p className="mt-1 font-mono text-[10px] text-neutral-400">{row.slug}</p>
                                </td>
                                <td className="px-4 py-3 text-xs text-neutral-700">{row.group_label}</td>
                                <td className="px-4 py-3 text-xs text-neutral-700">{row.services_count}</td>
                                <td className="px-4 py-3 text-xs text-neutral-700">{row.tiers_count}</td>
                                <td className="px-4 py-3">
                                    <StatusBadge raw={row.is_active ? 'active' : 'inactive'} />
                                </td>
                                <td className="whitespace-nowrap px-4 py-3 text-right">
                                    <Link
                                        href={`/admin/reports/ise-owo-bundles/${row.id}`}
                                        className="text-xs font-semibold text-brand hover:underline"
                                    >
                                        Manage
                                    </Link>
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
            <p className="mt-3 text-xs text-neutral-500">{collections.length} bundles</p>
        </AdminLayout>
    );
}
