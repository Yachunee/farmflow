import { router, useForm, usePage } from '@inertiajs/react';
import {
    CloudRain,
    Droplets,
    Play,
    Plus,
    Square,
    Trash2,
    WifiOff,
} from 'lucide-react';
import { useState, type FormEvent } from 'react';

import { InputError } from '@/components/field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Switch } from '@/components/ui/switch';
import type { WeatherOutlook } from '@/components/weather';
import { dateTime, timeAgo } from '@/lib/format';
import { cn } from '@/lib/utils';
import farm from '@/routes/farm';

export type Recommendation = {
    id: number;
    type: 'water' | 'rain_delay' | 'device_offline' | 'schedule_skipped';
    reason: string;
    status: string;
    duration_minutes: number | null;
    water_liters: number | null;
    created_at: string | null;
    zone: { id: number; name: string } | null;
};

export type WateringControlState = {
    busy: boolean;
    running_since: string | null;
    has_controller: boolean;
    controller_online: boolean;
    weather_aware: boolean;
    max_minutes: number;
};

export type Schedule = {
    id: number;
    start_time: string;
    duration_minutes: number;
    days_of_week: number[];
    enabled: boolean;
    last_run_at: string | null;
};

const recommendationStyle = {
    water: {
        icon: Droplets,
        title: 'Water now',
        tone: 'border-[#69a94e] bg-leaf-soft',
    },
    rain_delay: {
        icon: CloudRain,
        title: 'Held for rain',
        tone: 'border-info bg-info/10',
    },
    device_offline: {
        icon: WifiOff,
        title: 'Controller offline',
        tone: 'border-warning bg-warning/10',
    },
    schedule_skipped: {
        icon: CloudRain,
        title: 'Schedule skipped',
        tone: 'border-border bg-muted',
    },
};

export const triggerLabel: Record<string, string> = {
    auto: 'Automatic',
    schedule: 'Schedule',
    manual: 'Manual',
    recommendation: 'Recommendation',
};

/** Recommendations with accept / dismiss for pending ones. */
export function RecommendationList({
    items,
    showZone = false,
    canAct,
}: {
    items: Recommendation[];
    showZone?: boolean;
    canAct: boolean;
}) {
    const [busyId, setBusyId] = useState<number | null>(null);

    const decide = (id: number, status: 'accepted' | 'dismissed') =>
        router.put(
            farm.recommendations.update.url(id),
            { status },
            {
                preserveScroll: true,
                onStart: () => setBusyId(id),
                onFinish: () => setBusyId(null),
            },
        );

    return (
        <ul className="flex flex-col gap-2">
            {items.map((item) => {
                const style =
                    recommendationStyle[item.type] ?? recommendationStyle.water;
                const Icon = style.icon;
                const actionable =
                    canAct &&
                    item.status === 'pending' &&
                    item.type !== 'device_offline' &&
                    item.type !== 'schedule_skipped';

                return (
                    <li
                        key={item.id}
                        className={cn(
                            'rounded-[12px] border-l-4 p-3',
                            style.tone,
                        )}
                    >
                        <p className="flex items-center gap-2 text-sm font-bold">
                            <Icon className="size-4 shrink-0" aria-hidden />
                            {style.title}
                            {showZone && item.zone && (
                                <span className="font-semibold text-muted-foreground">
                                    · {item.zone.name}
                                </span>
                            )}
                            {item.status !== 'pending' && (
                                <span className="ml-auto text-[11px] font-semibold text-muted-foreground capitalize">
                                    {item.status.replace('_', ' ')}
                                </span>
                            )}
                        </p>
                        <p className="mt-1 text-[12px] leading-relaxed text-muted-foreground">
                            {item.reason}
                        </p>
                        <p className="mt-1 text-[11px] text-muted-foreground">
                            {timeAgo(item.created_at)}
                            {item.type === 'rain_delay' &&
                                item.water_liters !== null &&
                                ` · saves about ${Math.round(item.water_liters)} L`}
                        </p>
                        {actionable && (
                            <div className="mt-2 flex gap-2">
                                <Button
                                    size="sm"
                                    onClick={() => decide(item.id, 'accepted')}
                                    disabled={busyId === item.id}
                                >
                                    {item.type === 'rain_delay'
                                        ? 'Water anyway'
                                        : `Water ${item.duration_minutes ?? ''} min`}
                                </Button>
                                <Button
                                    size="sm"
                                    variant="ghost"
                                    onClick={() => decide(item.id, 'dismissed')}
                                    disabled={busyId === item.id}
                                >
                                    Dismiss
                                </Button>
                            </div>
                        )}
                    </li>
                );
            })}
        </ul>
    );
}

