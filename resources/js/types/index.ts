import type { LucideIcon } from 'lucide-react';

export type * from './auth';

export type BreadcrumbItem = { title: string; href: string };

export type NavItem = {
    title: string;
    href: string;
    icon: LucideIcon;
    /** Permission required to see the item. */
    can?: string;
    /** Shown in the mobile bottom bar, in this order. */
    mobile?: number;
    /** Shorter label for the bottom bar when the title would truncate. */
    short?: string;
};

export type NavGroup = { title: string; items: NavItem[] };

export type MoistureStatus = 'dry' | 'good' | 'wet' | 'unknown';

export type ZoneSummary = {
    id: number;
    name: string;
    code: string;
    description: string | null;
    irrigation_mode: 'auto' | 'manual' | 'off';
    crop: string | null;
    growth_stage: string | null;
    moisture: number | null;
    temperature: number | null;
    recorded_at: string | null;
    dry_threshold: number | null;
    wet_threshold: number | null;
    status: MoistureStatus;
    sensor_count: number;
};
