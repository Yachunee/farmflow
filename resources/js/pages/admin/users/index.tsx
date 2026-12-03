import { useForm } from '@inertiajs/react';
import { Pencil, UserPlus, Users as UsersIcon } from 'lucide-react';
import { useState, type FormEvent } from 'react';

import { Field, NativeSelect } from '@/components/field';
import { Page } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { EmptyState } from '@/components/ui/empty-state';
import { Input } from '@/components/ui/input';
import { timeAgo } from '@/lib/format';
import { cn } from '@/lib/utils';
import admin from '@/routes/admin';

type Account = {
    id: number;
    name: string;
    email: string;
    status: 'active' | 'inactive';
    farm_id: number | null;
    farm: { id: number; name: string } | null;
    last_login_at: string | null;
};

type FarmOption = { id: number; name: string };

export default function Users({ users, farms }: { users: Account[]; farms: FarmOption[] }) {
    const [editing, setEditing] = useState<Account | 'new' | null>(null);

    return (
        <Page
            title="Farm administrators"
            description="People who run the farm's zones, crops and irrigation."
            actions={
                <Button onClick={() => setEditing('new')}>
                    <UserPlus />
                    Add farm admin
                </Button>
            }
        >
            {users.length === 0 ? (
                <EmptyState icon={UsersIcon} title="No farm administrators" className="bg-card" />
            ) : (
                <Card className="divide-y overflow-hidden p-0">
                    {users.map((user) => (
                        <div key={user.id} className="grid grid-cols-[1fr_auto] items-center gap-x-3 gap-y-1 px-4 py-3 md:grid-cols-[2fr_1fr_1fr_auto] md:px-5">
                            <div className="min-w-0">
                                <p className="truncate text-sm font-semibold">{user.name}</p>
                                <p className="truncate text-[12px] text-muted-foreground">
                                    {user.email} · {user.farm?.name ?? 'No farm'}
                                </p>
                            </div>
                            <span
                                className={cn(
                                    'w-fit rounded-full border px-2.5 py-0.5 text-[11px] font-bold md:order-none',
                                    user.status === 'active'
                                        ? 'border-good/25 bg-good/10 text-good'
                                        : 'border-border bg-muted text-muted-foreground',
                                )}
                            >
                                {user.status === 'active' ? 'Active' : 'Deactivated'}
                            </span>
                            <p className="col-span-2 text-[12px] text-muted-foreground md:col-span-1">
                                Last sign-in {timeAgo(user.last_login_at)}
                            </p>
                            <Button
                                variant="ghost"
                                size="icon"
                                className="col-start-2 row-start-1 md:col-start-auto md:row-start-auto"
                                onClick={() => setEditing(user)}
                                aria-label={`Edit ${user.name}`}
                            >
                                <Pencil />
                            </Button>
                        </div>
                    ))}
                </Card>
            )}

            <Dialog open={editing !== null} onOpenChange={(open) => !open && setEditing(null)}>
                <DialogContent className="max-h-[90svh] overflow-y-auto rounded-[17px]">
                    {editing !== null && <AccountForm account={editing === 'new' ? null : editing} farms={farms} onDone={() => setEditing(null)} />}
                </DialogContent>
            </Dialog>
        </Page>
    );
}

function AccountForm({ account, farms, onDone }: { account: Account | null; farms: FarmOption[]; onDone: () => void }) {
    const form = useForm({
        name: account?.name ?? '',
        email: account?.email ?? '',
        status: account?.status ?? 'active',
        farm_id: String(account?.farm_id ?? farms[0]?.id ?? ''),
        password: '',
    });

    const submit = (event: FormEvent) => {
        event.preventDefault();
        const options = { preserveScroll: true, onSuccess: onDone };

        if (account) {
            form.put(admin.users.update.url(account.id), options);
        } else {
            form.post(admin.users.store.url(), options);
        }
    };

    return (
        <form onSubmit={submit} className="grid gap-4">
            <DialogHeader>
                <DialogTitle>{account ? `Edit ${account.name}` : 'Add farm administrator'}</DialogTitle>
                <DialogDescription>
                    {account ? 'Leave the password empty to keep the current one.' : 'Share the password with the person directly.'}
                </DialogDescription>
            </DialogHeader>
            <Field label="Full name" htmlFor="user-name" error={form.errors.name}>
                <Input id="user-name" required value={form.data.name} onChange={(event) => form.setData('name', event.target.value)} />
            </Field>
            <Field label="Email address" htmlFor="user-email" error={form.errors.email}>
                <Input id="user-email" type="email" required value={form.data.email} onChange={(event) => form.setData('email', event.target.value)} />
            </Field>
            <Field label={account ? 'New password' : 'Password'} htmlFor="user-password" error={form.errors.password}>
                <Input id="user-password" type="password" autoComplete="new-password" required={!account} value={form.data.password} onChange={(event) => form.setData('password', event.target.value)} />
            </Field>
            <Field label="Farm" htmlFor="user-farm" error={form.errors.farm_id} hint="The farm this person manages.">
                <NativeSelect id="user-farm" required value={form.data.farm_id} onChange={(event) => form.setData('farm_id', event.target.value)}>
                    {farms.length === 0 && <option value="">Add a farm first</option>}
                    {farms.map((farm) => (
                        <option key={farm.id} value={farm.id}>
                            {farm.name}
                        </option>
                    ))}
                </NativeSelect>
            </Field>
            <Field label="Account status" htmlFor="user-status" error={form.errors.status} hint="Deactivated accounts cannot sign in.">
                <NativeSelect id="user-status" value={form.data.status} onChange={(event) => form.setData('status', event.target.value as Account['status'])}>
                    <option value="active">Active</option>
                    <option value="inactive">Deactivated</option>
                </NativeSelect>
            </Field>
            <Button type="submit" disabled={form.processing}>
                {account ? 'Save changes' : 'Create account'}
            </Button>
        </form>
    );
}