/** Start / stop the zone valve by hand, with a rain check the user can override. */
export function WateringControl({
    zoneId,
    control,
    outlook,
}: {
    zoneId: number;
    control: WateringControlState;
    outlook: WeatherOutlook;
}) {
    const { errors } = usePage().props as { errors: Record<string, string> };
    const form = useForm({
        duration_minutes: String(Math.min(5, control.max_minutes)),
        override_rain: false,
    });
    const [stopping, setStopping] = useState(false);

    const start = (event?: FormEvent, override = false) => {
        event?.preventDefault();
        form.transform((data) => ({ ...data, override_rain: override }));
        form.post(farm.locations.watering.start.url(zoneId), {
            preserveScroll: true,
        });
    };

    const stop = () =>
        router.delete(farm.locations.watering.stop.url(zoneId), {
            preserveScroll: true,
            onStart: () => setStopping(true),
            onFinish: () => setStopping(false),
        });

    if (control.busy) {
        return (
            <div className="flex flex-wrap items-center justify-between gap-3">
                <p className="flex items-center gap-2 text-sm font-semibold">
                    <span className="relative flex size-2.5">
                        <span className="absolute inline-flex size-full animate-ping rounded-full bg-info opacity-75 motion-reduce:animate-none" />
                        <span className="relative inline-flex size-2.5 rounded-full bg-info" />
                    </span>
                    {control.running_since
                        ? `Watering since ${dateTime(control.running_since)}`
                        : 'Valve command sent, waiting for the controller'}
                </p>
                <Button
                    variant="destructive"
                    onClick={stop}
                    disabled={stopping}
                >
                    <Square />
                    Stop watering
                </Button>
                <InputError message={errors.watering} className="w-full" />
            </div>
        );
    }

    return (
        <form onSubmit={start} className="flex flex-col gap-3">
            {!control.has_controller && (
                <p className="text-[13px] text-muted-foreground">
                    No ESP32 channel is wired to this zone yet.
                </p>
            )}
            {control.has_controller && !control.controller_online && (
                <p className="flex items-center gap-2 text-[13px] text-warning">
                    <WifiOff className="size-4" /> The controller is offline;
                    commands cannot be delivered.
                </p>
            )}
            {outlook.rain_expected && (
                <p className="text-[13px] text-info">
                    {outlook.rain_mm} mm of rain is forecast in the next{' '}
                    {outlook.hours} h. You may not need to water.
                </p>
            )}
            <div className="flex flex-wrap items-end gap-2">
                <label
                    className="grid gap-1 text-[12px] font-semibold"
                    htmlFor="duration_minutes"
                >
                    Minutes
                    <Input
                        id="duration_minutes"
                        type="number"
                        min={1}
                        max={60}
                        className="w-24"
                        value={form.data.duration_minutes}
                        onChange={(event) =>
                            form.setData('duration_minutes', event.target.value)
                        }
                    />
                </label>
                <Button
                    type="submit"
                    disabled={
                        form.processing ||
                        !control.has_controller ||
                        !control.controller_online
                    }
                >
                    <Play />
                    Start watering
                </Button>
            </div>
            <InputError
                message={form.errors.duration_minutes ?? errors.watering}
            />
            {errors.rain && (
                <div
                    className="rounded-[12px] border-l-4 border-info bg-info/10 p-3 text-[13px]"
                    role="alert"
                >
                    <p>{errors.rain}</p>
                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        className="mt-2"
                        onClick={() => start(undefined, true)}
                        disabled={form.processing}
                    >
                        Water anyway
                    </Button>
                </div>
            )}
        </form>
    );
}

const dayNames = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];

