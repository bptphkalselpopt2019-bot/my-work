import { useId } from 'react';
import { num } from '@/lib/format';
import { cn } from '@/lib/utils';

export type ChartDatum = {
    label: string;
    value: number;
    color?: string;
};

// Palet grafik mengikuti token tema agar light/dark tetap konsisten.
const palette = [
    'var(--chart-1)',
    'var(--chart-2)',
    'var(--chart-3)',
    'var(--chart-4)',
    'var(--chart-5)',
    'var(--success)',
    'var(--info)',
    'var(--warning)',
    'var(--danger)',
    'var(--muted-foreground)',
];

export function BarChart({
    data,
    height = 150,
    valueFormatter = (value: number) => num(value, 0),
    color = 'var(--chart-1)',
}: {
    data: ChartDatum[];
    height?: number;
    valueFormatter?: (value: number) => string;
    color?: string;
}) {
    const max = Math.max(...data.map((item) => item.value), 1);

    return (
        <div>
            <div
                className="flex items-end gap-2"
                style={{ height }}
                role="img"
                aria-label="Grafik batang"
            >
                {data.map((item) => (
                    <div
                        key={item.label}
                        className="group relative flex h-full flex-1 items-end"
                        title={`${item.label}: ${valueFormatter(item.value)}`}
                    >
                        <div
                            className="w-full rounded-t-md transition-all group-hover:opacity-80"
                            style={{
                                height: `${Math.max((item.value / max) * 100, item.value > 0 ? 4 : 1)}%`,
                                backgroundColor: item.color ?? color,
                            }}
                        />
                    </div>
                ))}
            </div>
            <div className="mt-2 flex gap-2">
                {data.map((item) => (
                    <div
                        key={item.label}
                        className="flex-1 truncate text-center text-[10px] text-muted-foreground"
                    >
                        {item.label}
                    </div>
                ))}
            </div>
        </div>
    );
}

export function LineChart({
    data,
    height = 170,
    color = 'var(--chart-1)',
    valueFormatter = (value: number) => num(value, 0),
}: {
    data: ChartDatum[];
    height?: number;
    color?: string;
    valueFormatter?: (value: number) => string;
}) {
    const gradientId = useId().replace(/:/g, '');
    const width = 640;
    const innerHeight = 150;
    const padding = 10;
    const max = Math.max(...data.map((item) => item.value), 1);
    const step =
        data.length > 1 ? (width - padding * 2) / (data.length - 1) : 0;

    const points = data.map((item, index) => {
        const x = padding + index * step;
        const y =
            innerHeight - padding - (item.value / max) * (innerHeight - 24);

        return { x, y, ...item };
    });

    const line = points
        .map((point, index) => `${index === 0 ? 'M' : 'L'}${point.x},${point.y}`)
        .join(' ');
    const area = `${line} L${points[points.length - 1]?.x ?? padding},${innerHeight} L${points[0]?.x ?? padding},${innerHeight} Z`;

    return (
        <div>
            <svg
                viewBox={`0 0 ${width} ${innerHeight}`}
                className="w-full"
                style={{ height }}
                preserveAspectRatio="none"
                role="img"
                aria-label="Grafik garis"
            >
                <defs>
                    <linearGradient id={gradientId} x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stopColor={color} stopOpacity="0.28" />
                        <stop offset="100%" stopColor={color} stopOpacity="0" />
                    </linearGradient>
                </defs>
                {[0.25, 0.5, 0.75].map((ratio) => (
                    <line
                        key={ratio}
                        x1={padding}
                        x2={width - padding}
                        y1={innerHeight * ratio}
                        y2={innerHeight * ratio}
                        stroke="currentColor"
                        className="text-border"
                        strokeDasharray="4 6"
                    />
                ))}
                <path d={area} fill={`url(#${gradientId})`} />
                <path
                    d={line}
                    fill="none"
                    stroke={color}
                    strokeWidth="2.5"
                    strokeLinejoin="round"
                    strokeLinecap="round"
                />
                {points.map((point) => (
                    <g key={point.label}>
                        <title>{`${point.label}: ${valueFormatter(point.value)}`}</title>
                        <circle
                            cx={point.x}
                            cy={point.y}
                            r="3.5"
                            fill="var(--background)"
                            stroke={color}
                            strokeWidth="2"
                        />
                    </g>
                ))}
            </svg>
            <div className="mt-1 flex">
                {data.map((item) => (
                    <div
                        key={item.label}
                        className="flex-1 text-center text-[10px] text-muted-foreground"
                    >
                        {item.label}
                    </div>
                ))}
            </div>
        </div>
    );
}

