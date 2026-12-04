import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

import { Field, NativeSelect } from '@/components/field';
import { LocationPicker } from '@/components/location-picker';
import { Page } from '@/components/page-header';
import { SectionCard } from '@/components/section-card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import farm from '@/routes/farm';

type Profile = {
    name: string;
    address: string | null;
    latitude: string | null;
    longitude: string | null;
    timezone: string;
    description: string | null;
};

export default function FarmProfile({ profile, timezones }: { profile: Profile; timezones: string[] }) {
    const form = useForm({
        name: profile.name,
        address: profile.address ?? '',
        latitude: profile.latitude ?? '',
        longitude: profile.longitude ?? '',
        timezone: profile.timezone,
        description: profile.description ?? '',
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.put(farm.profile.update.url(), { preserveScroll: true });
    };

    const hasCoordinates = form.data.latitude !== '' && form.data.longitude !== '';

    return (
        <Page title="Farm profile" description="Location data is used for weather forecasts and maps.">
            <form onSubmit={submit} className="grid gap-5 lg:grid-cols-[1.3fr_1fr] md:gap-6">
                <SectionCard title="Farm details">
                    <div className="grid gap-4">
                        <Field label="Farm name" htmlFor="name" error={form.errors.name}>
                            <Input id="name" required value={form.data.name} onChange={(event) => form.setData('name', event.target.value)} />
                        </Field>
                        <Field label="Address" htmlFor="address" error={form.errors.address}>
                            <Input id="address" value={form.data.address} onChange={(event) => form.setData('address', event.target.value)} />
                        </Field>
                        <Field label="Description" htmlFor="description" error={form.errors.description}>
                            <Textarea id="description" rows={3} value={form.data.description} onChange={(event) => form.setData('description', event.target.value)} />
                        </Field>
                        <Field label="Timezone" htmlFor="timezone" error={form.errors.timezone}>
                            <NativeSelect id="timezone" value={form.data.timezone} onChange={(event) => form.setData('timezone', event.target.value)}>
                                {timezones.map((zone) => (
                                    <option key={zone} value={zone}>
                                        {zone}
                                    </option>
                                ))}
                            </NativeSelect>
                        </Field>
                    </div>
                </SectionCard>

                <SectionCard title="GPS coordinates" description="Pin the farm on the map, or type decimal degrees, e.g. 6.1164, 125.1716.">
                    <div className="grid gap-4">
                        <LocationPicker
                            latitude={form.data.latitude}
                            longitude={form.data.longitude}
                            address={form.data.address}
                            onChange={({ address, ...coordinates }) => form.setData((data) => ({ ...data, ...coordinates, ...(address ? { address } : {}) }))}
                            onTimezone={(timezone) => timezones.includes(timezone) && form.setData('timezone', timezone)}
                        />
                        <div className="grid grid-cols-2 gap-3">
                            <Field label="Latitude" htmlFor="latitude" error={form.errors.latitude}>
                                <Input id="latitude" inputMode="decimal" value={form.data.latitude} onChange={(event) => form.setData('latitude', event.target.value)} />
                            </Field>
                            <Field label="Longitude" htmlFor="longitude" error={form.errors.longitude}>
                                <Input id="longitude" inputMode="decimal" value={form.data.longitude} onChange={(event) => form.setData('longitude', event.target.value)} />
                            </Field>
                        </div>
                        {hasCoordinates && (
                            <a
                                className="text-sm font-semibold text-primary hover:underline"
                                href={`https://www.openstreetmap.org/?mlat=${Number(form.data.latitude)}&mlon=${Number(form.data.longitude)}#map=16/${Number(form.data.latitude)}/${Number(form.data.longitude)}`}
                                target="_blank"
                                rel="noreferrer"
                            >
                                Open in OpenStreetMap
                            </a>
                        )}
                        <Button type="submit" disabled={form.processing} className="w-full sm:w-auto">
                            Save profile
                        </Button>
                    </div>
                </SectionCard>
            </form>
        </Page>
    );
}
