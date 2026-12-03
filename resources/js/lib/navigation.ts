import admin from '@/routes/admin';
import audit from '@/routes/audit';
import devices from '@/routes/devices';
import farm from '@/routes/farm';
import type { NavGroup } from '@/types';
import {
    ChartColumn,
    CloudSun,
    Cpu,
    Gauge,
    LayoutGrid,
    MapPinned,
    Radio,
    ScrollText,
    Sprout,
    Tractor,
    Users,
} from 'lucide-react';

/** Sidebar and bottom-bar destinations; an item shows only when `auth.can[item.can]` is true. */
export const navGroups: NavGroup[] = [
    {
        title: 'Farm management',
        items: [
            { title: 'Farm dashboard', short: 'Farm', href: farm.dashboard.url(), icon: LayoutGrid, can: 'farm.view', mobile: 1 },
            { title: 'Zones', href: farm.locations.index.url(), icon: MapPinned, can: 'locations.manage', mobile: 2 },
            { title: 'Crops', href: farm.crops.index.url(), icon: Sprout, can: 'crops.manage', mobile: 3 },
            { title: 'Weather', href: farm.weather.index.url(), icon: CloudSun, can: 'weather.view' },
            { title: 'Water reports', short: 'Reports', href: farm.reports.index.url(), icon: ChartColumn, can: 'reports.view' },
            { title: 'Farm profile', href: farm.profile.edit.url(), icon: Tractor, can: 'farm.manage' },
        ],
    },
    {
        title: 'Platform',
        items: [
            { title: 'Platform overview', short: 'Overview', href: admin.dashboard.url(), icon: Gauge, can: 'dashboard.view', mobile: 1 },
            { title: 'Partner farms', short: 'Farms', href: admin.farms.index.url(), icon: Tractor, can: 'farms.manage' },
            { title: 'Farm admins', short: 'Admins', href: admin.users.index.url(), icon: Users, can: 'users.manage', mobile: 2 },
            { title: 'ESP32 devices', short: 'Devices', href: admin.devices.index.url(), icon: Cpu, can: 'devices.manage', mobile: 3 },
        ],
    },
    {
        title: 'Monitoring',
        items: [
            { title: 'Device status', short: 'Status', href: devices.status.url(), icon: Radio, can: 'devices.view', mobile: 4 },
            { title: 'Audit log', short: 'Audit', href: audit.index.url(), icon: ScrollText, can: 'audit.view' },
        ],
    },
];

export function visibleNavGroups(can: Record<string, boolean>): NavGroup[] {
    return navGroups
        .map((group) => ({
            ...group,
            items: group.items.filter((item) => !item.can || can[item.can]),
        }))
        .filter((group) => group.items.length > 0);
}

/** Active when the URL is the item or one of its children (dashboards match exactly). */
export function isActive(currentUrl: string, href: string): boolean {
    const path = currentUrl.split('?')[0];

    return path === href || (href.split('/').length > 2 && path.startsWith(`${href}/`));
}