/** Fixed watering times for a zone. */
export function ScheduleManager({
    zoneId,
    schedules,
    timezone,
}: {
    zoneId: number;
    schedules: Schedule[];
    timezone: string;
}) {
    const form = useForm({
        start_time: '06:00',
        duration_minutes: '5',
        days_of_week: [1, 3, 5] as number[],
        enabled: true,
    });

    const toggleDay = (day: number) =>
        form.setData(
            'days_of_week',
            form.data.days_of_week.includes(day)
                ? form.data.days_of_week.filter((item) => item !== day)
                : [...form.data.days_of_week, day],
        );

    const add = (event: FormEvent) => {
        event.preventDefault();
        form.post(farm.locations.schedules.store.url(zoneId), {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    const setEnabled = (schedule: Schedule, enabled: boolean) =>
        router.put(
            farm.locations.schedules.update.url({
                location: zoneId,
                schedule: schedule.id,
            }),
            {
                start_time: schedule.start_time,
                duration_minutes: schedule.duration_minutes,
                days_of_week: schedule.days_of_week,
                enabled,
            },
            { preserveScroll: true },
        );

    const remove = (schedule: Schedule) => {
        if (window.confirm(`Delete the ${schedule.start_time} schedule?`)) {
            router.delete(
                farm.locations.schedules.destroy.url({
                    location: zoneId,
                    schedule: schedule.id,
                }),
                { preserveScroll: true },
            );
        }
    };

    return (
        <div className="flex flex-col gap-4">
            {schedules.length === 0 ? (
                <p className="text-sm text-muted-foreground">
                    No schedules. Automatic mode waters on soil moisture alone.
                </p>
            ) : (
                <ul className="flex flex-col divide-y">
                    {schedules.map((schedule) => (
                        <li
                            key={schedule.id}
                            className="flex items-center gap-3 py-2.5 text-[13px]"
                        >
                            <Switch
                                checked={schedule.enabled}
                                onCheckedChange={(checked) =>
                                    setEnabled(schedule, checked)
                                }
                                aria-label={`Enable the ${schedule.start_time} schedule`}
                            />
                            <div className="min-w-0 flex-1">
                                <p className="font-semibold tabular-nums">
                                    {schedule.start_time} ·{' '}
                                    {schedule.duration_minutes} min
                                </p>
                                <p className="text-[11px] text-muted-foreground">
                                    {schedule.days_of_week
                                        .map((day) => dayNames[day - 1])
                                        .join(', ')}
                                    {schedule.last_run_at &&
                                        ` · last ran ${timeAgo(schedule.last_run_at)}`}
                                </p>
                            </div>
                            <Button
                                variant="ghost"
                                size="icon"
                                onClick={() => remove(schedule)}
                                aria-label={`Delete the ${schedule.start_time} schedule`}
                            >
                                <Trash2 />
                            </Button>
                        </li>
                    ))}
                </ul>
            )}

            <form
                onSubmit={add}
                className="grid gap-3 rounded-[12px] border p-3"
            >
                <div className="flex flex-wrap gap-2">
                    <label className="grid gap-1 text-[12px] font-semibold">
                        Start ({timezone})
                        <Input
                            type="time"
                            value={form.data.start_time}
                            onChange={(event) =>
                                form.setData('start_time', event.target.value)
                            }
                            className="w-32"
                        />
                    </label>
                    <label className="grid gap-1 text-[12px] font-semibold">
                        Minutes
                        <Input
                            type="number"
                            min={1}
                            max={60}
                            value={form.data.duration_minutes}
                            onChange={(event) =>
                                form.setData(
                                    'duration_minutes',
                                    event.target.value,
                                )
                            }
                            className="w-24"
                        />
                    </label>
                </div>
                <fieldset className="flex flex-wrap gap-1.5">
                    <legend className="mb-1 text-[12px] font-semibold">
                        Days
                    </legend>
                    {dayNames.map((name, index) => {
                        const day = index + 1;
                        const active = form.data.days_of_week.includes(day);

                        return (
                            <button
                                key={name}
                                type="button"
                                aria-pressed={active}
                                onClick={() => toggleDay(day)}
                                className={cn(
                                    'min-h-9 rounded-full border px-3 text-[12px] font-semibold transition-colors',
                                    active
                                        ? 'border-primary bg-primary text-primary-foreground'
                                        : 'text-muted-foreground hover:bg-muted',
                                )}
                            >
                                {name}
                            </button>
                        );
                    })}
                </fieldset>
                <InputError
                    message={
                        form.errors.start_time ??
                        form.errors.duration_minutes ??
                        form.errors.days_of_week
                    }
                />
                <p className="text-[11px] text-muted-foreground">
                    Runs are skipped when rain is forecast or the soil is
                    already wet.
                </p>
                <Button
                    type="submit"
                    variant="outline"
                    disabled={form.processing}
                    className="justify-self-start"
                >
                    <Plus />
                    Add schedule
                </Button>
            </form>
        </div>
    );
}
