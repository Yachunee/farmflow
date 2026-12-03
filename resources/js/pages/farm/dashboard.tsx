import { Link, usePage } from '@inertiajs/react';
import { CloudSun, Cpu, Droplets, Gauge, MapPinned, TriangleAlert, WifiOff } from 'lucide-react';

import { TrendChart } from '@/components/charts';
import { RecommendationList, type Recommendation } from '@/components/irrigation';
import { SetupChecklist, type SetupStep } from '@/components/setup-checklist';
import { CurrentConditions, RainDelayNotice, WeatherWarnings, type WeatherOutlook, type WeatherWarning } from '@/components/weather';
import { Page } from '@/components/page-header';
import { InfoRow, SectionCard } from '@/components/section-card';
import { StatCard, StatGrid } from '@/components/stat-card';
import { Button } from '@/components/ui/button';
import { EmptyState } from '@/components/ui/empty-state';
import { ZoneCard } from '@/components/zone-card';
import { dateTime, percent, timeAgo } from '@/lib/format';
import farm from '@/routes/farm';
import type { ZoneSummary } from '@/types';

type Props = {
    stats: {
        zones: number;
        deviceOnline: boolean | null;
        deviceLastSeen: string | null;
        averageMoisture: number | null;
        activeWatering: number;
        dryZones: number;
    };
    zones: ZoneSummary[];
    moistureTrend: Record<string, string | number>[];
    device: { code: string; name: string; online: boolean; last_seen_at: string | null; firmware_version: string | null } | null;
    weather: {
        hasCoordinates: boolean;
        current: { temperature: number | null; humidity: number | null; code: number | null } | null;
        outlook: WeatherOutlook;
        warnings: WeatherWarning[];
    };
    recommendations: Recommendation[];
    failedCommands: { id: number; zone: string | null; type: string; error: string; at: string }[];
    setup: SetupStep[];
};

export default function FarmDashboard({ stats, zones, moistureTrend, device, weather, recommendations, failedCommands, setup }: Props) {
    const { can } = usePage().props.auth;
    const dryZones = zones.filter((zone) => zone.status === 'dry');

    return (
        <Page
            title="Farm dashboard"
            description="Live soil moisture across your irrigation zones."
            actions={
                <Button asChild variant="outline">
                    <Link href={farm.locations.create()}>
                        <MapPinned />
                        Add zone
                    </Link>
                </Button>
            }
        >
            <SetupChecklist steps={setup} />
            {device && !device.online && (
                <p className="flex items-start gap-2 rounded-[12px] border-l-4 border-warning bg-warning/10 p-3 text-sm" role="status">
                    <WifiOff className="mt-0.5 size-4 shrink-0 text-warning" />
                    {device.last_seen_at
                        ? `The ESP32 controller has been offline since ${dateTime(device.last_seen_at)}. Automatic watering cannot reach the valves.`
                        : 'The ESP32 controller has not connected yet. Power it on with its API token to start readings and watering.'}
                </p>
            )}
            {failedCommands.map((command) => (
                <p key={command.id} className="flex items-start gap-2 rounded-[12px] border-l-4 border-destructive bg-destructive/10 p-3 text-sm" role="alert">
                    <TriangleAlert className="mt-0.5 size-4 shrink-0 text-destructive" />
                    {command.zone ?? 'A zone'}: valve command failed ({command.error}) {timeAgo(command.at)}.
                </p>
            ))}
            <WeatherWarnings warnings={weather.warnings} />

            <StatGrid>
                <StatCard label="Average soil moisture" value={percent(stats.averageMoisture)} icon={Droplets} hint="Latest reading per zone" />
                <StatCard label="Monitoring zones" value={stats.zones} icon={MapPinned} hint={stats.dryZones ? `${stats.dryZones} need water` : 'All zones in range'} />
                <StatCard
                    label="ESP32 controller"
                    value={stats.deviceOnline === null ? '—' : stats.deviceOnline ? 'Online' : 'Offline'}
                    icon={Cpu}
                    hint={`Last seen ${timeAgo(stats.deviceLastSeen)}`}
                />
                <StatCard label="Watering now" value={stats.activeWatering} icon={Gauge} hint="Valves currently open" />
            </StatGrid>

            <div className="grid gap-5 lg:grid-cols-[1.4fr_1fr] md:gap-6">
                <SectionCard title="Zone status" description="Moisture against each zone's dry and wet thresholds.">
                    {zones.length === 0 ? (
                        <EmptyState
                            icon={MapPinned}
                            title="No zones yet"
                            description="Add your first monitoring zone to start tracking moisture."
                        />
                    ) : (
                        <div className="grid gap-3 sm:grid-cols-2">
                            {zones.map((zone) => (
                                <ZoneCard key={zone.id} zone={zone} href={farm.locations.show.url(zone.id)} />
                            ))}
                        </div>
                    )}
                </SectionCard>

                <div className="flex flex-col gap-5 md:gap-6">
                    <SectionCard title="System recommendations" description="Weather-aware decisions waiting for you.">
                        {recommendations.length > 0 ? (
                            <RecommendationList items={recommendations} showZone canAct={Boolean(can['irrigation.manage'])} />
                        ) : (
                            <p className="rounded-[12px] border-l-4 border-[#69a94e] bg-leaf-soft p-4 text-sm">
                                {zones.length === 0
                                    ? 'Recommendations appear once your zones are reporting soil moisture.'
                                    : dryZones.length > 0
                                    ? `${dryZones.map((zone) => zone.name).join(', ')} ${dryZones.length === 1 ? 'is' : 'are'} below the dry threshold and being handled automatically.`
                                    : 'All zones are within their moisture range. No watering needed.'}
                            </p>
                        )}
                    </SectionCard>

                    <SectionCard title="Controller">
                        {device ? (
                            <>
                                <InfoRow label="Device">{device.code}</InfoRow>
                                <InfoRow label="Name">{device.name}</InfoRow>
                                <InfoRow label="Status">{device.online ? 'Online' : 'Offline'}</InfoRow>
                                <InfoRow label="Last seen">{dateTime(device.last_seen_at)}</InfoRow>
                                <InfoRow label="Firmware">{device.firmware_version ?? '—'}</InfoRow>
                            </>
                        ) : (
                            <p className="text-sm text-muted-foreground">No ESP32 is registered for this farm yet.</p>
                        )}
                    </SectionCard>

                    <SectionCard
                        title="Weather"
                        action={
                            can['weather.view'] && (
                                <Button asChild variant="ghost" size="sm">
                                    <Link href={farm.weather.index()}>Forecast</Link>
                                </Button>
                            )
                        }
                    >
                        {!weather.hasCoordinates ? (
                            <p className="flex items-center gap-3 text-sm text-muted-foreground">
                                <CloudSun className="size-8 text-info" />
                                Add your farm's coordinates on the farm profile to get the forecast.
                            </p>
                        ) : (
                            <div className="flex flex-col gap-3">
                                {weather.current && (
                                    <CurrentConditions code={weather.current.code} temperature={weather.current.temperature} humidity={weather.current.humidity} />
                                )}
                                <RainDelayNotice outlook={weather.outlook} />
                            </div>
                        )}
                    </SectionCard>
                </div>
            </div>

            <SectionCard title="Soil moisture, last 24 hours" description="Hourly average per zone.">
                {moistureTrend.length === 0 ? (
                    <EmptyState title="No readings yet" description="Readings appear once the ESP32 starts reporting." />
                ) : (
                    <TrendChart data={moistureTrend} series={zones.map((zone) => ({ key: zone.code, label: zone.name }))} />
                )}
            </SectionCard>
        </Page>
    );
}
