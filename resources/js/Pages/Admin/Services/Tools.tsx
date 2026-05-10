import { Link, router } from '@inertiajs/react';
import type { SyntheticEvent } from 'react';
import { useEffect, useMemo, useState } from 'react';

import AdminLayout from '@/Layouts/AdminLayout';
import { useAdminCan } from '@/hooks/useAdminCan';

type ToolCat = {
    id: number;
    name: string;
    slug: string;
    category: string | null;
    description: string | null;
};

type AttachedRow = {
    tool_id: number;
    is_required: boolean;
    is_recommended: boolean;
    priority: number;
};

type ServiceRef = {
    id: number;
    name: string;
    slug: string;
    category: { id: number; name: string } | null;
};

type SyncRow = {
    tool_id: number;
    linked: boolean;
    is_required: boolean;
    is_recommended: boolean;
    priority: number;
};

export default function ToolsSync({
    service,
    toolsCatalog,
    attached,
}: {
    service: ServiceRef;
    toolsCatalog: ToolCat[];
    attached: AttachedRow[];
}) {
    const canManage = useAdminCan('services.update');

    const initialRows = useMemo((): SyncRow[] => {
        return toolsCatalog.map((t): SyncRow => {
            const p = attached.find((a) => a.tool_id === t.id);

            return {
                tool_id: t.id,
                linked: Boolean(p),
                is_required: p?.is_required ?? false,
                is_recommended: p?.is_recommended ?? false,
                priority: p?.priority ?? 0,
            };
        });
    }, [toolsCatalog, attached]);

    const [rows, setRows] = useState(initialRows);

    useEffect(() => {
        setRows(initialRows);
    }, [initialRows]);

    const applyRow = (idx: number, patch: Partial<SyncRow>) => {
        setRows((prev) => {
            const next = [...prev];
            const curr = next[idx];
            if (!curr) return prev;

            next[idx] = { ...curr, ...patch };

            return next;
        });
    };

    const [submitting, setSubmitting] = useState(false);

    const onSubmit = (e: SyntheticEvent) => {
        e.preventDefault();
        if (!canManage) return;

        const tools = rows
            .filter((r) => r.linked)
            .map((r) => ({
                tool_id: r.tool_id,
                is_required: r.is_required,
                is_recommended: r.is_recommended,
                priority: r.priority,
            }));

        setSubmitting(true);

        router.post(
            `/admin/services/${service.id}/tools/sync`,
            { tools },
            {
                preserveScroll: true,
                onFinish: () => setSubmitting(false),
            },
        );
    };

    return (
        <AdminLayout title={`Tools · ${service.name}`}>
            <div className="mb-4 flex flex-wrap items-center gap-3 text-sm">
                <Link href="/admin/catalog" className="font-semibold text-brand underline">
                    ← Catalog
                </Link>
                <span className="text-xs uppercase text-neutral-500">{service.category?.name ?? '—'}</span>
            </div>

            {!canManage ? (
                <p className="text-sm text-neutral-600">Read-only · requires services.update.</p>
            ) : null}

            <form onSubmit={(e) => void onSubmit(e)} className="space-y-3">
                <div className="overflow-auto rounded-xl border border-neutral-200 bg-white shadow-sm">
                    <table className="min-w-full divide-y text-sm">
                        <thead className="bg-neutral-50 text-left text-[11px] font-semibold uppercase tracking-wide text-neutral-600">
                            <tr>
                                <th className="px-4 py-3">Linked</th>
                                <th className="px-4 py-3">Tool</th>
                                <th className="px-4 py-3">Required</th>
                                <th className="px-4 py-3">Recommended</th>
                                <th className="px-4 py-3">Priority</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {toolsCatalog.map((t, idx) => {
                                const row = rows[idx];
                                if (!row) {
                                    return null;
                                }

                                return (
                                    <tr key={t.id} className="hover:bg-neutral-50/60">
                                        <td className="px-4 py-2 align-middle">
                                            <input
                                                type="checkbox"
                                                checked={row.linked}
                                                disabled={!canManage || submitting}
                                                onChange={(e) =>
                                                    applyRow(idx, {
                                                        linked: e.target.checked,
                                                    })
                                                }
                                            />
                                        </td>
                                        <td className="px-4 py-2">
                                            <p className="font-medium text-neutral-900">{t.name}</p>
                                            <p className="text-[11px] text-neutral-500">{t.slug}</p>
                                        </td>
                                        <td className="px-4 py-2">
                                            <input
                                                type="checkbox"
                                                className="h-4 w-4 rounded border-neutral-300"
                                                checked={row.is_required}
                                                disabled={!row.linked || !canManage || submitting}
                                                onChange={(e) => applyRow(idx, { is_required: e.target.checked })}
                                            />
                                        </td>
                                        <td className="px-4 py-2">
                                            <input
                                                type="checkbox"
                                                className="h-4 w-4 rounded border-neutral-300"
                                                checked={row.is_recommended}
                                                disabled={!row.linked || !canManage || submitting}
                                                onChange={(e) => applyRow(idx, { is_recommended: e.target.checked })}
                                            />
                                        </td>
                                        <td className="px-4 py-2">
                                            <input
                                                type="number"
                                                min={0}
                                                max={9999}
                                                className="w-20 rounded border border-neutral-300 px-2 py-1 text-xs"
                                                value={row.priority}
                                                disabled={!row.linked || !canManage || submitting}
                                                onChange={(e) => applyRow(idx, { priority: Number(e.target.value) || 0 })}
                                            />
                                        </td>
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                </div>

                <button
                    type="submit"
                    disabled={!canManage || submitting}
                    className="rounded-lg bg-brand px-4 py-2 text-sm font-semibold text-white hover:opacity-90 disabled:opacity-40"
                >
                    Sync tools on service
                </button>
            </form>
        </AdminLayout>
    );
}
