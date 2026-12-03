import { Link } from '@inertiajs/react';
import { CloudSun, Cpu, Droplets, Gauge, MapPinned, TriangleAlert } from 'lucide-react';

import { TrendChart } from '@/components/charts';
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
};

export default function FarmDashboard({ stats, zones, moistureTrend, device }: Props) {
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
                    <SectionCard title="System recommendation">
                        {dryZones.length > 0 ? (
                            <div className="rounded-[12px] border-l-4 border-[#69a94e] bg-[linear-gradient(110deg,#f0f7e9,#f8faf2)] p-4 dark:bg-[linear-gradient(110deg,#223126,#1c2a20)]">
                                <p className="flex items-center gap-2 text-sm font-bold">
                                    <TriangleAlert className="size-4 text-warning" />
                                    Water {dryZones.map((zone) => zone.name).join(', ')}
                                </p>
                                <p className="mt-1 text-[12px] leading-relaxed text-muted-foreground">
                                    Moisture is below the dry threshold. Weather-aware recommendations arrive with the irrigation module.
                                </p>
                            </div>
                        ) : (
                            <p className="rounded-[12px] border-l-4 border-[#69a94e] bg-leaf-soft p-4 text-sm">
                                All zones are within their moisture range. No watering needed.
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

                    <SectionCard title="Weather">
                        <p className="flex items-center gap-3 text-sm text-muted-foreground">
                            <CloudSun className="size-8 text-info" />
                            Open-Meteo forecast and rainfall are planned for Phase 4.
                        </p>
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
