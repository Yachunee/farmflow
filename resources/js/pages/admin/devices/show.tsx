import { router, useForm, usePage } from '@inertiajs/react';
import { Copy, KeyRound, Pencil, Plus, Trash2 } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { toast } from 'sonner';

import { Field, NativeSelect } from '@/components/field';
import { Page } from '@/components/page-header';
import { InfoRow, SectionCard } from '@/components/section-card';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { OnlineDot } from '@/pages/devices/status';
import { dateTime, percent } from '@/lib/format';
import admin from '@/routes/admin';

type Device = {
    id: number;
    device_code: string;
    name: string;
    firmware_version: string | null;
    status: string;
    online: boolean;
    last_seen_at: string | null;
};

type Sensor = {
    id: number;
    channel_number: number;
    sensor_type: string;
    location_id: number | null;
    location: string | null;
    calibration_dry: number | null;
    calibration_wet: number | null;
    is_active: boolean;
    last_value: number | null;
    last_reading_at: string | null;
};

type Option = { value: string; label: string };

type Props = {
    device: Device;
    sensors: Sensor[];
    locations: { id: number; code: string; name: string }[];
    statuses: string[];
    sensorTypes: Option[];
};

export default function DeviceShow({ device, sensors, locations, statuses, sensorTypes }: Props) {
    const { flash } = usePage().props;
    const [channel, setChannel] = useState<Sensor | 'new' | null>(null);

    const regenerate = () => {
        if (window.confirm('Issue a new token? The ESP32 stops syncing until its firmware uses the new token.')) {
            router.post(admin.devices.token.url(device.id), {}, { preserveScroll: true });
        }
    };

    const removeChannel = (sensor: Sensor) => {
        if (window.confirm(`Remove channel ${sensor.channel_number} and its reading history?`)) {
            router.delete(admin.devices.sensors.destroy.url({ device: device.id, sensor: sensor.id }), { preserveScroll: true });
        }
    };

    return (
        <Page
            title={device.device_code}
            description={device.name}
            breadcrumbs={[
                { title: 'ESP32 devices', href: admin.devices.index.url() },
                { title: device.device_code, href: '' },
            ]}
        >
            {flash.deviceToken && <TokenBanner token={flash.deviceToken} />}

            <div className="grid gap-5 md:gap-6 lg:grid-cols-[1fr_1.4fr]">
                <div className="flex flex-col gap-5 md:gap-6">
                    <SectionCard title="Status">
                        <InfoRow label="Connection">
                            <span className="inline-flex items-center gap-2">
                                <OnlineDot online={device.online} />
                                {device.online ? 'Online' : 'Offline'}
                            </span>
                        </InfoRow>
                        <InfoRow label="Last seen">{dateTime(device.last_seen_at)}</InfoRow>
                        <InfoRow label="API token">
                            <Button variant="outline" size="sm" onClick={regenerate}>
                                <KeyRound />
                                Regenerate
                            </Button>
                        </InfoRow>
                    </SectionCard>
                    <DeviceForm device={device} statuses={statuses} />
                </div>

                <SectionCard
                    title="Sensor channels"
                    description="Each channel is one sensor input wired to a zone."
                    action={
                        <Button size="sm" onClick={() => setChannel('new')}>
                            <Plus />
                            Add
                        </Button>
                    }
                >
                    {sensors.length === 0 ? (
                        <p className="text-sm text-muted-foreground">No channels configured.</p>
                    ) : (
                        <ul className="divide-y">
                            {sensors.map((sensor) => (
                                <li key={sensor.id} className="flex items-center gap-3 py-3">
                                    <span className="flex size-10 shrink-0 items-center justify-center rounded-[11px] bg-leaf-soft text-sm font-bold text-primary">
                                        {sensor.channel_number}
                                    </span>
                                    <div className="min-w-0 flex-1">
                                        <p className="truncate text-sm font-semibold">{sensor.location ?? 'Unassigned'}</p>
                                        <p className="truncate text-[12px] text-muted-foreground">
                                            {sensorTypes.find((type) => type.value === sensor.sensor_type)?.label}
                                            {' · '}
                                            {percent(sensor.last_value)}
                                            {!sensor.is_active && ' · off'}
                                        </p>
                                    </div>
                                    <Button variant="ghost" size="icon" onClick={() => setChannel(sensor)} aria-label={`Edit channel ${sensor.channel_number}`}>
                                        <Pencil />
                                    </Button>
                                    <Button variant="ghost" size="icon" className="text-destructive" onClick={() => removeChannel(sensor)} aria-label={`Remove channel ${sensor.channel_number}`}>
                                        <Trash2 />
                                    </Button>
                                </li>
                            ))}
                        </ul>
                    )}
                </SectionCard>
            </div>

            <Dialog open={channel !== null} onOpenChange={(open) => !open && setChannel(null)}>
                <DialogContent className="max-h-[90svh] overflow-y-auto rounded-[17px]">
                    {channel !== null && (
                        <ChannelForm
                            deviceId={device.id}
                            sensor={channel === 'new' ? null : channel}
                            locations={locations}
                            sensorTypes={sensorTypes}
                            onDone={() => setChannel(null)}
                        />
                    )}
                </DialogContent>
            </Dialog>
        </Page>
    );
}

