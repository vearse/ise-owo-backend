import { Link } from '@inertiajs/react';
import { useMemo, useState } from 'react';

import AdminDetailDrawer, { AdminDetailJson, AdminDetailSection } from '@/components/admin/AdminDetailDrawer';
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
    user_agent?: string | null;
    created_at: string | null;
};

type AuditLogTimelineProps = {
    rows: AuditLogRow[];
    title?: string;
    description?: string;
    maxHeight?: string;
    emptyMessage?: string;
    viewAllHref?: string;
    /** Group entries under day headings (default: true). */
    groupByDay?: boolean;
};

function dayKeyFromIso(iso: string | null): string {
    if (!iso) {
        return 'unknown';
    }

    return new Date(iso).toLocaleDateString('en-CA');
}

function formatDayHeading(dayKey: string): string {
    if (dayKey === 'unknown') {
        return 'Unknown date';
    }

    const todayKey = new Date().toLocaleDateString('en-CA');
    const yesterday = new Date();
    yesterday.setDate(yesterday.getDate() - 1);
    const yesterdayKey = yesterday.toLocaleDateString('en-CA');

    if (dayKey === todayKey) {
        return 'Today';
    }

    if (dayKey === yesterdayKey) {
        return 'Yesterday';
    }

    const [year, month, day] = dayKey.split('-').map((part) => Number.parseInt(part, 10));
    const date = new Date(year, month - 1, day);

    return date.toLocaleDateString(undefined, {
        weekday: 'long',
        year: 'numeric',
        month: 'long',
        day: 'numeric',
    });
}

function formatRowTime(iso: string | null): string {
    if (!iso) {
        return '—';
    }

    return new Date(iso).toLocaleTimeString(undefined, {
        hour: 'numeric',
        minute: '2-digit',
    });
}

function groupRowsByDay(rows: AuditLogRow[]): Array<{ dayKey: string; label: string; rows: AuditLogRow[] }> {
    const groups = new Map<string, AuditLogRow[]>();

    for (const row of rows) {
        const key = dayKeyFromIso(row.created_at);
        const bucket = groups.get(key) ?? [];
        bucket.push(row);
        groups.set(key, bucket);
    }

    return [...groups.entries()]
        .sort(([left], [right]) => right.localeCompare(left))
        .map(([dayKey, dayRows]) => ({
            dayKey,
            label: formatDayHeading(dayKey),
            rows: dayRows,
        }));
}

function clientMetaFromRow(row: AuditLogRow): Record<string, string> {
    const meta = row.metadata ?? {};
    const out: Record<string, string> = {};

    for (const key of ['phone_type', 'platform', 'device_name', 'app_version'] as const) {
        const value = meta[key];
        if (typeof value === 'string' && value.trim() !== '') {
            out[key] = value;
        }
    }

    return out;
}

function hasDisplayValue(value: unknown): boolean {
    if (value === null || value === undefined || value === '') {
        return false;
    }

    if (typeof value === 'object' && !Array.isArray(value)) {
        return Object.keys(value as Record<string, unknown>).length > 0;
    }

    if (Array.isArray(value)) {
        return value.length > 0;
    }

    return true;
}

function hasPayload(row: AuditLogRow): boolean {
    return (
        hasDisplayValue(row.old_values) ||
        hasDisplayValue(row.new_values) ||
        hasDisplayValue(row.metadata)
    );
}

