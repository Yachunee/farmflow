import { Link } from '@inertiajs/react';
import { Cpu, MapPinned, Radio, Users } from 'lucide-react';

import { Page } from '@/components/page-header';
import { SectionCard } from '@/components/section-card';
import { StatCard, StatGrid } from '@/components/stat-card';
import { Button } from '@/components/ui/button';
import { EmptyState } from '@/components/ui/empty-state';
import { OnlineDot } from '@/pages/devices/status';
import { timeAgo } from '@/lib/format';
import admin from '@/routes/admin';

type Props = {
    stats: { farmAdmins: number; activeFarmAdmins: number; devices: number; devicesOnline: number; sensorChannels: number; zones: number };
    devices: { id: string; code: string; name: string; status: string; online: boolean; last_seen_at: string | null; sensors: number }[];
    recentLogins: { id: number; name: string; email: string; role: string | null; last_login_at: string | null }[];
};

const roleLabel: Record<string, string> = { 'system-admin': 'System Admin', 'farm-admin': 'Farm Admin' };

export default function AdminDashboard({ stats, devices, recentLogins }: Props) {
    return (
        <Page title="Platform overview" description="Accounts, controllers and system activity.">
            <StatGrid>
                <StatCard label="Farm administrators" value={stats.farmAdmins} icon={Users} hint={`${stats.activeFarmAdmins} active`} />
                <StatCard label="ESP32 online" value={`${stats.devicesOnline} / ${stats.devices}`} icon={Cpu} hint="Checked in within 2 minutes" />
                <StatCard label="Sensor channels" value={stats.sensorChannels} icon={Radio} hint="Across all controllers" />
                <StatCard label="Monitoring zones" value={stats.zones} icon={MapPinned} hint="Configured by farm admins" />
            </StatGrid>

            <div className="grid gap-5 md:gap-6 lg:grid-cols-[1.3fr_1fr]">
                <SectionCard
                    title="Controllers"
                    action={
                        <Button asChild variant="outline" size="sm">
                            <Link href={admin.devices.index()}>Manage</Link>
                        </Button>
                    }
                >
                    {devices.length === 0 ? (
                        <EmptyState icon={Cpu} title="No ESP32 registered" />
                    ) : (
                        <ul className="divide-y">
                            {devices.map((device) => (
                                <li key={device.id}>
                                    <Link href={admin.devices.show(device.id)} className="flex items-center gap-3 py-3 hover:text-primary">
                                        <OnlineDot online={device.online} />
                                        <div className="min-w-0 flex-1">
                                            <p className="truncate text-sm font-semibold">{device.code}</p>
                                            <p className="truncate text-[12px] text-muted-foreground">{device.name}</p>
                                        </div>
                                        <div className="text-right text-[12px] text-muted-foreground">
                                            <p>{device.sensors} channels</p>
                                            <p>{timeAgo(device.last_seen_at)}</p>
                                        </div>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </SectionCard>

                <SectionCard title="Recent sign-ins">
                    {recentLogins.length === 0 ? (
                        <p className="text-sm text-muted-foreground">No sign-ins recorded yet.</p>
                    ) : (
                        <ul className="divide-y">
                            {recentLogins.map((login) => (
                                <li key={login.id} className="flex items-center justify-between gap-3 py-3">
                                    <div className="min-w-0">
                                        <p className="truncate text-sm font-semibold">{login.name}</p>
                                        <p className="truncate text-[12px] text-muted-foreground">{roleLabel[login.role ?? ''] ?? '—'}</p>
                                    </div>
                                    <p className="shrink-0 text-[12px] text-muted-foreground">{timeAgo(login.last_login_at)}</p>
                                </li>
                            ))}
                        </ul>
                    )}
                </SectionCard>
            </div>
        </Page>
    );
}
