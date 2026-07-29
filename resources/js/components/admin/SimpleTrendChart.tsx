type Point = {
    label: string;
    value: number;
    date?: string;
};

type Series = {
    key: string;
    label: string;
    strokeClassName: string;
    fillClassName: string;
    points: Point[];
};

type DayRow = {
    date: string;
    jobs: number;
    users_joined: number;
    pre_bookings: number;
};

type Props = {
    series: Series[];
    height?: number;
    selectedDate?: string;
    days?: DayRow[];
    onDaySelect?: (date: string) => void;
};

export default function SimpleTrendChart({ series, height = 260, selectedDate, days = [], onDaySelect }: Props) {
    const activeSeries = series.filter((entry) => entry.points.some((point) => point.value > 0));

    if (activeSeries.length === 0) {
        return <p className="text-sm text-neutral-500">No activity recorded for this month.</p>;
    }

    const enrichedSeries = activeSeries.map((entry) => ({
        ...entry,
        points: entry.points.map((point, index) => ({
            ...point,
            date: days[index]?.date,
        })),
    }));

    const width = Math.max(640, enrichedSeries[0]?.points.length ? enrichedSeries[0].points.length * 28 : 640);
    const padding = { top: 20, right: 16, bottom: 36, left: 36 };
    const innerWidth = width - padding.left - padding.right;
    const innerHeight = height - padding.top - padding.bottom;
    const pointCount = enrichedSeries[0]?.points.length ?? 0;
    const peak = Math.max(
        1,
        ...enrichedSeries.flatMap((entry) => entry.points.map((point) => point.value)),
    );

    const xForIndex = (index: number) =>
        pointCount <= 1 ? padding.left + innerWidth / 2 : padding.left + (index / (pointCount - 1)) * innerWidth;

    const yForValue = (value: number) => padding.top + innerHeight - (value / peak) * innerHeight;

    const yTicks = [0, 0.25, 0.5, 0.75, 1].map((ratio) => ({
        ratio,
        value: Math.round(peak * ratio),
        y: padding.top + innerHeight * (1 - ratio),
    }));

    return (
        <div>
            <div className="mb-4 flex flex-wrap gap-4 text-xs text-neutral-700">
                {enrichedSeries.map((entry) => (
                    <span key={entry.key} className="inline-flex items-center gap-2">
                        <span className={`h-2.5 w-2.5 rounded-full ${entry.fillClassName}`} />
                        {entry.label}
                    </span>
                ))}
            </div>
            <div className="overflow-x-auto">
                <svg viewBox={`0 0 ${width} ${height}`} className="min-w-full" role="img" aria-label="Daily trend chart">
                    {yTicks.map(({ ratio, value, y }) => (
                        <g key={ratio}>
                            <line
                                x1={padding.left}
                                x2={width - padding.right}
                                y1={y}
                                y2={y}
                                stroke="#E7E5E4"
                                strokeWidth={1}
                            />
                            <text x={padding.left - 8} y={y + 4} textAnchor="end" className="fill-neutral-500 text-[10px]">
                                {value}
                            </text>
                        </g>
                    ))}
                    {enrichedSeries.map((entry) => {
                        const path = entry.points
                            .map((point, index) => `${index === 0 ? 'M' : 'L'} ${xForIndex(index)} ${yForValue(point.value)}`)
                            .join(' ');

                        return (
                            <g key={entry.key}>
                                <path d={path} fill="none" className={entry.strokeClassName} strokeWidth={2.5} />
                                {entry.points.map((point, index) => {
                                    const isSelected = point.date === selectedDate;

                                    return (
                                        <g key={`${entry.key}-${point.label}-${index}`}>
                                            {onDaySelect && point.date ? (
                                                <circle
                                                    cx={xForIndex(index)}
                                                    cy={yForValue(point.value)}
                                                    r={12}
                                                    fill="transparent"
                                                    className="cursor-pointer"
                                                    onClick={() => onDaySelect(point.date!)}
                                                />
                                            ) : null}
                                            <circle
                                                cx={xForIndex(index)}
                                                cy={yForValue(point.value)}
                                                r={isSelected ? 5 : 3}
                                                className={entry.fillClassName}
                                                stroke={isSelected ? '#1C1917' : 'none'}
                                                strokeWidth={isSelected ? 1.5 : 0}
                                            />
                                        </g>
                                    );
                                })}
                            </g>
                        );
                    })}
                    {enrichedSeries[0]?.points.map((point, index) => {
                        if (pointCount > 20 && index % 2 !== 0) {
                            return null;
                        }

                        return (
                            <text
                                key={`${point.date ?? point.label}-label`}
                                x={xForIndex(index)}
                                y={height - 10}
                                textAnchor="middle"
                                className={`text-[10px] ${point.date === selectedDate ? 'fill-brand font-semibold' : 'fill-neutral-500'}`}
                            >
                                {point.label}
                            </text>
                        );
                    })}
                </svg>
            </div>
            {selectedDate ? (
                <p className="mt-2 text-xs text-neutral-600">
                    Selected day: <strong className="text-neutral-900">{selectedDate}</strong> — click a point to change selection.
                </p>
            ) : null}
        </div>
    );
}
