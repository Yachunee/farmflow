import { Cpu } from 'lucide-react';

import { Page } from '@/components/page-header';
import { SectionCard } from '@/components/section-card';
import { EmptyState } from '@/components/ui/empty-state';
import { dateTime, percent, timeAgo } from '@/lib/format';
import { cn } from '@/lib/utils';

type Device = {
    id: number;
    device_code: string;
    name: string;
    firmware_version: string | null;
    status: string;
    online: boolean;
    last_seen_at: string | null;
    sensors: { id: number; channel: number; type: string; location: string | null; value: number | null; recorded_at: string | null; active: boolean }[];
};

export function OnlineDot({ online }: { online: boolean }) {
    return (
        <span
            className={cn('size-2.5 shrink-0 rounded-full', online ? 'bg-good shadow-[0_0_0_4px_rgb(52_128_75/0.15)]' : 'bg-dry')}
            aria-label={online ? 'Online' : 'Offline'}
        />
    );
}

export default function DeviceStatus({ devices }: { devices: Device[] }) {
    return (
        <Page title="Device status" description="Controller health and the latest value on every channel.">
            {devices.length === 0 && <EmptyState icon={Cpu} title="No ESP32 registered" className="bg-card" />}
            {devices.map((device) => (
                <SectionCard
                    key={device.id}
                    title={`${device.device_code} · ${device.name}`}
                    description={`Last seen ${timeAgo(device.last_seen_at)} · firmware ${device.firmware_version ?? '—'} · ${device.status}`}
                    action={
                        <span className="inline-flex items-center gap-2 text-sm font-semibold">
                            <OnlineDot online={device.online} />
                            {device.online ? 'Online' : 'Offline'}
                        </span>
                    }
                >
                    <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                        {device.sensors.map((sensor) => (
                            <div key={sensor.id} className="rounded-[13px] border bg-[#fbfcf8] p-4 dark:bg-[#223126]">
                                <p className="text-[10px] font-bold tracking-[0.14em] text-primary uppercase">
                                    CH {sensor.channel} · {sensor.type}
                                </p>
                                <p className="truncate text-sm font-semibold">{sensor.location ?? 'Unassigned'}</p>
                                <p className="mt-2 text-xl font-extrabold tabular-nums">{percent(sensor.value)}</p>
                                <p className="text-[11px] text-muted-foreground">
                                    {sensor.active ? dateTime(sensor.recorded_at) : 'Channel off'}
                                </p>
                            </div>
                        ))}
                    </div>
                </SectionCard>
            ))}
        </Page>
    );
}
