import { Sprout } from 'lucide-react';

import { cn } from '@/lib/utils';

/** Brand tile mark (capstone .brand-icon). */
export function AppLogoIcon({ className }: { className?: string }) {
    return (
        <div
            className={cn(
                'flex size-9 shrink-0 items-center justify-center rounded-[13px] bg-[linear-gradient(140deg,#a7d878,#58a96a)] text-forest-deep shadow-[0_6px_16px_rgb(0_0_0/0.18)]',
                className,
            )}
        >
            <Sprout className="size-5" strokeWidth={2.25} />
        </div>
    );
}

export default function AppLogo() {
    return (
        <>
            <AppLogoIcon />
            <div className="grid flex-1 text-left leading-tight">
                <span className="truncate text-[15px] font-extrabold tracking-[0.08em] text-white">
                    FARM FLOW
                </span>
                <span className="truncate text-[9px] font-medium tracking-[0.18em] text-sidebar-foreground/65">
                    SMART AGRICULTURE
                </span>
            </div>
        </>
    );
}
