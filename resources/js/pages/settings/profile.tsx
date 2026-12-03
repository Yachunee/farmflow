import { useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { toast } from 'sonner';

import { Field } from '@/components/field';
import { Page } from '@/components/page-header';
import { SectionCard } from '@/components/section-card';
import { SettingsTabs } from '@/components/settings-tabs';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { update } from '@/routes/user-profile-information';

export default function Profile() {
    const { auth } = usePage().props;
    const form = useForm({ name: auth.user.name, email: auth.user.email });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.put(update.url(), {
            errorBag: 'updateProfileInformation',
            preserveScroll: true,
            onSuccess: () => toast.success('Profile saved.'),
        });
    };

    return (
        <Page title="Account settings">
            <SettingsTabs />
            <SectionCard title="Profile" description="Your name and the email address you sign in with." className="max-w-2xl">
                <form onSubmit={submit} className="grid gap-4">
                    <Field label="Full name" htmlFor="name" error={form.errors.name}>
                        <Input id="name" required value={form.data.name} onChange={(event) => form.setData('name', event.target.value)} autoComplete="name" />
                    </Field>
                    <Field label="Email address" htmlFor="email" error={form.errors.email}>
                        <Input id="email" type="email" required value={form.data.email} onChange={(event) => form.setData('email', event.target.value)} autoComplete="email" />
                    </Field>
                    <div>
                        <Button type="submit" disabled={form.processing}>Save profile</Button>
                    </div>
                </form>
            </SectionCard>
        </Page>
    );
}
