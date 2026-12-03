import { Link, useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import type { FormEvent } from 'react';

import { Field } from '@/components/field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AuthLayout from '@/layouts/auth-layout';
import { login } from '@/routes';
import { email } from '@/routes/password';

export default function ForgotPassword({ status }: { status?: string }) {
    const form = useForm({ email: '' });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(email.url());
    };

    return (
        <AuthLayout title="Reset your password" description="We will email you a link to choose a new password.">
            {status && (
                <p className="mb-4 rounded-[10px] border border-[#dbe9d5] bg-[#eff7e9] px-3 py-2 text-sm text-[#39633c]">
                    {status}
                </p>
            )}
            <form onSubmit={submit} className="grid gap-5">
                <Field label="Email address" htmlFor="email" error={form.errors.email}>
                    <Input
                        id="email"
                        type="email"
                        autoComplete="email"
                        autoFocus
                        required
                        value={form.data.email}
                        onChange={(event) => form.setData('email', event.target.value)}
                        className="h-[52px] rounded-[12px]"
                    />
                </Field>
                <Button type="submit" size="lg" disabled={form.processing} className="btn-botanical h-[54px] rounded-[14px]">
                    {form.processing && <LoaderCircle className="animate-spin" />}
                    Email reset link
                </Button>
            </form>
            <p className="mt-6 text-center text-sm">
                <Link href={login()} className="font-semibold text-[#287a43] hover:underline dark:text-[#7cc58a]">
                    Back to sign in
                </Link>
            </p>
        </AuthLayout>
    );
}
