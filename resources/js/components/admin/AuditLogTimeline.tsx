import { Link } from '@inertiajs/react';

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
                            {hasPayload(row) ? (
                                <details className="mt-2">
                                    <summary className="cursor-pointer font-semibold text-neutral-700">Details</summary>
                                    {Object.keys(row.old_values ?? {}).length > 0 ? (
                                        <div className="mt-1">
                                            <p className="text-[10px] font-semibold uppercase text-neutral-500">Old</p>
                                            <pre className="max-h-24 overflow-auto font-mono text-[10px] text-neutral-800">
                                                {JSON.stringify(row.old_values, null, 2)}
                                            </pre>
                                        </div>
                                    ) : null}
                                    {Object.keys(row.new_values ?? {}).length > 0 ? (
                                        <div className="mt-1">
                                            <p className="text-[10px] font-semibold uppercase text-neutral-500">New</p>
                                            <pre className="max-h-24 overflow-auto font-mono text-[10px] text-neutral-800">
                                                {JSON.stringify(row.new_values, null, 2)}
                                            </pre>
                                        </div>
                                    ) : null}
                                    {Object.keys(row.metadata ?? {}).length > 0 ? (
                                        <div className="mt-1">
                                            <p className="text-[10px] font-semibold uppercase text-neutral-500">Metadata</p>
                                            <pre className="max-h-24 overflow-auto font-mono text-[10px] text-neutral-800">
                                                {JSON.stringify(row.metadata, null, 2)}
                                            </pre>
                                        </div>
                                    ) : null}
                                </details>
                            ) : null}
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}
