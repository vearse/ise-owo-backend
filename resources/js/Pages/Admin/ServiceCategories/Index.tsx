import AdminLayout from '@/Layouts/AdminLayout';

type Cat = {
    id: number;
    name: string;
    slug: string;
    is_active: boolean;
    services_count?: number;
    group: string | null;
};

type Group = {
    key: string;
    label: string;
    categories: Cat[];
};

export default function Index({ categoriesByGroup }: { categoriesByGroup: Group[] }) {
    return (
        <AdminLayout title="Service categories">
            <p className="mb-4 max-w-xl text-sm text-neutral-700">
                Catalogue groups match the public/mobile API (see <code className="rounded bg-neutral-100 px-1">ServiceCategory::catalogGroupLabel</code>). Counts are read-only.
            </p>
            <div className="space-y-8">
                {categoriesByGroup.map((g) => (
                    <section key={g.key} className="rounded-xl border border-neutral-200 bg-white shadow-sm overflow-hidden">
                        <div className="border-b border-neutral-100 bg-neutral-50/80 px-4 py-3">
                            <h2 className="text-sm font-semibold text-neutral-900">{g.label}</h2>
                            <p className="mt-0.5 text-[11px] uppercase tracking-wide text-neutral-500">{g.key}</p>
                        </div>
                        <div className="overflow-x-auto">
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
                                    {g.categories.map((row) => (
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
                    </section>
                ))}
            </div>
        </AdminLayout>
    );
}
