import { Link } from '@inertiajs/react';
import { Thermometer } from 'lucide-react';

import { timeAgo } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { MoistureStatus, ZoneSummary } from '@/types';

const statusStyle: Record<MoistureStatus, { label: string; className: string }> = {
    dry: { label: 'Dry', className: 'text-dry bg-dry/10 border-dry/25' },
    good: { label: 'Good', className: 'text-good bg-good/10 border-good/25' },
    wet: { label: 'Wet', className: 'text-wet bg-wet/10 border-wet/25' },
    unknown: { label: 'No data', className: 'text-muted-foreground bg-muted border-border' },
};

export function MoistureStatusBadge({ status }: { status: MoistureStatus }) {
    const style = statusStyle[status];

    return (
        <span
            className={cn(
                'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-bold',
                style.className,
            )}
        >
            <span className="size-1.5 rounded-full bg-current" />
            {style.label}
        </span>
    );
}

/** Capstone moisture bar; tick marks show the zone's dry and wet thresholds. */
export function MoistureBar({
    value,
    dry,
    wet,
}: {
    value: number | null;
    dry?: number | null;
    wet?: number | null;
}) {
    const width = Math.max(0, Math.min(100, value ?? 0));

    return (
        <div
            className="relative h-[7px] w-full rounded-full bg-[#e7eddf] dark:bg-[#2c3d30]"
            role="meter"
            aria-label="Soil moisture"
            aria-valuemin={0}
            aria-valuemax={100}
            aria-valuenow={value ?? undefined}
            aria-valuetext={value === null ? 'No reading' : `${value}%`}
        >
            <div className="bar-moisture h-full rounded-full transition-[width] duration-700" style={{ width: `${width}%` }} />
            {[dry, wet].map(
                (mark, index) =>
                    mark !== null &&
                    mark !== undefined && (
                        <span
                            key={index}
                            className="absolute -top-[3px] h-[13px] w-0.5 rounded bg-forest/40 dark:bg-white/40"
                            style={{ left: `${mark}%` }}
                        />
                    ),
            )}
        </div>
    );
}

const modeLabel = { auto: 'Auto', manual: 'Manual', off: 'Off' } as const;

/** Capstone .row-card for one irrigation zone. */
export function ZoneCard({ zone, href }: { zone: ZoneSummary; href?: string }) {
    const body = (
        <>
            <div className="flex items-start justify-between gap-3">
                <div className="min-w-0">
                    <p className="text-[10px] font-bold tracking-[0.14em] text-primary uppercase">
                        {zone.code} · {modeLabel[zone.irrigation_mode]}
                    </p>
                    <h3 className="truncate text-[15px] font-bold">{zone.name}</h3>
                    <p className="truncate text-[12px] text-muted-foreground">
                        {zone.crop ?? 'No crop assigned'}
                        {zone.growth_stage && ` · ${zone.growth_stage}`}
                    </p>
                </div>
                <MoistureStatusBadge status={zone.status} />
            </div>
            <div className="mt-3 flex items-end justify-between gap-3">
                <p className="text-2xl font-extrabold text-forest tabular-nums dark:text-[#a9dda5]">
                    {zone.moisture === null ? '—' : `${zone.moisture.toFixed(1)}%`}
                </p>
                <p className="flex items-center gap-1 text-[12px] text-muted-foreground">
                    <Thermometer className="size-3.5" />
                    {zone.temperature === null ? '—' : `${zone.temperature.toFixed(1)}°C`}
                </p>
            </div>
            <div className="mt-2">
                <MoistureBar value={zone.moisture} dry={zone.dry_threshold} wet={zone.wet_threshold} />
            </div>
            <p className="mt-2 text-[11px] text-muted-foreground">
                Updated {timeAgo(zone.recorded_at)}
            </p>
        </>
    );

    const className =
        'block rounded-[13px] border bg-[#fbfcf8] p-4 transition-all dark:bg-[#223126]';

    return href ? (
        <Link
            href={href}
            prefetch
            className={cn(className, 'hover:-translate-y-0.5 hover:border-[#c9ddc2] hover:shadow-card motion-reduce:hover:translate-y-0 dark:hover:bg-[#293b2d]')}
        >
            {body}
        </Link>
    ) : (
        <div className={className}>{body}</div>
    );
}
