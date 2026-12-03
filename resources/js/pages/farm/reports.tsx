import { router } from '@inertiajs/react';
import { CloudRain, Download, Droplets, PiggyBank, Sun } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import {
    Bar,
    BarChart,
    CartesianGrid,
    ComposedChart,
    Legend,
    Line,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';

import { axis, tooltipStyle } from '@/components/charts';
import { Field, NativeSelect } from '@/components/field';
import { triggerLabel } from '@/components/irrigation';
import { Page } from '@/components/page-header';
import { SectionCard } from '@/components/section-card';
import { StatCard, StatGrid } from '@/components/stat-card';
import { Button } from '@/components/ui/button';
import { EmptyState } from '@/components/ui/empty-state';
import { Input } from '@/components/ui/input';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { dateTime, percent } from '@/lib/format';
import { millimeters } from '@/lib/weather';
import farm from '@/routes/farm';

type Filters = {
    location_id: number | null;
    from: string;
    to: string;
    trigger: string | null;
};

type Props = {
    filters: Filters;
    zones: { id: number; name: string }[];
    flowRate: number;
    report: {
        totals: {
            runs: number;
            liters: number;
            minutes: number;
            saved_rain: number;
            saved_soil: number;
            saved: number;
            rain_mm: number;
            et0_mm: number;
            balance_mm: number;
        };
        triggers: { trigger: string; runs: number; liters: number }[];
        zones: {
            id: number;
            name: string;
            runs: number;
            liters: number;
            saved: number;
            moisture: number | null;
        }[];
        daily: {
            date: string;
            liters: number;
            saved: number;
            rain_mm: number;
            et0_mm: number;
            moisture: number | null;
        }[];
        weekly: {
            week: string;
            liters: number;
            saved: number;
            rain_mm: number;
            et0_mm: number;
            balance_mm: number;
        }[];
    };
    runs: {
        id: number;
        zone: string;
        mode: string;
        trigger: string;
        status: string;
        started_at: string;
        ended_at: string | null;
        minutes: number | null;
        liters: number | null;
        by: string | null;
    }[];
};

const liters = (value: number | null) =>
    value === null ? '—' : `${value.toLocaleString(undefined, { maximumFractionDigits: 1 })} L`;

/** "2026-12-04" as a short local date, without shifting the day across timezones. */
const shortDate = (date: string) =>
    new Date(`${date}T12:00:00`).toLocaleDateString(undefined, {
        month: 'short',
        day: 'numeric',
    });

/** Drop empty filters so the URL only carries what was chosen. */
function query(filters: Filters): Record<string, string | number> {
    return Object.fromEntries(
        Object.entries(filters).filter(
            ([, value]) => value !== null && value !== '',
        ),
    ) as Record<string, string | number>;
}

export default function Reports({ filters, zones, flowRate, report, runs }: Props) {
    const [form, setForm] = useState<Filters>(filters);
    const { totals } = report;
    const hasActivity = totals.runs > 0 || totals.saved > 0;

    const apply = (event: FormEvent) => {
        event.preventDefault();
        router.get(farm.reports.index.url(), query(form), {
            preserveScroll: true,
        });
    };

    return (
        <Page
            title="Water reports"
            description={`Water used, water saved by the forecast, and the rain and crop demand behind it. Estimates use ${flowRate} L/min per valve.`}
            actions={
                <Button asChild variant="outline">
                    <a href={farm.reports.export.url({ query: query(filters) })} download>
                        <Download />
                        Export CSV
                    </a>
                </Button>
            }
        >
            <SectionCard title="Filters">
                <form
                    onSubmit={apply}
                    className="grid gap-3 sm:grid-cols-2 lg:grid-cols-5 lg:items-end"
                >
                    <Field label="Zone" htmlFor="location_id">
                        <NativeSelect
                            id="location_id"
                            value={form.location_id ?? ''}
                            onChange={(event) =>
                                setForm({
                                    ...form,
                                    location_id: event.target.value ? Number(event.target.value) : null,
                                })
                            }
                        >
                            <option value="">All zones</option>
                            {zones.map((zone) => (
                                <option key={zone.id} value={zone.id}>
                                    {zone.name}
                                </option>
                            ))}
                        </NativeSelect>
                    </Field>
                    <Field label="From" htmlFor="from">
                        <Input
                            id="from"
                            type="date"
                            value={form.from}
                            max={form.to}
                            onChange={(event) => setForm({ ...form, from: event.target.value })}
                        />
                    </Field>
                    <Field label="To" htmlFor="to">
                        <Input
                            id="to"
                            type="date"
                            value={form.to}
                            min={form.from}
                            onChange={(event) => setForm({ ...form, to: event.target.value })}
                        />
                    </Field>
                    <Field label="Started by" htmlFor="trigger">
                        <NativeSelect
                            id="trigger"
                            value={form.trigger ?? ''}
                            onChange={(event) =>
                                setForm({ ...form, trigger: event.target.value || null })
                            }
                        >
                            <option value="">Any trigger</option>
                            {Object.entries(triggerLabel).map(([value, label]) => (
                                <option key={value} value={value}>
                                    {label}
                                </option>
                            ))}
                        </NativeSelect>
                    </Field>
                    <Button type="submit">Apply</Button>
                </form>
            </SectionCard>

            <StatGrid>
                <StatCard
                    label="Water used"
                    value={liters(totals.liters)}
                    icon={Droplets}
                    hint={`${totals.runs} runs · ${totals.minutes} min`}
                />
                <StatCard
                    label="Saved by weather and soil checks"
                    value={liters(totals.saved)}
                    icon={PiggyBank}
                    hint={`${liters(totals.saved_rain)} rain skips · ${liters(totals.saved_soil)} wet-soil skips`}
                />
                <StatCard
                    label="Rain fallen"
                    value={millimeters(totals.rain_mm)}
                    icon={CloudRain}
                    hint="From the hourly weather record"
                />
                <StatCard
                    label="Crop water demand (ET₀)"
                    value={millimeters(totals.et0_mm)}
                    icon={Sun}
                    hint={
                        totals.balance_mm >= 0
                            ? `Rain covered demand (+${totals.balance_mm} mm)`
                            : `Deficit of ${Math.abs(totals.balance_mm)} mm for irrigation to cover`
                    }
                />
            </StatGrid>

            {!hasActivity && (
                <SectionCard title="Nothing recorded in this period">
                    <EmptyState
                        icon={Droplets}
                        title="No watering or skipped runs"
                        description="Pick a wider date range, another zone, or wait for the controllers to report."
                    />
                </SectionCard>
            )}

            <div className="grid gap-5 md:gap-6 xl:grid-cols-2">
                <SectionCard
                    title="Soil moisture and rain"
                    description="Daily average soil moisture against rain fallen."
                >
                    <div style={{ height: 280 }} className="-ml-2">
                        <ResponsiveContainer width="100%" height="100%">
                            <ComposedChart data={report.daily} margin={{ top: 8, right: 8, bottom: 0, left: 0 }}>
                                <CartesianGrid vertical={false} stroke="var(--border)" />
                                <XAxis dataKey="date" {...axis} tickFormatter={shortDate} minTickGap={24} />
                                <YAxis yAxisId="mm" {...axis} width={36} unit="mm" />
                                <YAxis yAxisId="pct" orientation="right" {...axis} width={36} unit="%" domain={[0, 100]} />
                                <Tooltip contentStyle={tooltipStyle} labelStyle={{ color: '#b9dcaa' }} labelFormatter={(value) => shortDate(String(value))} />
                                <Legend iconType="circle" wrapperStyle={{ fontSize: 12 }} />
                                <Bar yAxisId="mm" dataKey="rain_mm" name="Rain (mm)" fill="var(--chart-2)" radius={[4, 4, 0, 0]} />
                                <Line yAxisId="pct" type="monotone" dataKey="moisture" name="Soil moisture (%)" stroke="var(--chart-1)" strokeWidth={2.5} dot={false} connectNulls />
                            </ComposedChart>
                        </ResponsiveContainer>
                    </div>
                </SectionCard>

                <SectionCard
                    title="Weekly water use"
                    description="Liters used and liters saved, by week (starting Monday)."
                >
                    <div style={{ height: 280 }} className="-ml-2">
                        <ResponsiveContainer width="100%" height="100%">
                            <BarChart data={report.weekly} margin={{ top: 8, right: 8, bottom: 0, left: 0 }}>
                                <CartesianGrid vertical={false} stroke="var(--border)" />
                                <XAxis dataKey="week" {...axis} tickFormatter={shortDate} />
                                <YAxis {...axis} width={44} unit="L" />
                                <Tooltip contentStyle={tooltipStyle} labelStyle={{ color: '#b9dcaa' }} labelFormatter={(value) => `Week of ${shortDate(String(value))}`} />
                                <Legend iconType="circle" wrapperStyle={{ fontSize: 12 }} />
                                <Bar dataKey="liters" name="Used (L)" fill="var(--chart-1)" radius={[4, 4, 0, 0]} />
                                <Bar dataKey="saved" name="Saved (L)" fill="var(--chart-3)" radius={[4, 4, 0, 0]} />
                            </BarChart>
                        </ResponsiveContainer>
                    </div>
                </SectionCard>
            </div>

            <div className="grid gap-5 md:gap-6 xl:grid-cols-2">
                <SectionCard title="By zone">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Zone</TableHead>
                                <TableHead className="text-right">Runs</TableHead>
                                <TableHead className="text-right">Used</TableHead>
                                <TableHead className="text-right">Saved</TableHead>
                                <TableHead className="text-right">Avg moisture</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {report.zones.map((zone) => (
                                <TableRow key={zone.id}>
                                    <TableCell className="font-medium">{zone.name}</TableCell>
                                    <TableCell className="text-right tabular-nums">{zone.runs}</TableCell>
                                    <TableCell className="text-right tabular-nums">{liters(zone.liters)}</TableCell>
                                    <TableCell className="text-right tabular-nums">{liters(zone.saved)}</TableCell>
                                    <TableCell className="text-right tabular-nums">{percent(zone.moisture)}</TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </SectionCard>

                <SectionCard title="Weekly water balance" description="Rain minus crop demand (ET₀). A negative week is what irrigation had to cover.">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Week of</TableHead>
                                <TableHead className="text-right">Rain</TableHead>
                                <TableHead className="text-right">ET₀</TableHead>
                                <TableHead className="text-right">Balance</TableHead>
                                <TableHead className="text-right">Used</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {report.weekly.map((week) => (
                                <TableRow key={week.week}>
                                    <TableCell>{shortDate(week.week)}</TableCell>
                                    <TableCell className="text-right tabular-nums">{millimeters(week.rain_mm)}</TableCell>
                                    <TableCell className="text-right tabular-nums">{millimeters(week.et0_mm)}</TableCell>
                                    <TableCell className={`text-right tabular-nums ${week.balance_mm < 0 ? 'text-warning' : ''}`}>
                                        {week.balance_mm > 0 ? '+' : ''}
                                        {week.balance_mm} mm
                                    </TableCell>
                                    <TableCell className="text-right tabular-nums">{liters(week.liters)}</TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </SectionCard>
            </div>

            <SectionCard
                title="Watering runs"
                description={`Latest ${runs.length} runs in this period. Export CSV for all of them.`}
            >
                {runs.length === 0 ? (
                    <p className="text-sm text-muted-foreground">No watering runs match these filters.</p>
                ) : (
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Started</TableHead>
                                <TableHead>Zone</TableHead>
                                <TableHead>Trigger</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead className="text-right">Minutes</TableHead>
                                <TableHead className="text-right">Liters</TableHead>
                                <TableHead>By</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {runs.map((run) => (
                                <TableRow key={run.id}>
                                    <TableCell className="whitespace-nowrap">{dateTime(run.started_at)}</TableCell>
                                    <TableCell>{run.zone}</TableCell>
                                    <TableCell>{triggerLabel[run.trigger] ?? run.trigger}</TableCell>
                                    <TableCell className="capitalize">{run.status.replace('_', ' ')}</TableCell>
                                    <TableCell className="text-right tabular-nums">{run.minutes ?? '—'}</TableCell>
                                    <TableCell className="text-right tabular-nums">{liters(run.liters)}</TableCell>
                                    <TableCell>{run.by ?? 'System'}</TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                )}
            </SectionCard>
        </Page>
    );
}
