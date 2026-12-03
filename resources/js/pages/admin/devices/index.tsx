import { Link, useForm } from '@inertiajs/react';
import { ChevronRight, Cpu, Plus } from 'lucide-react';
import { useState, type FormEvent } from 'react';

import { Field, NativeSelect } from '@/components/field';
import { Page } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { EmptyState } from '@/components/ui/empty-state';
import { Input } from '@/components/ui/input';
import { OnlineDot } from '@/pages/devices/status';
import { timeAgo } from '@/lib/format';
import admin from '@/routes/admin';

type Device = {
    id: number;
    device_code: string;
    name: string;
    firmware_version: string | null;
    farm: string | null;
    status: string;
    online: boolean;
    last_seen_at: string | null;
    sensors: number;
};

export default function Devices({ devices, farms }: { devices: Device[]; farms: { id: number; name: string }[] }) {
    const [registering, setRegistering] = useState(false);

    return (
        <Page
            title="ESP32 devices"
            description="Register controllers, issue API tokens and wire sensor channels to zones."
            actions={
                <Button onClick={() => setRegistering(true)}>
                    <Plus />
                    Register ESP32
                </Button>
            }
        >
            {devices.length === 0 ? (
                <EmptyState icon={Cpu} title="No ESP32 registered" className="bg-card" />
            ) : (
                <Card className="divide-y overflow-hidden p-0">
                    {devices.map((device) => (
                        <Link
                            key={device.id}
                            href={admin.devices.show(device.id)}
                            className="flex items-center gap-3 px-4 py-4 transition-colors hover:bg-muted/60 md:px-5"
                        >
                            <OnlineDot online={device.online} />
                            <div className="min-w-0 flex-1">
                                <p className="truncate text-sm font-semibold">
                                    {device.device_code} <span className="font-normal text-muted-foreground">· {device.name}</span>
                                </p>
                                <p className="truncate text-[12px] text-muted-foreground">
                                    {device.farm ?? 'No farm'} · {device.sensors} channels · firmware {device.firmware_version ?? '—'} · {device.status}
                                </p>
                            </div>
                            <p className="hidden text-[12px] text-muted-foreground sm:block">{timeAgo(device.last_seen_at)}</p>
                            <ChevronRight className="size-4 text-muted-foreground" />
                        </Link>
                    ))}
                </Card>
            )}

            <Dialog open={registering} onOpenChange={setRegistering}>
                <DialogContent className="rounded-[17px]">
                    <RegisterForm farms={farms} />
                </DialogContent>
            </Dialog>
        </Page>
    );
}

function RegisterForm({ farms }: { farms: { id: number; name: string }[] }) {
    const form = useForm({ device_code: '', name: '', status: 'active', firmware_version: '', farm_id: String(farms[0]?.id ?? '') });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(admin.devices.store.url());
    };

    return (
        <form onSubmit={submit} className="grid gap-4">
            <DialogHeader>
                <DialogTitle>Register ESP32</DialogTitle>
                <DialogDescription>An API token is shown once after registering. Copy it into the firmware.</DialogDescription>
            </DialogHeader>
            <Field label="Device code" htmlFor="device_code" error={form.errors.device_code} hint="Printed on the board label, e.g. ESP32-002.">
                <Input id="device_code" required value={form.data.device_code} onChange={(event) => form.setData('device_code', event.target.value.toUpperCase())} />
            </Field>
            <Field label="Name" htmlFor="device-name" error={form.errors.name}>
                <Input id="device-name" required value={form.data.name} onChange={(event) => form.setData('name', event.target.value)} placeholder="Main field controller" />
            </Field>
            <Field label="Farm" htmlFor="device-farm" error={form.errors.farm_id}>
                <NativeSelect id="device-farm" required value={form.data.farm_id} onChange={(event) => form.setData('farm_id', event.target.value)}>
                    {farms.length === 0 && <option value="">Add a farm first</option>}
                    {farms.map((farm) => (
                        <option key={farm.id} value={farm.id}>
                            {farm.name}
                        </option>
                    ))}
                </NativeSelect>
            </Field>
            <Field label="Firmware version" htmlFor="firmware_version" error={form.errors.firmware_version}>
                <Input id="firmware_version" value={form.data.firmware_version} onChange={(event) => form.setData('firmware_version', event.target.value)} placeholder="1.0.0" />
            </Field>
            <Button type="submit" disabled={form.processing}>
                Register device
            </Button>
        </form>
    );
}
