type Row = { name: string; total: number };

type Props = {
    rows: Row[];
    maxRows?: number;
    barClassName?: string;
};

export default function SimpleBarChart({ rows, maxRows = 8, barClassName = 'bg-brand' }: Props) {
    if (rows.length === 0) {
        return <p className="text-sm text-neutral-500">No data for this filter.</p>;
    }

    const slice = rows.slice(0, maxRows);
    const peak = Math.max(...slice.map((row) => row.total), 1);

    return (
        <div className="space-y-3">
            {slice.map((row) => (
                <div key={row.name}>
                    <div className="mb-1 flex items-baseline justify-between gap-3 text-xs">
                        <span className="min-w-0 truncate font-medium text-neutral-800">{row.name}</span>
                        <span className="shrink-0 tabular-nums font-semibold text-neutral-900">{row.total.toLocaleString()}</span>
                    </div>
                    <div className="h-2 overflow-hidden rounded-full bg-neutral-100">
                        <div
                            className={`h-2 rounded-full ${barClassName}`}
                            style={{ width: `${Math.max(4, (row.total / peak) * 100)}%` }}
                        />
                    </div>
                </div>
            ))}
        </div>
    );
}
