import { useForm } from '@inertiajs/react';
import type { SyntheticEvent } from 'react';

import AdminLayout from '@/Layouts/AdminLayout';
import { useAdminCan } from '@/hooks/useAdminCan';

type ToolRow = {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    icon: string | null;
    category: string | null;
    is_active: boolean;
};

type ToolCategoryBlock = {
    categoryLabel: string;
    tools: ToolRow[];
};

export default function Index({ toolsByCategory }: { toolsByCategory: ToolCategoryBlock[] }) {
    const canManage = useAdminCan('services.update');

    const createForm = useForm({
        name: '',
        slug: '',
        description: '',
        icon: '',
        category: '',
        is_active: true,
    });

    const onCreate = (e: SyntheticEvent) => {
        e.preventDefault();
        createForm.post('/admin/tools', { preserveScroll: true, onSuccess: () => createForm.reset() });
    };

    return (
        <AdminLayout title="Tool library">
            <p className="mb-4 max-w-2xl text-sm text-neutral-700">
                Global tools reused on services (equipment needed on a booking). Manage links from each catalog service’s tools page.
            </p>

            {canManage ? (
                <form
                    onSubmit={(e) => void onCreate(e)}
                    className="mb-6 grid gap-3 rounded-xl border border-neutral-200 bg-white p-4 shadow-sm lg:grid-cols-5"
                >
                    <div className="lg:col-span-2 flex flex-col gap-1">
                        <label className="text-[11px] font-semibold uppercase text-neutral-500">Name</label>
                        <input
                            required
                            className="rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                            value={createForm.data.name}
                            onChange={(e) => createForm.setData('name', e.target.value)}
                        />
                    </div>
                    <div className="flex flex-col gap-1">
                        <label className="text-[11px] font-semibold uppercase text-neutral-500">Slug · optional</label>
                        <input
                            className="rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                            placeholder="auto from name"
                            value={createForm.data.slug}
                            onChange={(e) => createForm.setData('slug', e.target.value)}
                        />
                    </div>
                    <div className="flex flex-col gap-1">
                        <label className="text-[11px] font-semibold uppercase text-neutral-500">Category</label>
                        <input
                            className="rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                            value={createForm.data.category}
                            onChange={(e) => createForm.setData('category', e.target.value)}
                        />
                    </div>
                    <div className="flex flex-col gap-1">
                        <label className="text-[11px] font-semibold uppercase text-neutral-500">Icon hint</label>
                        <input
                            className="rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                            value={createForm.data.icon}
                            onChange={(e) => createForm.setData('icon', e.target.value)}
                        />
                    </div>
                    <div className="lg:col-span-5 flex flex-col gap-1">
                        <label className="text-[11px] font-semibold uppercase text-neutral-500">Description</label>
                        <textarea
                            rows={2}
                            className="rounded-lg border border-neutral-300 px-3 py-2 text-sm"
                            value={createForm.data.description}
                            onChange={(e) => createForm.setData('description', e.target.value)}
                        />
                    </div>
                    <div className="lg:col-span-5 flex items-center gap-3">
                        <label className="flex items-center gap-2 text-sm text-neutral-800">
                            <input
                                type="checkbox"
                                checked={createForm.data.is_active}
                                onChange={(e) => createForm.setData('is_active', e.target.checked)}
                            />{' '}
                            Active
                        </label>
                        <button
                            type="submit"
                            disabled={createForm.processing}
                            className="rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white hover:opacity-90 disabled:opacity-40"
                        >
                            Add tool
                        </button>
                    </div>
                </form>
            ) : null}

            <div className="space-y-3">
                {toolsByCategory.length === 0 ? (
                    <p className="text-sm text-neutral-600">No tools yet.</p>
                ) : (
                    toolsByCategory.map((block) => (
                        <details
                            key={block.categoryLabel}
                            className="overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-sm"
                        >
                            <summary className="cursor-pointer list-none px-4 py-3 font-semibold text-neutral-900 marker:hidden [&::-webkit-details-marker]:hidden">
                                {block.categoryLabel}
                                <span className="ml-2 text-xs font-normal text-neutral-500">
                                    ({block.tools.length} tool{block.tools.length === 1 ? '' : 's'})
                                </span>
                            </summary>
                            <div className="border-t border-neutral-100">
                                <div className="overflow-auto">
                                    <table className="min-w-full divide-y text-sm">
                                        <thead className="bg-neutral-50 text-left text-[11px] font-semibold uppercase tracking-wide text-neutral-600">
                                            <tr>
                                                <th className="px-4 py-3">Tool</th>
                                                <th className="px-4 py-3">Category</th>
                                                <th className="px-4 py-3">Active</th>
                                                <th className="px-4 py-3 text-right">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y">
                                            {block.tools.map((tool) =>
                                                canManage ? (
                                                    <ToolEditableRow tool={tool} key={tool.id} />
                                                ) : (
                                                    <tr key={tool.id}>
                                                        <td className="px-4 py-3 font-medium">{tool.name}</td>
                                                        <td className="px-4 py-3 text-neutral-700">{tool.category ?? '—'}</td>
                                                        <td className="px-4 py-3">{tool.is_active ? 'yes' : 'no'}</td>
                                                        <td />
                                                    </tr>
                                                ),
                                            )}
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </details>
                    ))
                )}
            </div>
        </AdminLayout>
    );
}

function ToolEditableRow({ tool }: { tool: ToolRow }) {
    const patch = useForm({
        description: tool.description ?? '',
        icon: tool.icon ?? '',
        category: tool.category ?? '',
        is_active: tool.is_active,
    });

    return (
        <tr className="align-top hover:bg-neutral-50/70">
            <td className="px-4 py-3">
                <p className="font-semibold text-neutral-900">{tool.name}</p>
                <p className="text-xs text-neutral-500">{tool.slug}</p>
            </td>
            <td className="px-4 py-3">
                <input
                    className="w-full rounded border border-neutral-300 px-2 py-1 text-xs"
                    value={patch.data.category}
                    onChange={(e) => patch.setData('category', e.target.value)}
                />
            </td>
            <td className="px-4 py-3">
                <input
                    type="checkbox"
                    className="h-4 w-4 rounded border-neutral-300"
                    checked={patch.data.is_active}
                    disabled={patch.processing}
                    onChange={(e) => patch.setData('is_active', e.target.checked)}
                />
            </td>
            <td className="space-y-2 px-4 py-3 text-right">
                <textarea
                    rows={2}
                    placeholder="Description"
                    className="mb-2 w-full rounded border border-neutral-300 px-2 py-1 text-xs"
                    value={patch.data.description}
                    onChange={(e) => patch.setData('description', e.target.value)}
                />
                <input
                    className="mb-2 w-full rounded border border-neutral-300 px-2 py-1 text-xs"
                    placeholder="Icon"
                    value={patch.data.icon}
                    onChange={(e) => patch.setData('icon', e.target.value)}
                />
                <button
                    type="button"
                    className="rounded border border-neutral-400 px-3 py-1 text-xs font-semibold hover:bg-neutral-50 disabled:opacity-40"
                    disabled={patch.processing}
                    onClick={() => patch.patch(`/admin/tools/${tool.id}`, { preserveScroll: true })}
                >
                    Save
                </button>
            </td>
        </tr>
    );
}
