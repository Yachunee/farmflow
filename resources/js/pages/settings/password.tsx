import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { toast } from 'sonner';

import { Field } from '@/components/field';
import { Page } from '@/components/page-header';
import { SectionCard } from '@/components/section-card';
import { SettingsTabs } from '@/components/settings-tabs';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { update } from '@/routes/user-password';

export default function Password() {
    const form = useForm({ current_password: '', password: '', password_confirmation: '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.put(update.url(), {
            errorBag: 'updatePassword',
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                toast.success('Password changed.');
            },
            onError: () => form.reset('password', 'password_confirmation'),
        });
    };

    return (
        <Page title="Account settings">
            <SettingsTabs />
            <SectionCard title="Password" description="Use a long password you do not use anywhere else." className="max-w-2xl">
                <form onSubmit={submit} className="grid gap-4">
                    <Field label="Current password" htmlFor="current_password" error={form.errors.current_password}>
                        <Input id="current_password" type="password" autoComplete="current-password" value={form.data.current_password} onChange={(event) => form.setData('current_password', event.target.value)} />
                    </Field>
                    <Field label="New password" htmlFor="password" error={form.errors.password}>
                        <Input id="password" type="password" autoComplete="new-password" value={form.data.password} onChange={(event) => form.setData('password', event.target.value)} />
                    </Field>
                    <Field label="Confirm new password" htmlFor="password_confirmation" error={form.errors.password_confirmation}>
                        <Input id="password_confirmation" type="password" autoComplete="new-password" value={form.data.password_confirmation} onChange={(event) => form.setData('password_confirmation', event.target.value)} />
                    </Field>
                    <div>
                        <Button type="submit" disabled={form.processing}>Change password</Button>
                    </div>
                </form>
            </SectionCard>
        </Page>
    );
}
