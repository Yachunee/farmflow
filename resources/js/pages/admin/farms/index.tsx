import { useForm } from '@inertiajs/react';
import { MapPin, Pencil, Plus, Tractor } from 'lucide-react';
import { useState, type FormEvent } from 'react';

import { Field, NativeSelect } from '@/components/field';
import { LocationPicker } from '@/components/location-picker';
import { Page } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { EmptyState } from '@/components/ui/empty-state';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import admin from '@/routes/admin';

type Farm = {
    id: number;
    name: string;
    address: string | null;
    latitude: string | null;
    longitude: string | null;
    timezone: string;
    description: string | null;
    zones: number;
    devices: number;
    admins: number;
    setup: { done: number; total: number };
};

export default function Farms({ farms, timezones }: { farms: Farm[]; timezones: string[] }) {
    const [editing, setEditing] = useState<Farm | 'new' | null>(null);

    return (
        <Page
            title="Partner farms"
            description="Onboard a farm here first, then add its Farm Admin and register its ESP32."
            actions={
                <Button onClick={() => setEditing('new')}>
                    <Plus />
                    Add farm
                </Button>
            }
        >
            {farms.length === 0 ? (
                <EmptyState icon={Tractor} title="No farms yet" description="Add the first partner farm to start onboarding." className="bg-card" />
            ) : (
                <Card className="divide-y overflow-hidden p-0">
                    {farms.map((farm) => (
                        <div key={farm.id} className="grid grid-cols-[1fr_auto] items-center gap-x-3 gap-y-2 px-4 py-3 md:grid-cols-[2fr_1.2fr_1fr_auto] md:px-5">
                            <div className="min-w-0">
                                <p className="truncate text-sm font-semibold">{farm.name}</p>
                                <p className="flex items-center gap-1 truncate text-[12px] text-muted-foreground">
                                    <MapPin className="size-3" aria-hidden />
                                    {farm.address ?? `${farm.latitude}, ${farm.longitude}`} · {farm.timezone}
                                </p>
                            </div>
                            <p className="col-span-2 text-[12px] text-muted-foreground md:col-span-1">
                                {farm.zones} zones · {farm.devices} controllers · {farm.admins} admins
                            </p>
                            <div className="col-span-2 md:col-span-1">
                                <p className="text-[11px] font-semibold text-muted-foreground">
                                    Setup {farm.setup.done}/{farm.setup.total}
                                </p>
                                <div className="mt-1 h-1.5 overflow-hidden rounded-full bg-muted" aria-hidden>
                                    <div className="h-full rounded-full bg-primary" style={{ width: `${(farm.setup.done / farm.setup.total) * 100}%` }} />
                                </div>
                            </div>
                            <Button
                                variant="ghost"
                                size="icon"
                                className="col-start-2 row-start-1 md:col-start-auto md:row-start-auto"
                                onClick={() => setEditing(farm)}
                                aria-label={`Edit ${farm.name}`}
                            >
                                <Pencil />
                            </Button>
                        </div>
                    ))}
                </Card>
            )}

            <Dialog open={editing !== null} onOpenChange={(open) => !open && setEditing(null)}>
                <DialogContent className="max-h-[90svh] overflow-y-auto rounded-[17px] sm:max-w-2xl">
                    {editing !== null && <FarmForm farm={editing === 'new' ? null : editing} timezones={timezones} onDone={() => setEditing(null)} />}
                </DialogContent>
            </Dialog>
        </Page>
    );
}

function FarmForm({ farm, timezones, onDone }: { farm: Farm | null; timezones: string[]; onDone: () => void }) {
    const form = useForm({
        name: farm?.name ?? '',
        address: farm?.address ?? '',
        latitude: farm?.latitude ?? '',
        longitude: farm?.longitude ?? '',
        timezone: farm?.timezone ?? 'Asia/Manila',
        description: farm?.description ?? '',
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const options = { preserveScroll: true, onSuccess: onDone };

        if (farm) {
            form.put(admin.farms.update.url(farm.id), options);
        } else {
            form.post(admin.farms.store.url(), options);
        }
    };

    return (
        <form onSubmit={submit} className="grid gap-4">
            <DialogHeader>
                <DialogTitle>{farm ? `Edit ${farm.name}` : 'Add partner farm'}</DialogTitle>
                <DialogDescription>Coordinates are needed for the weather forecast that drives irrigation.</DialogDescription>
            </DialogHeader>
            <Field label="Farm name" htmlFor="farm-name" error={form.errors.name}>
                <Input id="farm-name" required value={form.data.name} onChange={(event) => form.setData('name', event.target.value)} />
            </Field>
            <LocationPicker
                latitude={form.data.latitude}
                longitude={form.data.longitude}
                address={form.data.address}
                onChange={({ address, ...coordinates }) => form.setData((data) => ({ ...data, ...coordinates, ...(address ? { address } : {}) }))}
                onTimezone={(timezone) => timezones.includes(timezone) && form.setData('timezone', timezone)}
            />
            <Field label="Address" htmlFor="farm-address" error={form.errors.address}>
                <Input id="farm-address" value={form.data.address} onChange={(event) => form.setData('address', event.target.value)} />
            </Field>
            <div className="grid grid-cols-2 gap-3">
                <Field label="Latitude" htmlFor="farm-latitude" error={form.errors.latitude}>
                    <Input id="farm-latitude" required type="number" step="any" min={-90} max={90} value={form.data.latitude} onChange={(event) => form.setData('latitude', event.target.value)} />
                </Field>
                <Field label="Longitude" htmlFor="farm-longitude" error={form.errors.longitude}>
                    <Input id="farm-longitude" required type="number" step="any" min={-180} max={180} value={form.data.longitude} onChange={(event) => form.setData('longitude', event.target.value)} />
                </Field>
            </div>
            <Field label="Timezone" htmlFor="farm-timezone" error={form.errors.timezone}>
                <NativeSelect id="farm-timezone" value={form.data.timezone} onChange={(event) => form.setData('timezone', event.target.value)}>
                    {timezones.map((zone) => (
                        <option key={zone} value={zone}>
                            {zone}
                        </option>
                    ))}
                </NativeSelect>
            </Field>
            <Field label="Description" htmlFor="farm-description" error={form.errors.description}>
                <Textarea id="farm-description" rows={2} value={form.data.description} onChange={(event) => form.setData('description', event.target.value)} />
            </Field>
            <Button type="submit" disabled={form.processing}>
                {farm ? 'Save farm' : 'Create farm'}
            </Button>
        </form>
    );
}
