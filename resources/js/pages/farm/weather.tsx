import { Link, router } from '@inertiajs/react';
import { CloudSun, Droplets, RefreshCw, Thermometer, Wind } from 'lucide-react';
import { useState } from 'react';

import { TrendChart } from '@/components/charts';
import { Page } from '@/components/page-header';
import { SectionCard } from '@/components/section-card';
import { StatCard, StatGrid } from '@/components/stat-card';
import { Button } from '@/components/ui/button';
import { EmptyState } from '@/components/ui/empty-state';
import {
    RainChart,
    RainDelayNotice,
    WeatherWarnings,
    type WeatherHour,
    type WeatherOutlook,
    type WeatherWarning,
} from '@/components/weather';
import { timeAgo } from '@/lib/format';
import { celsius, millimeters, weatherCondition, weekday } from '@/lib/weather';
import farm from '@/routes/farm';

type Props = {
    hasCoordinates: boolean;
    timezone: string;
    current: WeatherHour | null;
    outlook: WeatherOutlook;
    warnings: WeatherWarning[];
    hourly: WeatherHour[];
    daily: {
        date: string;
        min: number | null;
        max: number | null;
        rain: number;
        probability: number;
        et0: number;
        code: number | null;
    }[];
};

export default function Weather({
    hasCoordinates,
    timezone,
    current,
    outlook,
    warnings,
    hourly,
    daily,
}: Props) {
    const [refreshing, setRefreshing] = useState(false);
    const condition = weatherCondition(current?.code ?? null);

    const refresh = () =>
        router.post(
            farm.weather.refresh.url(),
            {},
            {
                preserveScroll: true,
                onStart: () => setRefreshing(true),
                onFinish: () => setRefreshing(false),
            },
        );

    return (
        <Page
            title="Weather"
            description={`Open-Meteo forecast for your farm (${timezone}). Updated ${timeAgo(outlook.fetched_at)}.`}
            actions={
                hasCoordinates && (
                    <Button
                        variant="outline"
                        onClick={refresh}
                        disabled={refreshing}
                    >
                        <RefreshCw
                            className={refreshing ? 'animate-spin' : undefined}
                        />
                        Refresh forecast
                    </Button>
                )
            }
        >
            {!hasCoordinates ? (
                <SectionCard title="Set your farm location">
                    <EmptyState
                        icon={CloudSun}
                        title="No coordinates yet"
                        description="The forecast needs your farm's latitude and longitude."
                    />
                    <div className="mt-3 flex justify-center">
                        <Button asChild>
                            <Link href={farm.profile.edit()}>
                                Open farm profile
                            </Link>
                        </Button>
                    </div>
                </SectionCard>
            ) : (
                <>
                    <WeatherWarnings warnings={warnings} />
                    <RainDelayNotice outlook={outlook} />

                    <StatGrid>
                        <StatCard
                            label="Now"
                            value={celsius(current?.temperature)}
                            icon={condition.icon}
                            hint={condition.label}
                        />
                        <StatCard
                            label={`Rain, next ${outlook.hours} h`}
                            value={millimeters(outlook.rain_mm)}
                            icon={Droplets}
                            hint={`Up to ${Math.round(outlook.max_probability)}% chance`}
                        />
                        <StatCard
                            label={`Evapotranspiration, next ${outlook.hours} h`}
                            value={millimeters(outlook.et0_mm)}
                            icon={Thermometer}
                            hint="Water the crops will lose (ET₀)"
                        />
                        <StatCard
                            label="Wind"
                            value={
                                current?.wind === null ||
                                current?.wind === undefined
                                    ? '—'
                                    : `${Math.round(current.wind)} km/h`
                            }
                            icon={Wind}
                            hint={
                                current?.humidity === null ||
                                current?.humidity === undefined
                                    ? undefined
                                    : `${Math.round(current.humidity)}% humidity`
                            }
                        />
                    </StatGrid>

                    <SectionCard
                        title="7-day forecast"
                        description="Daily range, rain total and highest chance of rain."
                    >
                        {daily.length === 0 ? (
                            <EmptyState
                                title="No forecast yet"
                                description="Refresh to pull the first forecast."
                            />
                        ) : (
                            <ul className="grid grid-cols-2 gap-3 sm:grid-cols-4 xl:grid-cols-7">
                                {daily.map((day) => {
                                    const dayCondition = weatherCondition(
                                        day.code,
                                    );
                                    const Icon = dayCondition.icon;

                                    return (
                                        <li
                                            key={day.date}
                                            className="rounded-[12px] border p-3 text-center"
                                        >
                                            <p className="text-[12px] font-semibold text-muted-foreground">
                                                {weekday(day.date)}
                                            </p>
                                            <Icon
                                                className="mx-auto my-2 size-7 text-info"
                                                aria-label={dayCondition.label}
                                            />
                                            <p className="text-sm font-bold tabular-nums">
                                                {celsius(day.max)}{' '}
                                                <span className="font-normal text-muted-foreground">
                                                    / {celsius(day.min)}
                                                </span>
                                            </p>
                                            <p className="mt-1 text-[12px] text-muted-foreground tabular-nums">
                                                {millimeters(day.rain)} ·{' '}
                                                {Math.round(day.probability)}%
                                            </p>
                                        </li>
                                    );
                                })}
                            </ul>
                        )}
                    </SectionCard>

                    <div className="grid gap-5 md:gap-6 xl:grid-cols-2">
                        <SectionCard
                            title="Rain, next 48 hours"
                            description="Hourly rain and chance of rain."
                        >
                            {hourly.length === 0 ? (
                                <EmptyState title="No forecast yet" />
                            ) : (
                                <RainChart data={hourly} />
                            )}
                        </SectionCard>
                        <SectionCard title="Temperature, next 48 hours">
                            {hourly.length === 0 ? (
                                <EmptyState title="No forecast yet" />
                            ) : (
                                <TrendChart
                                    data={hourly}
                                    series={[
                                        {
                                            key: 'temperature',
                                            label: 'Temperature',
                                        },
                                    ]}
                                    unit="°C"
                                    height={260}
                                />
                            )}
                        </SectionCard>
                    </div>
                </>
            )}
        </Page>
    );
}
