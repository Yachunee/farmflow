import { Link, router, usePage } from '@inertiajs/react';

import {
    RecommendationList,
    ScheduleManager,
    triggerLabel,
    WateringControl,
    type Recommendation,
    type Schedule,
    type WateringControlState,
} from '@/components/irrigation';
import { RainDelayNotice, type WeatherOutlook } from '@/components/weather';
import { Droplets, Pencil, Thermometer, Timer, Trash2 } from 'lucide-react';

import { TrendChart } from '@/components/charts';
import { Page } from '@/components/page-header';
import { InfoRow, SectionCard } from '@/components/section-card';
import { StatCard, StatGrid } from '@/components/stat-card';
import { Button } from '@/components/ui/button';
import { EmptyState } from '@/components/ui/empty-state';
import { MoistureBar, MoistureStatusBadge } from '@/components/zone-card';
import { dateTime, percent, timeAgo } from '@/lib/format';
import farm from '@/routes/farm';
import type { ZoneSummary } from '@/types';

type Props = {
    zone: ZoneSummary;
    location: { latitude: string | null; longitude: string | null };
    sensors: { id: number; device: string; channel: number; type: string; active: boolean }[];
    readings: { time: string; moisture: number | null; temperature: number | null }[];
    cropHistory: { id: number; crop: string; planting_date: string | null; growth_stage: string | null; active: boolean }[];
    wateringLogs: { id: number; start_time: string; end_time: string | null; mode: string; trigger: string | null; status: string; liters: number | null; by: string | null }[];
    control: WateringControlState;
    outlook: WeatherOutlook;
    timezone: string;
    schedules: Schedule[];
    recommendations: Recommendation[];
};

export default function LocationShow({
    zone,
    location,
    sensors,
    readings,
    cropHistory,
    wateringLogs,
    control,
    outlook,
    timezone,
    schedules,
    recommendations,
}: Props) {
    const { can } = usePage().props.auth;
    const remove = () => {
        if (window.confirm(`Delete ${zone.name}? Its readings, crop history and watering logs are removed too.`)) {
            router.delete(farm.locations.destroy.url(zone.id));
        }
    };

    return (
        <Page
            title={zone.name}
            description={zone.description ?? undefined}
            breadcrumbs={[
                { title: 'Zones', href: farm.locations.index.url() },
                { title: zone.name, href: farm.locations.show.url(zone.id) },
            ]}
            actions={
                <>
                    <Button asChild variant="outline">
                        <Link href={farm.locations.edit(zone.id)}>
                            <Pencil />
                            Edit
                        </Link>
                    </Button>
                    <Button variant="ghost" className="text-destructive" onClick={remove} aria-label="Delete zone">
                        <Trash2 />
                    </Button>
                </>
            }
        >
            <StatGrid>
                <StatCard
                    label="Soil moisture"
                    value={percent(zone.moisture)}
                    icon={Droplets}
                    hint={<MoistureStatusBadge status={zone.status} />}
                />
                <StatCard
                    label="Temperature"
                    value={zone.temperature === null ? '—' : `${zone.temperature.toFixed(1)}°C`}
                    icon={Thermometer}
                    hint={`Updated ${timeAgo(zone.recorded_at)}`}
                />
                <StatCard
                    label="Moisture range"
                    value={`${zone.dry_threshold ?? '—'}–${zone.wet_threshold ?? '—'}%`}
                    hint={<MoistureBar value={zone.moisture} dry={zone.dry_threshold} wet={zone.wet_threshold} />}
                />
                <StatCard label="Irrigation mode" value={zone.irrigation_mode.toUpperCase()} icon={Timer} hint={zone.crop ?? 'No crop'} />
            </StatGrid>

            <div className="grid gap-5 md:gap-6 xl:grid-cols-2">
                <SectionCard title="Watering" description="Open the valve by hand. Automatic mode also stops at the wet threshold.">
                    <div className="flex flex-col gap-4">
                        {control.weather_aware && <RainDelayNotice outlook={outlook} />}
                        {can['irrigation.manual'] ? (
                            <WateringControl zoneId={zone.id} control={control} outlook={outlook} />
                        ) : (
                            <p className="text-sm text-muted-foreground">{control.busy ? 'Watering now.' : 'Not watering.'}</p>
                        )}
                    </div>
                </SectionCard>
                <SectionCard title="Recommendations" description="What the system decided for this zone, and why.">
                    {recommendations.length === 0 ? (
                        <p className="text-sm text-muted-foreground">No recommendations yet.</p>
                    ) : (
                        <RecommendationList items={recommendations} canAct={Boolean(can['irrigation.manage'])} />
                    )}
                </SectionCard>
            </div>

            {can['schedules.manage'] && (
                <SectionCard title="Watering schedules" description={`Fixed start times in the farm's timezone (${timezone}).`}>
                    <ScheduleManager zoneId={zone.id} schedules={schedules} timezone={timezone} />
                </SectionCard>
            )}

            <div className="grid gap-5 md:gap-6 xl:grid-cols-2">
                <SectionCard title="Soil moisture, 48 hours">
                    {readings.length === 0 ? (
                        <EmptyState title="No readings yet" />
                    ) : (
                        <TrendChart data={readings} series={[{ key: 'moisture', label: 'Moisture' }]} height={260} />
                    )}
                </SectionCard>
                <SectionCard title="Temperature, 48 hours">
                    {readings.length === 0 ? (
                        <EmptyState title="No readings yet" />
                    ) : (
                        <TrendChart
                            data={readings.map((reading) => ({ time: reading.time, temperature: reading.temperature }))}
                            series={[{ key: 'temperature', label: 'Temperature', color: 'var(--chart-2)' }]}
                            unit="°C"
                            height={260}
                        />
                    )}
                </SectionCard>
            </div>

            <div className="grid gap-5 md:gap-6 lg:grid-cols-3">
                <SectionCard title="Sensor channels">
                    {sensors.length === 0 ? (
                        <p className="text-sm text-muted-foreground">No sensor is wired to this zone. The System Administrator assigns channels.</p>
                    ) : (
                        sensors.map((sensor) => (
                            <InfoRow key={sensor.id} label={`${sensor.device} · CH ${sensor.channel}`}>
                                {sensor.type}
                                {!sensor.active && ' (off)'}
                            </InfoRow>
                        ))
                    )}
                    {location.latitude && location.longitude && (
                        <InfoRow label="GPS">
                            {location.latitude}, {location.longitude}
                        </InfoRow>
                    )}
                </SectionCard>

                <SectionCard title="Crop history">
                    {cropHistory.length === 0 ? (
                        <p className="text-sm text-muted-foreground">No crop assigned yet.</p>
                    ) : (
                        cropHistory.map((planting) => (
                            <InfoRow key={planting.id} label={planting.planting_date ?? 'Undated'}>
                                {planting.crop}
                                {planting.active ? ` · ${planting.growth_stage ?? 'Active'}` : ' · ended'}
                            </InfoRow>
                        ))
                    )}
                </SectionCard>

                <SectionCard title="Recent watering">
                    {wateringLogs.length === 0 ? (
                        <p className="text-sm text-muted-foreground">No watering recorded.</p>
                    ) : (
                        wateringLogs.map((log) => (
                            <InfoRow key={log.id} label={dateTime(log.start_time)}>
                                {triggerLabel[log.trigger ?? ''] ?? log.mode} · {log.status.replace('_', ' ')}
                                {log.liters !== null && ` · ${Math.round(log.liters)} L`}
                                {log.by && ` · ${log.by}`}
                            </InfoRow>
                        ))
                    )}
                </SectionCard>
            </div>
        </Page>
    );
}
