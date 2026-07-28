type Point = {
    label: string;
    value: number;
};

type Series = {
    key: string;
    label: string;
    strokeClassName: string;
    fillClassName: string;
    points: Point[];
};

type Props = {
    series: Series[];
    height?: number;
};

export default function SimpleTrendChart({ series, height = 220 }: Props) {
    const activeSeries = series.filter((entry) => entry.points.some((point) => point.value > 0));

    if (activeSeries.length === 0) {
        return <p className="text-sm text-neutral-500">No activity recorded for this month.</p>;
    }

    const width = 640;
    const padding = { top: 16, right: 12, bottom: 28, left: 12 };
    const innerWidth = width - padding.left - padding.right;
    const innerHeight = height - padding.top - padding.bottom;
    const pointCount = activeSeries[0]?.points.length ?? 0;
    const peak = Math.max(
        1,
        ...activeSeries.flatMap((entry) => entry.points.map((point) => point.value)),
    );

    const xForIndex = (index: number) =>
        pointCount <= 1 ? padding.left + innerWidth / 2 : padding.left + (index / (pointCount - 1)) * innerWidth;

    const yForValue = (value: number) => padding.top + innerHeight - (value / peak) * innerHeight;

    return (
        <div>
            <div className="mb-4 flex flex-wrap gap-4 text-xs text-neutral-700">
                {activeSeries.map((entry) => (
                    <span key={entry.key} className="inline-flex items-center gap-2">
                        <span className={`h-2.5 w-2.5 rounded-full ${entry.fillClassName}`} />
                        {entry.label}
                    </span>
                ))}
            </div>
            <div className="overflow-x-auto">
                <svg viewBox={`0 0 ${width} ${height}`} className="min-w-full" role="img" aria-label="Daily trend chart">
                    {[0, 0.25, 0.5, 0.75, 1].map((ratio) => {
                        const y = padding.top + innerHeight * (1 - ratio);

                        return (
                            <line
                                key={ratio}
                                x1={padding.left}
                                x2={width - padding.right}
                                y1={y}
                                y2={y}
                                stroke="#E7E5E4"
                                strokeWidth={1}
                            />
                        );
                    })}
                    {activeSeries.map((entry) => {
                        const path = entry.points
                            .map((point, index) => `${index === 0 ? 'M' : 'L'} ${xForIndex(index)} ${yForValue(point.value)}`)
                            .join(' ');

                        return (
                            <g key={entry.key}>
                                <path d={path} fill="none" className={entry.strokeClassName} strokeWidth={2.5} />
                                {entry.points.map((point, index) => (
                                    <circle
                                        key={`${entry.key}-${point.label}`}
                                        cx={xForIndex(index)}
                                        cy={yForValue(point.value)}
                                        r={3}
                                        className={entry.fillClassName}
                                    />
                                ))}
                            </g>
                        );
                    })}
                    {activeSeries[0]?.points.map((point, index) => {
                        if (pointCount > 14 && index % 2 !== 0) {
                            return null;
                        }

                        return (
                            <text
                                key={point.label}
                                x={xForIndex(index)}
                                y={height - 8}
                                textAnchor="middle"
                                className="fill-neutral-500 text-[10px]"
                            >
                                {point.label}
                            </text>
                        );
                    })}
                </svg>
            </div>
        </div>
    );
}
