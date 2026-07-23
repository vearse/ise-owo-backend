import { Link } from '@inertiajs/react';

type Row = { id?: number; name: string; total: number };

type Props = {
    rows: Row[];
    maxRows?: number;
    barClassName?: string;
    getRowHref?: (row: Row) => string | undefined;
};

export default function SimpleBarChart({ rows, maxRows = 12, barClassName = 'bg-brand', getRowHref }: Props) {
    if (rows.length === 0) {
        return <p className="text-sm text-neutral-500">No data for this filter.</p>;
    }

    const slice = rows.slice(0, maxRows);
    const peak = Math.max(...slice.map((row) => row.total), 1);
    const hiddenCount = rows.length - slice.length;
    const sectionTotal = rows.reduce((sum, row) => sum + row.total, 0);

    return (
        <div>
            <p className="mb-4 text-sm font-medium text-neutral-800">
                {sectionTotal.toLocaleString()} total
                {hiddenCount > 0 ? (
                    <span className="font-normal text-neutral-500"> · showing top {slice.length} of {rows.length}</span>
                ) : null}
            </p>
            <div className="space-y-3">
                {slice.map((row) => {
                    const href = getRowHref?.(row);
                    const label = href ? (
                        <Link href={href} prefetch className="truncate font-medium text-brand hover:underline">
                            {row.name}
                        </Link>
                    ) : (
                        <span className="min-w-0 truncate font-medium text-neutral-800">{row.name}</span>
                    );
                    const count = href ? (
                        <Link href={href} prefetch className="shrink-0 tabular-nums font-semibold text-brand hover:underline">
                            {row.total.toLocaleString()}
                        </Link>
                    ) : (
                        <span className="shrink-0 tabular-nums font-semibold text-neutral-900">{row.total.toLocaleString()}</span>
                    );

                    return (
                        <div key={row.id ?? row.name}>
                            <div className="mb-1 flex items-baseline justify-between gap-3 text-xs">
                                {label}
                                {count}
                            </div>
                            <div className="h-2 overflow-hidden rounded-full bg-neutral-100">
                                <div
                                    className={`h-2 rounded-full ${barClassName}`}
                                    style={{ width: `${Math.max(4, (row.total / peak) * 100)}%` }}
                                />
                            </div>
                        </div>
                    );
                })}
            </div>
        </div>
    );
}
