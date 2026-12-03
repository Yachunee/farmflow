import { CloudRain, Snowflake, Sun, TriangleAlert } from 'lucide-react';
import {
    Bar,
    CartesianGrid,
    ComposedChart,
    Line,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';

import { hourLabel, timeAgo } from '@/lib/format';
import { cn } from '@/lib/utils';
import { celsius, millimeters, weatherCondition } from '@/lib/weather';

export type WeatherOutlook = {
    available: boolean;
    stale: boolean;
    fetched_at: string | null;
    hours: number;
    rain_mm: number;
    max_probability: number;
    et0_mm: number;
    min_temperature: number | null;
    max_temperature: number | null;
    rain_expected: boolean;
};

export type WeatherWarning = {
    type: 'frost' | 'heat' | 'heavy_rain';
    message: string;
};

export type WeatherHour = {
    time: string;
    temperature: number | null;
    humidity: number | null;
    rain: number | null;
    probability: number | null;
    et0: number | null;
    code: number | null;
    wind: number | null;
};

const warningIcon = { frost: Snowflake, heat: Sun, heavy_rain: CloudRain };

/** Frost / heat / heavy-rain banners. */
export function WeatherWarnings({ warnings }: { warnings: WeatherWarning[] }) {
    if (warnings.length === 0) {
        return null;
    }

    return (
        <div className="flex flex-col gap-2" role="status">
            {warnings.map((warning) => {
                const Icon = warningIcon[warning.type] ?? TriangleAlert;

                return (
                    <p
                        key={warning.type}
                        className="flex items-start gap-2 rounded-[12px] border-l-4 border-warning bg-warning/10 p-3 text-sm"
                    >
                        <Icon className="mt-0.5 size-4 shrink-0 text-warning" />
                        {warning.message}
                    </p>
                );
            })}
        </div>
    );
}

/** Whether automatic watering is running normally or paused for rain, with the numbers behind it. */
export function RainDelayNotice({
    outlook,
    className,
}: {
    outlook: WeatherOutlook;
    className?: string;
}) {
    if (!outlook.available) {
        return (
            <p
                className={cn(
                    'rounded-[12px] bg-muted p-3 text-[13px] text-muted-foreground',
                    className,
                )}
            >
                No forecast yet. Watering follows soil moisture only until the
                first forecast arrives.
            </p>
        );
    }

    return (
        <div
            className={cn(
                'rounded-[12px] border-l-4 p-3 text-[13px]',
                outlook.rain_expected
                    ? 'border-info bg-info/10'
                    : 'border-[#69a94e] bg-leaf-soft',
                className,
            )}
        >
            <p className="font-bold">
                {outlook.rain_expected
                    ? 'Rain expected: automatic watering paused'
                    : 'No significant rain expected'}
            </p>
            <p className="mt-0.5 text-muted-foreground">
                Next {outlook.hours} h: {millimeters(outlook.rain_mm)} rain, up
                to {Math.round(outlook.max_probability)}% chance,
                evapotranspiration {millimeters(outlook.et0_mm)}.
                {outlook.stale &&
                    ` Forecast last updated ${timeAgo(outlook.fetched_at)}.`}
            </p>
        </div>
    );
}

/** Compact current-conditions line for dashboards. */
export function CurrentConditions({
    code,
    temperature,
    humidity,
}: {
    code: number | null;
    temperature: number | null;
    humidity: number | null;
}) {
    const condition = weatherCondition(code);
    const Icon = condition.icon;

    return (
        <div className="flex items-center gap-3">
            <Icon className="size-9 text-info" aria-hidden />
            <div>
                <p className="text-xl font-extrabold text-forest tabular-nums dark:text-[#a9dda5]">
                    {celsius(temperature)}
                </p>
                <p className="text-[12px] text-muted-foreground">
                    {condition.label}
                    {humidity !== null &&
                        ` · ${Math.round(humidity)}% humidity`}
                </p>
            </div>
        </div>
    );
}

const axis = {
    tickLine: false,
    axisLine: false,
    fontSize: 11,
    stroke: 'var(--muted-foreground)',
};

/** Hourly rain (bars, mm) with rain probability (line, %). */
export function RainChart({
    data,
    height = 260,
}: {
    data: WeatherHour[];
    height?: number;
}) {
    return (
        <div style={{ height }} className="-ml-2">
            <ResponsiveContainer width="100%" height="100%">
                <ComposedChart
                    data={data}
                    margin={{ top: 8, right: 8, bottom: 0, left: 0 }}
                >
                    <CartesianGrid vertical={false} stroke="var(--border)" />
                    <XAxis
                        dataKey="time"
                        {...axis}
                        tickFormatter={(value: string) => hourLabel(value)}
                        minTickGap={28}
                    />
                    <YAxis
                        yAxisId="mm"
                        {...axis}
                        width={36}
                        unit="mm"
                        allowDecimals
                    />
                    <YAxis
                        yAxisId="pct"
                        orientation="right"
                        {...axis}
                        width={36}
                        unit="%"
                        domain={[0, 100]}
                    />
                    <Tooltip
                        contentStyle={{
                            background: '#1b3525',
                            border: 'none',
                            borderRadius: 10,
                            color: '#fff',
                            fontSize: 12,
                        }}
                        labelStyle={{ color: '#b9dcaa' }}
                        labelFormatter={(value) =>
                            new Date(String(value)).toLocaleString()
                        }
                    />
                    <Bar
                        yAxisId="mm"
                        dataKey="rain"
                        name="Rain (mm)"
                        fill="var(--chart-2)"
                        radius={[3, 3, 0, 0]}
                    />
                    <Line
                        yAxisId="pct"
                        type="monotone"
                        dataKey="probability"
                        name="Chance (%)"
                        stroke="var(--info)"
                        strokeWidth={2}
                        dot={false}
                    />
                </ComposedChart>
            </ResponsiveContainer>
        </div>
    );
}
