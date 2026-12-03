import { Link, usePage } from '@inertiajs/react';
import { Menu } from 'lucide-react';

import { useSidebar } from '@/components/ui/sidebar';
import { isActive, visibleNavGroups } from '@/lib/navigation';
import { cn } from '@/lib/utils';

/**
 * Bottom tab bar for phones (capstone ≤700px pattern): up to four role-specific tabs
 * plus "More", which opens the full sidebar as a sheet.
 */
export function MobileBottomNav() {
    const { auth } = usePage().props;
    const { url } = usePage();
    const { openMobile, setOpenMobile } = useSidebar();

    const tabs = visibleNavGroups(auth.can)
        .flatMap((group) => group.items)
        .filter((item) => item.mobile)
        .sort((a, b) => (a.mobile ?? 0) - (b.mobile ?? 0))
        .slice(0, 4);

    const tabClass =
        'group relative flex min-h-16 flex-col items-center justify-center gap-1 px-1 text-[10px] font-medium text-sidebar-foreground/75 transition-colors aria-[current=page]:text-white';

    return (
        <nav
            aria-label="Primary"
            className="pb-safe fixed inset-x-0 bottom-0 z-40 rounded-t-[18px] border-t border-white/10 bg-[linear-gradient(165deg,#123d29,#09291c)] shadow-[0_-8px_24px_rgb(9_45_29/0.25)] md:hidden"
        >
            <ul
                className="grid"
                style={{ gridTemplateColumns: `repeat(${tabs.length + 1}, minmax(0, 1fr))` }}
            >
                {tabs.map((tab) => {
                    const active = isActive(url, tab.href);

                    return (
                        <li key={tab.href}>
                            <Link
                                href={tab.href}
                                prefetch
                                aria-current={active ? 'page' : undefined}
                                className={tabClass}
                            >
                                <TabIcon active={active}>
                                    <tab.icon className="size-5" />
                                </TabIcon>
                                <span className="max-w-full truncate">{tab.short ?? tab.title}</span>
                            </Link>
                        </li>
                    );
                })}
                <li>
                    <button
                        type="button"
                        onClick={() => setOpenMobile(true)}
                        aria-expanded={openMobile}
                        aria-haspopup="dialog"
                        className={cn(tabClass, 'w-full')}
                    >
                        <TabIcon active={openMobile}>
                            <Menu className="size-5" />
                        </TabIcon>
                        <span>More</span>
                    </button>
                </li>
            </ul>
        </nav>
    );
}

function TabIcon({ active, children }: { active: boolean; children: React.ReactNode }) {
    return (
        <span
            className={cn(
                'flex h-7 w-12 items-center justify-center rounded-full transition-colors',
                active ? 'bg-[#b5e58b]/20 text-[#c9f3a5]' : 'text-[#b9dcaa]',
            )}
        >
            {children}
        </span>
    );
}
