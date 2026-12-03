import {
    CartesianGrid,
    Legend,
    Line,
    LineChart,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';

import { hourLabel } from '@/lib/format';

const COLORS = ['var(--chart-1)', 'var(--chart-2)', 'var(--chart-3)', 'var(--chart-4)', 'var(--chart-5)'];

const reduceMotion =
    typeof window !== 'undefined' && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/** Capstone Chart.js look: dark tooltip, no vertical grid. */
export const tooltipStyle = {
    background: '#1b3525',
    border: 'none',
    borderRadius: 10,
    color: '#fff',
    fontSize: 12,
};

export const axis = { tickLine: false, axisLine: false, fontSize: 11, stroke: 'var(--muted-foreground)' };

export type Series = { key: string; label: string; color?: string };

/** One line per series over an ISO `time` axis. */
export function TrendChart({
    data,
    series,
    unit = '%',
    height = 300,
}: {
    data: Record<string, string | number | null>[];
    series: Series[];
    unit?: string;
    height?: number;
}) {
    return (
        <div style={{ height }} className="-ml-2">
            <ResponsiveContainer width="100%" height="100%">
                <LineChart data={data} margin={{ top: 8, right: 8, bottom: 0, left: 0 }}>
                    <CartesianGrid vertical={false} stroke="var(--border)" />
                    <XAxis
                        dataKey="time"
                        {...axis}
                        tickFormatter={(value: string) => hourLabel(value)}
                        minTickGap={28}
                    />
                    <YAxis {...axis} width={36} unit={unit} domain={['auto', 'auto']} />
                    <Tooltip
                        contentStyle={tooltipStyle}
                        labelStyle={{ color: '#b9dcaa' }}
                        labelFormatter={(value) => new Date(String(value)).toLocaleString()}
                        formatter={(value) => `${Number(value).toFixed(1)}${unit}`}
                    />
                    {series.length > 1 && <Legend iconType="circle" wrapperStyle={{ fontSize: 12 }} />}
                    {series.map((item, index) => (
                        <Line
                            key={item.key}
                            type="monotone"
                            dataKey={item.key}
                            name={item.label}
                            stroke={item.color ?? COLORS[index % COLORS.length]}
                            strokeWidth={2.5}
                            dot={false}
                            connectNulls
                            isAnimationActive={!reduceMotion}
                        />
                    ))}
                </LineChart>
            </ResponsiveContainer>
        </div>
    );
}
