import { Link } from '@inertiajs/react';
import { useMemo, useState } from 'react';

import AuditLogActorLink from '@/components/admin/AuditLogActorLink';

export type AuditLogRow = {
    id: number;
    action: string;
    actor_label: string | null;
    actor_user_id?: number | null;
    actor_admin_id?: number | null;
    auditable_label: string | null;
    old_values: Record<string, unknown>;
    new_values: Record<string, unknown>;
    metadata: Record<string, unknown>;
    ip_address: string | null;
    created_at: string | null;
};

type AuditLogTimelineProps = {
    rows: AuditLogRow[];
    title?: string;
    description?: string;
    maxHeight?: string;
    emptyMessage?: string;
    viewAllHref?: string;
};

function hasPayload(row: AuditLogRow): boolean {
    return (
        Object.keys(row.old_values ?? {}).length > 0 ||
        Object.keys(row.new_values ?? {}).length > 0 ||
        Object.keys(row.metadata ?? {}).length > 0
    );
}

export default function AuditLogTimeline({
    rows,
    title = 'Audit log',
    description,
    maxHeight = '28rem',
    emptyMessage = 'No audit entries recorded yet.',
    viewAllHref,
}: AuditLogTimelineProps) {
    const [activeRow, setActiveRow] = useState<AuditLogRow | null>(null);
    const detailSections = useMemo(() => {
        if (!activeRow) {
            return [] as Array<{ title: string; value: unknown }>;
        }

        return [
            { title: 'Action', value: activeRow.action },
            { title: 'Actor', value: activeRow.actor_label },
            { title: 'Target', value: activeRow.auditable_label },
            { title: 'IP address', value: activeRow.ip_address },
            { title: 'Created at', value: activeRow.created_at },
            { title: 'Old values', value: activeRow.old_values },
            { title: 'New values', value: activeRow.new_values },
            { title: 'Metadata', value: activeRow.metadata },
        ];
    }, [activeRow]);

    return (
        <section className="rounded-xl border border-neutral-200 bg-white p-5 shadow-sm">
            <div className="mb-3 flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 className="text-sm font-bold uppercase tracking-wide text-neutral-800">{title}</h2>
                    {description ? <p className="mt-1 text-xs text-neutral-500">{description}</p> : null}
                </div>
                {rows.length > 0 ? (
                    <span className="rounded bg-neutral-100 px-2 py-0.5 text-[10px] uppercase text-neutral-600">
                        Latest {rows.length}
                    </span>
                ) : null}
                {viewAllHref ? (
                    <Link href={viewAllHref} prefetch className="text-xs font-semibold text-brand hover:underline">
                        View all
                    </Link>
                ) : null}
            </div>

            {rows.length === 0 ? (
                <p className="text-sm text-neutral-600">{emptyMessage}</p>
            ) : (
                <ul className="space-y-2 overflow-auto pr-2 text-xs" style={{ maxHeight }}>
                    {rows.map((row) => (
                        <li key={row.id} className="rounded border border-neutral-100 bg-neutral-50/70 p-2">
                            <div className="flex flex-wrap items-baseline justify-between gap-2">
                                <span className="font-mono font-semibold text-neutral-900">{row.action}</span>
                                <time dateTime={row.created_at ?? undefined} className="text-[11px] text-neutral-500">
                                    {row.created_at ? new Date(row.created_at).toLocaleString() : '—'}
                                </time>
                            </div>
                            <AuditLogActorLink
                                actorLabel={row.actor_label}
                                actorUserId={row.actor_user_id}
                                actorAdminId={row.actor_admin_id}
                            />
                            {row.auditable_label ? (
                                <p className="text-[11px] text-neutral-600">On {row.auditable_label}</p>
                            ) : null}
                            {row.ip_address ? (
                                <p className="text-[10px] text-neutral-500">IP {row.ip_address}</p>
                            ) : null}
                            <button
                                type="button"
                                onClick={() => setActiveRow(row)}
                                className="mt-2 text-[11px] font-semibold text-brand hover:underline"
                            >
                                View full details →
                            </button>
                        </li>
                    ))}
                </ul>
            )}
            {activeRow ? (
                <div className="fixed inset-0 z-[60] flex justify-end bg-black/40">
                    <div className="h-full w-full max-w-xl overflow-y-auto bg-white p-6 shadow-2xl">
                        <div className="flex items-start justify-between gap-3">
                            <div>
                                <p className="text-[11px] font-semibold uppercase text-neutral-500">Audit entry</p>
                                <h3 className="mt-1 text-lg font-semibold text-neutral-900">{activeRow.action}</h3>
                            </div>
                            <button
                                type="button"
                                onClick={() => setActiveRow(null)}
                                className="rounded border border-neutral-200 px-3 py-1 text-sm font-semibold text-neutral-700 hover:bg-neutral-50"
                            >
                                Close
                            </button>
                        </div>
                        <div className="mt-4 space-y-4 text-sm text-neutral-700">
                            {detailSections.map((section) => (
                                <div key={section.title} className="rounded-lg border border-neutral-100 bg-neutral-50/70 p-3">
                                    <p className="text-[10px] font-semibold uppercase tracking-wide text-neutral-500">{section.title}</p>
                                    <pre className="mt-2 max-h-64 overflow-auto whitespace-pre-wrap break-words font-mono text-[11px] text-neutral-800">
                                        {section.value === null || section.value === undefined || section.value === ''
                                            ? '—'
                                            : JSON.stringify(section.value, null, 2)}
                                    </pre>
                                </div>
                            ))}
                        </div>
                    </div>
                </div>
            ) : null}
        </section>
    );
}
