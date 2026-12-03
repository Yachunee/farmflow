import { Head, usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';

import AppLayout from '@/layouts/app-layout';
import type { BreadcrumbItem } from '@/types';

interface PageProps {
    title: string;
    description?: string;
    breadcrumbs?: BreadcrumbItem[];
    actions?: ReactNode;
    children: ReactNode;
}

/** Standard page frame: layout, title, capstone eyebrow and an actions slot. */
export function Page({ title, description, breadcrumbs, actions, children }: PageProps) {
    const { farm } = usePage().props;

    return (
        <AppLayout breadcrumbs={breadcrumbs ?? [{ title, href: '' }]}>
            <Head title={title} />
            <div className="mx-auto flex w-full max-w-[1400px] flex-1 flex-col gap-5 px-4 py-5 md:gap-6 md:px-8 md:py-7">
                <div className="flex flex-wrap items-end justify-between gap-3">
                    <div className="min-w-0">
                        {farm && (
                            <p className="truncate text-[10px] font-bold tracking-[0.18em] text-primary uppercase">
                                {farm.name}
                                {farm.address && ` · ${farm.address}`}
                            </p>
                        )}
                        <h1 className="mt-1 text-2xl font-bold text-forest md:text-[27px] dark:text-[#e3f1e2]">
                            {title}
                        </h1>
                        {description && (
                            <p className="mt-1 text-sm text-muted-foreground">{description}</p>
                        )}
                    </div>
                    {actions && <div className="flex flex-wrap gap-2">{actions}</div>}
                </div>
                <div className="rise flex flex-col gap-5 md:gap-6">{children}</div>
            </div>
        </AppLayout>
    );
}
