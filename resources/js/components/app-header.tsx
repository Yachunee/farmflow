import { Link, usePage } from '@inertiajs/react';
import { Moon, Sun } from 'lucide-react';
import { Fragment } from 'react';

import { AppLogoIcon } from '@/components/app-logo';
import {
    Breadcrumb,
    BreadcrumbItem,
    BreadcrumbLink,
    BreadcrumbList,
    BreadcrumbPage,
    BreadcrumbSeparator,
} from '@/components/ui/breadcrumb';
import { Button } from '@/components/ui/button';
import { SidebarTrigger } from '@/components/ui/sidebar';
import { useAppearance } from '@/hooks/use-appearance';
import { cn } from '@/lib/utils';
import type { BreadcrumbItem as Crumb } from '@/types';

export function AppHeader({ breadcrumbs = [] }: { breadcrumbs?: Crumb[] }) {
    const { auth } = usePage().props;

    return (
        <header className="sticky top-0 z-30 flex h-14 shrink-0 items-center gap-3 border-b bg-background/85 px-4 backdrop-blur-md md:h-16 md:px-6">
            <SidebarTrigger className="-ml-1 hidden md:inline-flex" />

            <Link href={auth.home} className="md:hidden" aria-label="Home">
                <AppLogoIcon className="size-8 rounded-[11px]" />
            </Link>

            <Breadcrumb className="min-w-0">
                <BreadcrumbList className="flex-nowrap">
                    {breadcrumbs.map((item, index) => {
                        const isLast = index === breadcrumbs.length - 1;

                        return (
                            <Fragment key={item.title}>
                                <BreadcrumbItem
                                    className={cn(!isLast && 'hidden sm:inline-flex')}
                                >
                                    {isLast ? (
                                        <BreadcrumbPage className="truncate font-semibold">
                                            {item.title}
                                        </BreadcrumbPage>
                                    ) : (
                                        <BreadcrumbLink asChild>
                                            <Link href={item.href}>{item.title}</Link>
                                        </BreadcrumbLink>
                                    )}
                                </BreadcrumbItem>
                                {!isLast && (
                                    <BreadcrumbSeparator className="hidden sm:block" />
                                )}
                            </Fragment>
                        );
                    })}
                </BreadcrumbList>
            </Breadcrumb>

            <div className="ml-auto flex items-center gap-2">
                <DeviceStatusPill />
                <ThemeToggle />
            </div>
        </header>
    );
}

/** Capstone #deviceStatus pill: ESP32 online/offline from the shared `deviceOnline` prop. */
function DeviceStatusPill() {
    const { deviceOnline } = usePage().props;

    if (deviceOnline === null) {
        return null;
    }

    return (
        <span
            className={cn(
                'inline-flex items-center gap-2 rounded-full border px-3 py-1.5 text-[11px] font-bold',
                deviceOnline
                    ? 'border-[#d7e7d4] bg-[#edf6e9] text-[#347347] dark:border-[#3c5740] dark:bg-[#263b2a] dark:text-[#b7e3ad]'
                    : 'border-[#f0d1cb] bg-[#fff0ed] text-[#a33c31] dark:border-[#5a3530] dark:bg-[#3a2522] dark:text-[#f0a89c]',
            )}
            role="status"
        >
            <span
                className={cn(
                    'size-2 rounded-full',
                    deviceOnline ? 'animate-pulse bg-good' : 'bg-dry',
                )}
            />
            <span className="hidden sm:inline">ESP32</span>
            {deviceOnline ? 'Online' : 'Offline'}
        </span>
    );
}

function ThemeToggle() {
    const { resolved, updateAppearance } = useAppearance();
    const next = resolved === 'dark' ? 'light' : 'dark';

    const toggle = () => {
        // Capstone pattern: cross-fade the theme switch where View Transitions exist.
        if (document.startViewTransition && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            document.startViewTransition(() => updateAppearance(next));
        } else {
            updateAppearance(next);
        }
    };

    return (
        <Button
            variant="outline"
            size="icon"
            className="size-9 rounded-[12px] border-border text-foreground"
            onClick={toggle}
            aria-label={`Switch to ${next} mode`}
        >
            {resolved === 'dark' ? <Sun /> : <Moon />}
        </Button>
    );
}