export default function AuditLogTimeline({
    rows,
    title = 'Audit log',
    description,
    maxHeight = '28rem',
    emptyMessage = 'No audit entries recorded yet.',
    viewAllHref,
    groupByDay = true,
}: AuditLogTimelineProps) {
    const [activeRow, setActiveRow] = useState<AuditLogRow | null>(null);
    const dayGroups = useMemo(() => (groupByDay ? groupRowsByDay(rows) : null), [groupByDay, rows]);
    const detailSections = useMemo(() => {
        if (!activeRow) {
            return [] as Array<{ title: string; value: unknown }>;
        }

        return [
            { title: 'Action', value: activeRow.action },
            { title: 'Actor', value: activeRow.actor_label },
            { title: 'Target', value: activeRow.auditable_label },
            { title: 'IP address', value: activeRow.ip_address },
            { title: 'User agent', value: activeRow.user_agent },
            { title: 'Phone type', value: clientMetaFromRow(activeRow).phone_type ?? clientMetaFromRow(activeRow).platform },
            { title: 'Device', value: clientMetaFromRow(activeRow).device_name },
            { title: 'App version', value: clientMetaFromRow(activeRow).app_version },
            { title: 'Created at', value: activeRow.created_at },
            { title: 'Old values', value: activeRow.old_values },
            { title: 'New values', value: activeRow.new_values },
            { title: 'Metadata', value: activeRow.metadata },
        ].filter((section) => hasDisplayValue(section.value));
    }, [activeRow]);

    const renderRow = (row: AuditLogRow) => (
        <li key={row.id} className="rounded border border-neutral-100 bg-neutral-50/70 p-2">
            <div className="flex flex-wrap items-baseline justify-between gap-2">
                <span className="font-mono font-semibold text-neutral-900">{row.action}</span>
                <time dateTime={row.created_at ?? undefined} className="text-[11px] text-neutral-500">
                    {groupByDay ? formatRowTime(row.created_at) : row.created_at ? new Date(row.created_at).toLocaleString() : '—'}
                </time>
            </div>
            <AuditLogActorLink
                actorLabel={row.actor_label}
                actorUserId={row.actor_user_id}
                actorAdminId={row.actor_admin_id}
            />
            {row.auditable_label ? <p className="text-[11px] text-neutral-600">On {row.auditable_label}</p> : null}
            {row.ip_address ? <p className="text-[10px] text-neutral-500">IP {row.ip_address}</p> : null}
            {(() => {
                const client = clientMetaFromRow(row);
                const phoneType = client.phone_type ?? client.platform;
                const bits = [phoneType, client.device_name, client.app_version ? `v${client.app_version}` : null].filter(Boolean);
                return bits.length ? <p className="text-[10px] text-neutral-500">{bits.join(' · ')}</p> : null;
            })()}
            <button
                type="button"
                onClick={() => setActiveRow(row)}
                className="mt-2 text-[11px] font-semibold text-brand hover:underline"
            >
                {hasPayload(row) ? 'View full details →' : 'View details →'}
            </button>
        </li>
    );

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
                <div className="overflow-auto pr-2 text-xs" style={{ maxHeight }}>
                    {dayGroups ? (
                        <div className="space-y-6">
                            {dayGroups.map(({ dayKey, label, rows: dayRows }) => (
                                <section key={dayKey}>
                                    <div className="sticky top-0 z-10 mb-2 flex items-center justify-between border-b border-neutral-200 bg-white/95 pb-2 backdrop-blur-sm">
                                        <h3 className="text-xs font-bold uppercase tracking-wide text-neutral-700">{label}</h3>
                                        <span className="text-[10px] text-neutral-500">
                                            {dayRows.length} {dayRows.length === 1 ? 'entry' : 'entries'}
                                        </span>
                                    </div>
                                    <ul className="space-y-2">{dayRows.map((row) => renderRow(row))}</ul>
                                </section>
                            ))}
                        </div>
                    ) : (
                        <ul className="space-y-2">{rows.map((row) => renderRow(row))}</ul>
                    )}
                </div>
            )}
            <AdminDetailDrawer
                open={activeRow != null}
                eyebrow="Audit entry"
                title={activeRow?.action ?? 'Details'}
                onClose={() => setActiveRow(null)}
                widthClassName="max-w-md"
            >
                {detailSections.map((section) => (
                    <AdminDetailSection key={section.title} title={section.title}>
                        <AdminDetailJson value={section.value} />
                    </AdminDetailSection>
                ))}
            </AdminDetailDrawer>
        </section>
    );
}
