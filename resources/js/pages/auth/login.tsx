import { Link, useForm } from '@inertiajs/react';
import { Eye, EyeOff, LoaderCircle } from 'lucide-react';
import { useState, type FormEvent } from 'react';

import { Field } from '@/components/field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AuthLayout from '@/layouts/auth-layout';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

export default function Login({
    status,
    canResetPassword,
}: {
    status?: string;
    canResetPassword: boolean;
}) {
    const [showPassword, setShowPassword] = useState(false);
    const form = useForm({ email: '', password: '', remember: false });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.post(store.url(), { onFinish: () => form.reset('password') });
    };

    return (
        <AuthLayout title="Welcome back" description="Sign in to monitor your farm zones and irrigation.">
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
                        aria-invalid={Boolean(form.errors.email)}
                        className="h-[52px] rounded-[12px]"
                        placeholder="you@farm.ph"
                    />
                </Field>

                <Field label="Password" htmlFor="password" error={form.errors.password}>
                    <div className="relative">
                        <Input
                            id="password"
                            type={showPassword ? 'text' : 'password'}
                            autoComplete="current-password"
                            required
                            value={form.data.password}
                            onChange={(event) => form.setData('password', event.target.value)}
                            aria-invalid={Boolean(form.errors.password)}
                            className="h-[52px] rounded-[12px] pr-12"
                        />
                        <button
                            type="button"
                            onClick={() => setShowPassword((shown) => !shown)}
                            className="absolute inset-y-0 right-0 flex w-12 items-center justify-center text-muted-foreground hover:text-foreground"
                            aria-label={showPassword ? 'Hide password' : 'Show password'}
                        >
                            {showPassword ? <EyeOff className="size-4" /> : <Eye className="size-4" />}
                        </button>
                    </div>
                </Field>

                <div className="flex items-center justify-between gap-3 text-sm">
                    <label className="flex items-center gap-2">
                        <input
                            type="checkbox"
                            className="size-4 accent-[#287a43]"
                            checked={form.data.remember}
                            onChange={(event) => form.setData('remember', event.target.checked)}
                        />
                        Remember me
                    </label>
                    {canResetPassword && (
                        <Link href={request()} className="font-semibold text-[#287a43] hover:underline dark:text-[#7cc58a]">
                            Forgot password?
                        </Link>
                    )}
                </div>

                <Button
                    type="submit"
                    size="lg"
                    disabled={form.processing}
                    className="btn-botanical h-[54px] rounded-[14px] text-base"
                >
                    {form.processing && <LoaderCircle className="animate-spin" />}
                    Sign in
                </Button>
            </form>

            <p className="mt-6 text-center text-[12px] text-[#4f6a55] dark:text-[#a2b2a3]">
                Accounts are created by the System Administrator.
            </p>
        </AuthLayout>
    );
}
