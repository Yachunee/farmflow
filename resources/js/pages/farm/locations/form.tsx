import { Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

import { Field, NativeSelect } from '@/components/field';
import { Page } from '@/components/page-header';
import { SectionCard } from '@/components/section-card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import farm from '@/routes/farm';

type Crop = { id: number; name: string; default_dry_threshold: number; default_wet_threshold: number };

type LocationForm = {
    id?: number;
    name: string;
    code: string;
    description: string | null;
    latitude: string | null;
    longitude: string | null;
    irrigation_mode: string;
    crop_id: number | null;
    planting_date: string | null;
    growth_stage: string | null;
    dry_threshold: number | null;
    wet_threshold: number | null;
    max_runtime_seconds: number | null;
    weather_aware: boolean;
};

const stages = ['Seedling', 'Vegetative', 'Flowering', 'Fruiting', 'Harvest'];

export default function LocationFormPage({
    location,
    crops,
    modes,
}: {
    location: LocationForm | null;
    crops: Crop[];
    modes: { value: string; label: string }[];
}) {
    const form = useForm({
        name: location?.name ?? '',
        code: location?.code ?? '',
        description: location?.description ?? '',
        latitude: location?.latitude ?? '',
        longitude: location?.longitude ?? '',
        irrigation_mode: location?.irrigation_mode ?? 'auto',
        crop_id: location?.crop_id ? String(location.crop_id) : '',
        planting_date: location?.planting_date ?? '',
        growth_stage: location?.growth_stage ?? '',
        dry_threshold: String(location?.dry_threshold ?? 40),
        wet_threshold: String(location?.wet_threshold ?? 60),
        max_runtime_seconds: String(location?.max_runtime_seconds ?? 600),
        weather_aware: location?.weather_aware ?? true,
    });

    /** Picking a crop pre-fills its default thresholds. */
    const pickCrop = (cropId: string) => {
        const crop = crops.find((item) => String(item.id) === cropId);

        form.setData((data) => ({
            ...data,
            crop_id: cropId,
            ...(crop && {
                dry_threshold: String(crop.default_dry_threshold),
                wet_threshold: String(crop.default_wet_threshold),
            }),
        }));
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();

        if (location?.id) {
            form.put(farm.locations.update.url(location.id));
        } else {
            form.post(farm.locations.store.url());
        }
    };

    const title = location ? `Edit ${location.name}` : 'New zone';

    return (
        <Page
            title={title}
            breadcrumbs={[
                { title: 'Zones', href: farm.locations.index.url() },
                { title, href: '' },
            ]}
        >
            <form onSubmit={submit} className="grid gap-5 lg:grid-cols-2 md:gap-6">
                <SectionCard title="Zone details">
                    <div className="grid gap-4">
                        <div className="grid grid-cols-[1fr_7rem] gap-3">
                            <Field label="Zone name" htmlFor="name" error={form.errors.name}>
                                <Input id="name" required value={form.data.name} onChange={(event) => form.setData('name', event.target.value)} placeholder="Tomato Zone" />
                            </Field>
                            <Field label="Code" htmlFor="code" error={form.errors.code}>
                                <Input id="code" required value={form.data.code} onChange={(event) => form.setData('code', event.target.value.toUpperCase())} placeholder="Z05" />
                            </Field>
                        </div>
                        <Field label="Description" htmlFor="description" error={form.errors.description}>
                            <Textarea id="description" rows={2} value={form.data.description} onChange={(event) => form.setData('description', event.target.value)} />
                        </Field>
                        <div className="grid grid-cols-2 gap-3">
                            <Field label="Latitude" htmlFor="latitude" error={form.errors.latitude}>
                                <Input id="latitude" inputMode="decimal" value={form.data.latitude} onChange={(event) => form.setData('latitude', event.target.value)} />
                            </Field>
                            <Field label="Longitude" htmlFor="longitude" error={form.errors.longitude}>
                                <Input id="longitude" inputMode="decimal" value={form.data.longitude} onChange={(event) => form.setData('longitude', event.target.value)} />
                            </Field>
                        </div>
                    </div>
                </SectionCard>

                <SectionCard title="Crop assignment" description="Changing the crop ends the current planting and starts a new one.">
                    <div className="grid gap-4">
                        <Field label="Crop" htmlFor="crop_id" error={form.errors.crop_id}>
                            <NativeSelect id="crop_id" value={form.data.crop_id} onChange={(event) => pickCrop(event.target.value)}>
                                <option value="">No crop</option>
                                {crops.map((crop) => (
                                    <option key={crop.id} value={crop.id}>
                                        {crop.name}
                                    </option>
                                ))}
                            </NativeSelect>
                        </Field>
                        <div className="grid grid-cols-2 gap-3">
                            <Field label="Planting date" htmlFor="planting_date" error={form.errors.planting_date}>
                                <Input id="planting_date" type="date" value={form.data.planting_date} onChange={(event) => form.setData('planting_date', event.target.value)} />
                            </Field>
                            <Field label="Growth stage" htmlFor="growth_stage" error={form.errors.growth_stage}>
                                <NativeSelect id="growth_stage" value={form.data.growth_stage} onChange={(event) => form.setData('growth_stage', event.target.value)}>
                                    <option value="">—</option>
                                    {stages.map((stage) => (
                                        <option key={stage}>{stage}</option>
                                    ))}
                                </NativeSelect>
                            </Field>
                        </div>
                    </div>
                </SectionCard>

                <SectionCard
                    title="Irrigation settings"
                    description="The ESP32 waters below the dry threshold and stops above the wet threshold."
                    className="lg:col-span-2"
                >
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <Field label="Mode" htmlFor="irrigation_mode" error={form.errors.irrigation_mode}>
                            <NativeSelect id="irrigation_mode" value={form.data.irrigation_mode} onChange={(event) => form.setData('irrigation_mode', event.target.value)}>
                                {modes.map((mode) => (
                                    <option key={mode.value} value={mode.value}>
                                        {mode.label}
                                    </option>
                                ))}
                            </NativeSelect>
                        </Field>
                        <Field label="Dry threshold (%)" htmlFor="dry_threshold" error={form.errors.dry_threshold}>
                            <Input id="dry_threshold" type="number" min={0} max={100} step="0.5" value={form.data.dry_threshold} onChange={(event) => form.setData('dry_threshold', event.target.value)} />
                        </Field>
                        <Field label="Wet threshold (%)" htmlFor="wet_threshold" error={form.errors.wet_threshold}>
                            <Input id="wet_threshold" type="number" min={0} max={100} step="0.5" value={form.data.wet_threshold} onChange={(event) => form.setData('wet_threshold', event.target.value)} />
                        </Field>
                        <Field label="Max pump runtime (s)" htmlFor="max_runtime_seconds" error={form.errors.max_runtime_seconds} hint="Safety cut-off per watering.">
                            <Input id="max_runtime_seconds" type="number" min={30} max={3600} value={form.data.max_runtime_seconds} onChange={(event) => form.setData('max_runtime_seconds', event.target.value)} />
                        </Field>
                    </div>
                    <div className="mt-4 flex items-start gap-3 rounded-[12px] border p-3">
                        <Switch
                            id="weather_aware"
                            checked={form.data.weather_aware}
                            onCheckedChange={(checked) => form.setData('weather_aware', checked)}
                        />
                        <label htmlFor="weather_aware" className="text-[13px]">
                            <span className="font-semibold">Weather-aware watering</span>
                            <span className="block text-[12px] text-muted-foreground">
                                Hold automatic and scheduled runs when the forecast expects rain in the next 12 hours.
                            </span>
                        </label>
                    </div>
                </SectionCard>

                <div className="flex gap-2 lg:col-span-2">
                    <Button type="submit" disabled={form.processing}>
                        {location ? 'Save zone' : 'Create zone'}
                    </Button>
                    <Button asChild variant="ghost">
                        <Link href={location?.id ? farm.locations.show(location.id) : farm.locations.index()}>Cancel</Link>
                    </Button>
                </div>
            </form>
        </Page>
    );
}
