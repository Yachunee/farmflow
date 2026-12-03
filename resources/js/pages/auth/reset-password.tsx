import { useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import type { FormEvent } from 'react';

import { Field } from '@/components/field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AuthLayout from '@/layouts/auth-layout';
import { update } from '@/routes/password';

export default function ResetPassword({ token, email }: { token: string; email: string }) {
    const form = useForm({ token, email, password: '', password_confirmation: '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(update.url(), { onFinish: () => form.reset('password', 'password_confirmation') });
    };

    return (
        <AuthLayout title="Choose a new password">
            <form onSubmit={submit} className="grid gap-5">
                <Field label="Email address" htmlFor="email" error={form.errors.email}>
                    <Input id="email" type="email" value={form.data.email} readOnly className="h-[52px] rounded-[12px]" />
                </Field>
                <Field label="New password" htmlFor="password" error={form.errors.password}>
                    <Input
                        id="password"
                        type="password"
                        autoComplete="new-password"
                        autoFocus
                        required
                        value={form.data.password}
                        onChange={(event) => form.setData('password', event.target.value)}
                        className="h-[52px] rounded-[12px]"
                    />
                </Field>
                <Field label="Confirm password" htmlFor="password_confirmation" error={form.errors.password_confirmation}>
                    <Input
                        id="password_confirmation"
                        type="password"
                        autoComplete="new-password"
                        required
                        value={form.data.password_confirmation}
                        onChange={(event) => form.setData('password_confirmation', event.target.value)}
                        className="h-[52px] rounded-[12px]"
                    />
                </Field>
                <Button type="submit" size="lg" disabled={form.processing} className="btn-botanical h-[54px] rounded-[14px]">
                    {form.processing && <LoaderCircle className="animate-spin" />}
                    Save new password
                </Button>
            </form>
        </AuthLayout>
    );
}
