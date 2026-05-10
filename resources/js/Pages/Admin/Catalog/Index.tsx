import { Link } from '@inertiajs/react';

import AdminLayout from '@/Layouts/AdminLayout';

type ServiceRow = {
    id: number;
    name: string;
    slug: string;
    price?: string | number | null;
    is_active: boolean;
    catalog_group_label?: string | null;
    catalog_group_key?: string | null;
};

type CategoryBlock = {
    id: number;
    name: string;
    slug: string;
    is_active: boolean;
    services_count: number;
    services: ServiceRow[];
};

type CatalogGroup = {
    key: string;
    label: string;
    categories: CategoryBlock[];
};

export default function Index({ catalogGroups }: { catalogGroups: CatalogGroup[] }) {
    return (
        <AdminLayout title="Service catalog">
            <p className="mb-4 max-w-2xl text-sm text-neutral-700">
                Categories and catalog services in one place. Open a category to view its services and manage tools per service.
            </p>

            <div className="space-y-8">
                {catalogGroups.map((g) => (
                    <section key={g.key} className="overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-sm">
                        <div className="border-b border-neutral-100 bg-neutral-50/80 px-4 py-3">
                            <h2 className="text-sm font-semibold text-neutral-900">{g.label}</h2>
                            <p className="mt-0.5 text-[11px] uppercase tracking-wide text-neutral-500">{g.key}</p>
                        </div>
                        <div className="divide-y divide-neutral-100 px-2 py-3">
                            {g.categories.map((cat) => (
                                <details key={cat.id} className="group rounded-lg border border-transparent open:border-neutral-200 open:bg-neutral-50/50">
                                    <summary className="flex cursor-pointer list-none items-center justify-between gap-3 rounded-lg px-3 py-3 font-medium text-neutral-900 marker:hidden [&::-webkit-details-marker]:hidden">
                                        <span className="min-w-0 flex-1">
                                            {cat.name}
                                            <span className="ml-2 text-xs font-normal text-neutral-500">({cat.slug})</span>
                                        </span>
                                        <span className="shrink-0 text-xs text-neutral-600">
                                            {cat.services_count} service{cat.services_count === 1 ? '' : 's'} ·{' '}
                                            <span
                                                className={
                                                    cat.is_active ? 'font-semibold text-emerald-700' : 'font-semibold text-neutral-500'
                                                }
                                            >
                                                {cat.is_active ? 'active' : 'inactive'}
                                            </span>
                                        </span>
                                    </summary>
                                    <div className="border-t border-neutral-100 px-2 pb-3 pt-2">
                                        {cat.services.length === 0 ? (
                                            <p className="px-2 py-4 text-sm text-neutral-500">No services in this category.</p>
                                        ) : (
                                            <div className="overflow-x-auto rounded-lg border border-neutral-200 bg-white">
                                                <table className="min-w-full divide-y text-sm">
                                                    <thead className="bg-neutral-50 text-left text-[11px] font-semibold uppercase tracking-wide text-neutral-600">
                                                        <tr>
                                                            <th className="px-4 py-3">Group</th>
                                                            <th className="px-4 py-3">Service</th>
                                                            <th className="px-4 py-3">Slug</th>
                                                            <th className="px-4 py-3 text-right">Catalogue ₦</th>
                                                            <th className="px-4 py-3 text-right">Tools</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody className="divide-y">
                                                        {cat.services.map((row) => (
                                                            <tr key={row.id}>
                                                                <td className="px-4 py-3 text-xs text-neutral-600">
                                                                    {row.catalog_group_label ?? '—'}
                                                                </td>
                                                                <td className="px-4 py-3 font-semibold text-neutral-900">{row.name}</td>
                                                                <td className="px-4 py-3 text-xs text-neutral-600">{row.slug}</td>
                                                                <td className="px-4 py-3 text-right text-xs tabular-nums">{row.price ?? '—'}</td>
                                                                <td className="px-4 py-3 text-right text-xs">
                                                                    <Link
                                                                        href={`/admin/services/${row.id}/tools`}
                                                                        className="font-semibold text-brand hover:underline"
                                                                    >
                                                                        Manage
                                                                    </Link>
                                                                </td>
                                                            </tr>
                                                        ))}
                                                    </tbody>
                                                </table>
                                            </div>
                                        )}
                                    </div>
                                </details>
                            ))}
                        </div>
                    </section>
                ))}
            </div>
        </AdminLayout>
    );
}
