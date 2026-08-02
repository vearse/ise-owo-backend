import { useState } from 'react';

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
    /** Line thickness; default 1.5 for a lighter chart. */
    strokeWidth?: number;
};

type HoverState = {
    date: string;
    label: string;
    values: Array<{ key: string; label: string; value: number; fillClassName: string }>;
    x: number;
    y: number;
};

export default function SimpleTrendChart({
    series,
    height = 280,
    selectedDate,
    days = [],
    onDaySelect,
    strokeWidth = 1.5,
}: Props) {
    const [hiddenKeys, setHiddenKeys] = useState<string[]>([]);
    const [hover, setHover] = useState<HoverState | null>(null);

    const nonEmptySeries = series.filter((entry) => entry.points.some((point) => point.value > 0));

    if (nonEmptySeries.length === 0) {
        return <p className="text-sm text-neutral-500">No activity recorded for this month.</p>;
    }

    const visibleSeries = nonEmptySeries.filter((entry) => !hiddenKeys.includes(entry.key));

    const enrichedAll = nonEmptySeries.map((entry) => ({
        ...entry,
        points: entry.points.map((point, index) => ({
            ...point,
            date: days[index]?.date,
        })),
    }));

    const enrichedVisible = enrichedAll.filter((entry) => !hiddenKeys.includes(entry.key));

    const width = Math.max(640, enrichedAll[0]?.points.length ? enrichedAll[0].points.length * 28 : 640);
    const padding = { top: 20, right: 16, bottom: 36, left: 36 };
    const innerWidth = width - padding.left - padding.right;
    const innerHeight = height - padding.top - padding.bottom;
    const pointCount = enrichedAll[0]?.points.length ?? 0;
    const peak = Math.max(
        1,
        ...(enrichedVisible.length > 0 ? enrichedVisible : enrichedAll).flatMap((entry) =>
            entry.points.map((point) => point.value),
        ),
    );

    const xForIndex = (index: number) =>
        pointCount <= 1 ? padding.left + innerWidth / 2 : padding.left + (index / (pointCount - 1)) * innerWidth;

    const yForValue = (value: number) => padding.top + innerHeight - (value / peak) * innerHeight;

    const yTicks = [0, 0.25, 0.5, 0.75, 1].map((ratio) => ({
        ratio,
        value: Math.round(peak * ratio),
        y: padding.top + innerHeight * (1 - ratio),
    }));

    const toggleSeries = (key: string) => {
        setHiddenKeys((current) => {
            if (current.includes(key)) {
                return current.filter((k) => k !== key);
            }
            if (nonEmptySeries.length - current.length <= 1) {
                return current;
            }

            return [...current, key];
        });
    };

    const showDay = (date: string, index: number) => {
        const values = enrichedVisible.map((entry) => ({
            key: entry.key,
            label: entry.label,
            value: entry.points[index]?.value ?? 0,
            fillClassName: entry.fillClassName,
        }));
        setHover({
            date,
            label: enrichedAll[0]?.points[index]?.label ?? date.slice(-2),
            values,
            x: xForIndex(index),
            y: Math.min(...values.map((v) => yForValue(v.value))),
        });
        onDaySelect?.(date);
    };

    return (
        <div>
            <div className="mb-4 flex flex-wrap gap-2 text-xs text-neutral-700">
                {enrichedAll.map((entry) => {
                    const hidden = hiddenKeys.includes(entry.key);
                    return (
                        <button
                            key={entry.key}
                            type="button"
                            onClick={() => toggleSeries(entry.key)}
                            className={`inline-flex items-center gap-2 rounded-full border px-3 py-1.5 transition ${
                                hidden
                                    ? 'border-neutral-200 bg-neutral-50 text-neutral-400'
                                    : 'border-neutral-300 bg-white text-neutral-800 shadow-sm'
                            }`}
                            title={hidden ? `Show ${entry.label}` : `Hide ${entry.label}`}
                        >
                            <span className={`h-2.5 w-2.5 rounded-full ${hidden ? 'bg-neutral-300' : entry.fillClassName}`} />
                            <span className={hidden ? 'line-through' : ''}>{entry.label}</span>
                        </button>
                    );
                })}
            </div>
            <p className="mb-3 text-[11px] text-neutral-500">
                Click a legend chip to show or hide a series. Click a day on the chart to inspect details below.
            </p>
            <div className="relative overflow-x-auto">
                <svg
                    viewBox={`0 0 ${width} ${height}`}
                    className="min-w-full"
                    role="img"
                    aria-label="Daily trend chart"
                    onMouseLeave={() => setHover(null)}
                >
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
                    {enrichedVisible.map((entry) => {
                        const path = entry.points
                            .map((point, index) => `${index === 0 ? 'M' : 'L'} ${xForIndex(index)} ${yForValue(point.value)}`)
                            .join(' ');

                        return (
                            <g key={entry.key}>
                                <path
                                    d={path}
                                    fill="none"
                                    className={entry.strokeClassName}
                                    strokeWidth={strokeWidth}
                                    strokeLinecap="round"
                                    strokeLinejoin="round"
                                />
                                {entry.points.map((point, index) => {
                                    const isSelected = point.date === selectedDate;
                                    const isHovered = hover?.date === point.date;

                                    return (
                                        <circle
                                            key={`${entry.key}-${point.label}-${index}`}
                                            cx={xForIndex(index)}
                                            cy={yForValue(point.value)}
                                            r={isSelected || isHovered ? 4.5 : 2.5}
                                            className={entry.fillClassName}
                                            stroke={isSelected || isHovered ? '#1C1917' : '#fff'}
                                            strokeWidth={isSelected || isHovered ? 1.5 : 1}
                                            pointerEvents="none"
                                        />
                                    );
                                })}
                            </g>
                        );
                    })}
                    {enrichedAll[0]?.points.map((point, index) => {
                        if (!point.date || !onDaySelect) {
                            return null;
                        }

                        return (
                            <rect
                                key={`hit-${point.date}`}
                                x={xForIndex(index) - 10}
                                y={padding.top}
                                width={20}
                                height={innerHeight}
                                fill="transparent"
                                className="cursor-pointer"
                                onClick={() => showDay(point.date!, index)}
                                onMouseEnter={() =>
                                    setHover({
                                        date: point.date!,
                                        label: point.label,
                                        values: enrichedVisible.map((entry) => ({
                                            key: entry.key,
                                            label: entry.label,
                                            value: entry.points[index]?.value ?? 0,
                                            fillClassName: entry.fillClassName,
                                        })),
                                        x: xForIndex(index),
                                        y: padding.top + 8,
                                    })
                                }
                            />
                        );
                    })}
                    {enrichedAll[0]?.points.map((point, index) => {
                        if (pointCount > 20 && index % 2 !== 0) {
                            return null;
                        }

                        return (
                            <text
                                key={`${point.date ?? point.label}-label`}
                                x={xForIndex(index)}
                                y={height - 10}
                                textAnchor="middle"
                                className={`text-[10px] ${
                                    point.date === selectedDate ? 'fill-brand font-semibold' : 'fill-neutral-500'
                                }`}
                            >
                                {point.label}
                            </text>
                        );
                    })}
                    {hover ? (
                        <g pointerEvents="none">
                            <line
                                x1={hover.x}
                                x2={hover.x}
                                y1={padding.top}
                                y2={padding.top + innerHeight}
                                stroke="#A8A29E"
                                strokeWidth={1}
                                strokeDasharray="3 3"
                            />
                        </g>
                    ) : null}
                </svg>
                {hover ? (
                    <div
                        className="pointer-events-none absolute z-10 min-w-[9rem] rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs shadow-lg"
                        style={{
                            left: Math.min(Math.max(hover.x - 40, 8), width - 160),
                            top: Math.max(hover.y - 12, 8),
                        }}
                    >
                        <p className="font-semibold text-neutral-900">Day {hover.label}</p>
                        <ul className="mt-1 space-y-0.5 text-neutral-700">
                            {hover.values.map((row) => (
                                <li key={row.key} className="flex items-center justify-between gap-3">
                                    <span className="inline-flex items-center gap-1.5">
                                        <span className={`h-2 w-2 rounded-full ${row.fillClassName}`} />
                                        {row.label}
                                    </span>
                                    <strong className="tabular-nums text-neutral-900">{row.value}</strong>
                                </li>
                            ))}
                        </ul>
                    </div>
                ) : null}
            </div>
            {selectedDate ? (
                <p className="mt-2 text-xs text-neutral-600">
                    Selected day: <strong className="text-neutral-900">{selectedDate}</strong> — details appear in the panel
                    below.
                </p>
            ) : null}
            {visibleSeries.length === 0 ? (
                <p className="mt-2 text-xs text-amber-700">All series hidden — click a legend chip to show one again.</p>
            ) : null}
        </div>
    );
}