export function DonutChart({
    data,
    total,
    totalLabel = 'Total',
    centerValue,
    valueFormatter = (value: number) => num(value, 0),
}: {
    data: ChartDatum[];
    total?: number;
    totalLabel?: string;
    centerValue?: string;
    valueFormatter?: (value: number) => string;
}) {
    const filtered = data.filter((item) => item.value > 0);
    const sum = total ?? filtered.reduce((carry, item) => carry + item.value, 0);
    const slices = filtered.length > 0 ? filtered : [{ label: '-', value: 0 }];
    let offset = 0;
    const radius = 42;
    const circumference = 2 * Math.PI * radius;

    return (
        <div className="flex flex-col items-center gap-5 sm:flex-row">
            <div className="relative size-40 shrink-0">
                <svg viewBox="0 0 100 100" className="size-full -rotate-90">
                    <circle
                        cx="50"
                        cy="50"
                        r={radius}
                        fill="none"
                        strokeWidth="11"
                        className="stroke-muted"
                    />
                    {slices.map((item, index) => {
                        const portion = sum > 0 ? item.value / sum : 0;
                        const dash = portion * circumference;
                        const element = (
                            <circle
                                key={item.label}
                                cx="50"
                                cy="50"
                                r={radius}
                                fill="none"
                                strokeWidth="11"
                                strokeLinecap="butt"
                                stroke={item.color ?? palette[index % palette.length]}
                                strokeDasharray={`${dash} ${circumference - dash}`}
                                strokeDashoffset={-offset}
                            >
                                <title>{`${item.label}: ${valueFormatter(item.value)}`}</title>
                            </circle>
                        );
                        offset += dash;

                        return element;
                    })}
                </svg>
                <div className="absolute inset-0 flex flex-col items-center justify-center">
                    <span className="text-lg font-bold">
                        {centerValue ?? valueFormatter(sum)}
                    </span>
                    <span className="text-[10px] tracking-wide text-muted-foreground uppercase">
                        {totalLabel}
                    </span>
                </div>
            </div>
            <ul className="w-full space-y-2">
                {data.map((item, index) => (
                    <li
                        key={item.label}
                        className="flex items-center justify-between gap-3 text-xs"
                    >
                        <span className="flex min-w-0 items-center gap-2">
                            <span
                                className="size-2.5 shrink-0 rounded-sm"
                                style={{
                                    backgroundColor:
                                        item.color ??
                                        palette[index % palette.length],
                                }}
                            />
                            <span className="truncate text-muted-foreground">
                                {item.label}
                            </span>
                        </span>
                        <span className="font-semibold whitespace-nowrap">
                            {valueFormatter(item.value)}
                        </span>
                    </li>
                ))}
            </ul>
        </div>
    );
}

export function RankingList({
    data,
    valueFormatter = (value: number) => num(value, 0),
    className,
}: {
    data: ChartDatum[];
    valueFormatter?: (value: number) => string;
    className?: string;
}) {
    const max = Math.max(...data.map((item) => item.value), 1);

    return (
        <ul className={cn('space-y-3', className)}>
            {data.length === 0 && (
                <li className="py-6 text-center text-xs text-muted-foreground">
                    Belum ada data.
                </li>
            )}
            {data.map((item, index) => (
                <li key={item.label} className="space-y-1">
                    <div className="flex items-center justify-between gap-3 text-xs">
                        <span className="flex min-w-0 items-center gap-2">
                            <span className="flex size-5 shrink-0 items-center justify-center rounded bg-success/10 text-[10px] font-bold text-success">
                                {index + 1}
                            </span>
                            <span className="truncate">{item.label}</span>
                        </span>
                        <span className="font-semibold whitespace-nowrap">
                            {valueFormatter(item.value)}
                        </span>
                    </div>
                    <div className="h-1.5 overflow-hidden rounded-full bg-muted">
                        <div
                            className="h-full rounded-full bg-chart-1"
                            style={{
                                width: `${(item.value / max) * 100}%`,
                                backgroundColor:
                                    item.color ?? palette[index % palette.length],
                            }}
                        />
                    </div>
                </li>
            ))}
        </ul>
    );
}
