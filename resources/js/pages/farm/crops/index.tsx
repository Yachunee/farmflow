import { router, useForm, usePage } from '@inertiajs/react';
import { Pencil, Plus, Sprout, Trash2 } from 'lucide-react';
import { useState, type FormEvent } from 'react';

import { Field, InputError } from '@/components/field';
import { Page } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { EmptyState } from '@/components/ui/empty-state';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import farm from '@/routes/farm';

type Crop = {
    id: number;
    name: string;
    scientific_name: string | null;
    description: string | null;
    default_dry_threshold: number;
    default_wet_threshold: number;
    active_zones: number;
};

export default function Crops({ crops }: { crops: Crop[] }) {
    const { errors } = usePage().props;
    const [editing, setEditing] = useState<Crop | 'new' | null>(null);

    const remove = (crop: Crop) => {
        if (window.confirm(`Delete ${crop.name}?`)) {
            router.delete(farm.crops.destroy.url(crop.id), { preserveScroll: true });
        }
    };

    return (
        <Page
            title="Crop profiles"
            description="Default moisture thresholds are copied to a zone when the crop is assigned."
            actions={
                <Button onClick={() => setEditing('new')}>
                    <Plus />
                    Add crop
                </Button>
            }
        >
            <InputError message={errors.crop} />

            {crops.length === 0 ? (
                <EmptyState icon={Sprout} title="No crops yet" className="bg-card" />
            ) : (
                <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3 md:gap-4">
                    {crops.map((crop) => (
                        <Card key={crop.id} className="flex flex-col gap-3 p-5">
                            <div className="flex items-start justify-between gap-3">
                                <div className="min-w-0">
                                    <h3 className="truncate text-base font-bold">{crop.name}</h3>
                                    <p className="truncate text-[12px] text-muted-foreground italic">{crop.scientific_name ?? '—'}</p>
                                </div>
                                <span className="rounded-full border border-[#d7e7d4] bg-[#edf6e9] px-2.5 py-0.5 text-[11px] font-bold text-[#347347] dark:border-[#3c5740] dark:bg-[#263b2a] dark:text-[#b7e3ad]">
                                    {crop.active_zones} {crop.active_zones === 1 ? 'zone' : 'zones'}
                                </span>
                            </div>
                            <p className="text-sm">
                                Water below <strong>{crop.default_dry_threshold}%</strong>, stop above <strong>{crop.default_wet_threshold}%</strong>
                            </p>
                            {crop.description && <p className="line-clamp-2 text-[12px] text-muted-foreground">{crop.description}</p>}
                            <div className="mt-auto flex gap-2">
                                <Button variant="outline" size="sm" onClick={() => setEditing(crop)}>
                                    <Pencil />
                                    Edit
                                </Button>
                                <Button variant="ghost" size="sm" className="text-destructive" onClick={() => remove(crop)} aria-label={`Delete ${crop.name}`}>
                                    <Trash2 />
                                </Button>
                            </div>
                        </Card>
                    ))}
                </div>
            )}

            <Dialog open={editing !== null} onOpenChange={(open) => !open && setEditing(null)}>
                <DialogContent className="max-h-[90svh] overflow-y-auto rounded-[17px]">
                    {editing !== null && (
                        <CropForm crop={editing === 'new' ? null : editing} onDone={() => setEditing(null)} />
                    )}
                </DialogContent>
            </Dialog>
        </Page>
    );
}

function CropForm({ crop, onDone }: { crop: Crop | null; onDone: () => void }) {
    const form = useForm({
        name: crop?.name ?? '',
        scientific_name: crop?.scientific_name ?? '',
        description: crop?.description ?? '',
        default_dry_threshold: String(crop?.default_dry_threshold ?? 40),
        default_wet_threshold: String(crop?.default_wet_threshold ?? 60),
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const options = { preserveScroll: true, onSuccess: onDone };

        if (crop) {
            form.put(farm.crops.update.url(crop.id), options);
        } else {
            form.post(farm.crops.store.url(), options);
        }
    };

    return (
        <form onSubmit={submit} className="grid gap-4">
            <DialogHeader>
                <DialogTitle>{crop ? `Edit ${crop.name}` : 'Add crop'}</DialogTitle>
                <DialogDescription>Thresholds are soil moisture percentages.</DialogDescription>
            </DialogHeader>
            <Field label="Name" htmlFor="crop-name" error={form.errors.name}>
                <Input id="crop-name" required value={form.data.name} onChange={(event) => form.setData('name', event.target.value)} />
            </Field>
            <Field label="Scientific name" htmlFor="scientific_name" error={form.errors.scientific_name}>
                <Input id="scientific_name" value={form.data.scientific_name} onChange={(event) => form.setData('scientific_name', event.target.value)} />
            </Field>
            <div className="grid grid-cols-2 gap-3">
                <Field label="Dry threshold (%)" htmlFor="default_dry_threshold" error={form.errors.default_dry_threshold}>
                    <Input id="default_dry_threshold" type="number" min={0} max={100} step="0.5" value={form.data.default_dry_threshold} onChange={(event) => form.setData('default_dry_threshold', event.target.value)} />
                </Field>
                <Field label="Wet threshold (%)" htmlFor="default_wet_threshold" error={form.errors.default_wet_threshold}>
                    <Input id="default_wet_threshold" type="number" min={0} max={100} step="0.5" value={form.data.default_wet_threshold} onChange={(event) => form.setData('default_wet_threshold', event.target.value)} />
                </Field>
            </div>
            <Field label="Notes" htmlFor="crop-description" error={form.errors.description}>
                <Textarea id="crop-description" rows={2} value={form.data.description} onChange={(event) => form.setData('description', event.target.value)} />
            </Field>
            <Button type="submit" disabled={form.processing}>
                {crop ? 'Save crop' : 'Add crop'}
            </Button>
        </form>
    );
}
