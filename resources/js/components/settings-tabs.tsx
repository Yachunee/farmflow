import { Link, usePage } from '@inertiajs/react';

import { cn } from '@/lib/utils';
import settings from '@/routes/settings';

const tabs = [
    { title: 'Profile', href: settings.profile.url() },
    { title: 'Password', href: settings.password.url() },
    { title: 'Appearance', href: settings.appearance.url() },
];

/** Segmented tabs for the account settings pages; scrolls sideways on narrow phones. */
export function SettingsTabs() {
    const { url } = usePage();

    return (
        <nav aria-label="Settings" className="scrollbar-none -mx-1 flex gap-1 overflow-x-auto px-1">
            {tabs.map((tab) => {
                const active = url.startsWith(tab.href);

                return (
                    <Link
                        key={tab.href}
                        href={tab.href}
                        aria-current={active ? 'page' : undefined}
                        className={cn(
                            'shrink-0 rounded-full border px-4 py-2 text-sm font-semibold transition-colors',
                            active
                                ? 'border-transparent bg-primary text-primary-foreground'
                                : 'bg-card text-muted-foreground hover:text-foreground',
                        )}
                    >
                        {tab.title}
                    </Link>
                );
            })}
        </nav>
    );
}