/** The plain token exists only in this one response; it is not stored. */
function TokenBanner({ token }: { token: string }) {
    const copy = async () => {
        try {
            await navigator.clipboard.writeText(token);
            toast.success('Token copied.');
        } catch {
            // Clipboard needs HTTPS or permission; this is the only chance to see the token.
            toast.error('Copy failed. Select the token and copy it manually.');
        }
    };

    return (
        <div className="rounded-[14px] border border-[#f0dfb9] bg-[#fff7e7] p-4 text-[#936514] dark:border-[#5c4a26] dark:bg-[#2f2818] dark:text-[#e8c27a]">
            <p className="text-sm font-bold">Copy this API token now. It will not be shown again.</p>
            <div className="mt-2 flex flex-col gap-2 sm:flex-row">
                <code className="flex-1 rounded-[9px] border bg-card px-3 py-2.5 font-mono text-[13px] break-all text-foreground">{token}</code>
                <Button variant="outline" onClick={copy}>
                    <Copy />
                    Copy
                </Button>
            </div>
        </div>
    );
}

function DeviceForm({ device, statuses }: { device: Device; statuses: string[] }) {
    const form = useForm({
        device_code: device.device_code,
        name: device.name,
        status: device.status,
        firmware_version: device.firmware_version ?? '',
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.put(admin.devices.update.url(device.id), { preserveScroll: true });
    };

    return (
        <SectionCard title="Configuration">
            <form onSubmit={submit} className="grid gap-4">
                <Field label="Device code" htmlFor="device_code" error={form.errors.device_code}>
                    <Input id="device_code" required value={form.data.device_code} onChange={(event) => form.setData('device_code', event.target.value.toUpperCase())} />
                </Field>
                <Field label="Name" htmlFor="device-name" error={form.errors.name}>
                    <Input id="device-name" required value={form.data.name} onChange={(event) => form.setData('name', event.target.value)} />
                </Field>
                <div className="grid grid-cols-2 gap-3">
                    <Field label="Status" htmlFor="device-status" error={form.errors.status}>
                        <NativeSelect id="device-status" value={form.data.status} onChange={(event) => form.setData('status', event.target.value)}>
                            {statuses.map((status) => (
                                <option key={status} value={status}>
                                    {status}
                                </option>
                            ))}
                        </NativeSelect>
                    </Field>
                    <Field label="Firmware" htmlFor="firmware_version" error={form.errors.firmware_version}>
                        <Input id="firmware_version" value={form.data.firmware_version} onChange={(event) => form.setData('firmware_version', event.target.value)} />
                    </Field>
                </div>
                <div>
                    <Button type="submit" disabled={form.processing}>Save device</Button>
                </div>
            </form>
        </SectionCard>
    );
}

function ChannelForm({
    deviceId,
    sensor,
    locations,
    sensorTypes,
    onDone,
}: {
    deviceId: number;
    sensor: Sensor | null;
    locations: Props['locations'];
    sensorTypes: Option[];
    onDone: () => void;
}) {
    const form = useForm({
        channel_number: String(sensor?.channel_number ?? ''),
        sensor_type: sensor?.sensor_type ?? 'soil_moisture',
        location_id: sensor?.location_id ? String(sensor.location_id) : '',
        calibration_dry: String(sensor?.calibration_dry ?? 3200),
        calibration_wet: String(sensor?.calibration_wet ?? 1400),
        is_active: sensor?.is_active ?? true,
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const options = { preserveScroll: true, onSuccess: onDone };

        if (sensor) {
            form.put(admin.devices.sensors.update.url({ device: deviceId, sensor: sensor.id }), options);
        } else {
            form.post(admin.devices.sensors.store.url(deviceId), options);
        }
    };

    return (
        <form onSubmit={submit} className="grid gap-4">
            <DialogHeader>
                <DialogTitle>{sensor ? `Channel ${sensor.channel_number}` : 'Add channel'}</DialogTitle>
                <DialogDescription>Calibration values are raw ADC readings (0–4095) in dry air and in water.</DialogDescription>
            </DialogHeader>
            <div className="grid grid-cols-2 gap-3">
                <Field label="Channel" htmlFor="channel_number" error={form.errors.channel_number}>
                    <Input id="channel_number" type="number" min={1} max={32} required value={form.data.channel_number} onChange={(event) => form.setData('channel_number', event.target.value)} />
                </Field>
                <Field label="Sensor type" htmlFor="sensor_type" error={form.errors.sensor_type}>
                    <NativeSelect id="sensor_type" value={form.data.sensor_type} onChange={(event) => form.setData('sensor_type', event.target.value)}>
                        {sensorTypes.map((type) => (
                            <option key={type.value} value={type.value}>
                                {type.label}
                            </option>
                        ))}
                    </NativeSelect>
                </Field>
            </div>
            <Field label="Zone" htmlFor="location_id" error={form.errors.location_id}>
                <NativeSelect id="location_id" value={form.data.location_id} onChange={(event) => form.setData('location_id', event.target.value)}>
                    <option value="">Unassigned</option>
                    {locations.map((location) => (
                        <option key={location.id} value={location.id}>
                            {location.code} · {location.name}
                        </option>
                    ))}
                </NativeSelect>
            </Field>
            <div className="grid grid-cols-2 gap-3">
                <Field label="Dry (air) value" htmlFor="calibration_dry" error={form.errors.calibration_dry}>
                    <Input id="calibration_dry" type="number" min={0} max={4095} value={form.data.calibration_dry} onChange={(event) => form.setData('calibration_dry', event.target.value)} />
                </Field>
                <Field label="Wet (water) value" htmlFor="calibration_wet" error={form.errors.calibration_wet}>
                    <Input id="calibration_wet" type="number" min={0} max={4095} value={form.data.calibration_wet} onChange={(event) => form.setData('calibration_wet', event.target.value)} />
                </Field>
            </div>
            <label className="flex items-center gap-2 text-sm">
                <input type="checkbox" className="size-4 accent-[#287a43]" checked={form.data.is_active} onChange={(event) => form.setData('is_active', event.target.checked)} />
                Channel active
            </label>
            <Button type="submit" disabled={form.processing}>
                {sensor ? 'Save channel' : 'Add channel'}
            </Button>
        </form>
    );
}
