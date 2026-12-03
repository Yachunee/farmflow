import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';

import { Card } from '@/components/ui/card';
import { cn } from '@/lib/utils';

/** Capstone metric card: top gradient stripe, small label, large value. */
export function StatCard({
    label,
    value,
    hint,
    icon: Icon,
    className,
}: {
    label: string;
    value: ReactNode;
    hint?: ReactNode;
    icon?: LucideIcon;
    className?: string;
}) {
    return (
        <Card className={cn('metric-stripe flex flex-col gap-1 p-4 pt-5 md:min-h-[140px] md:p-5 md:pt-6', className)}>
            <div className="flex items-start justify-between gap-2">
                <p className="text-[11px] font-semibold text-muted-foreground">{label}</p>
                {Icon && (
                    <span className="flex size-8 shrink-0 items-center justify-center rounded-[10px] bg-leaf-soft text-primary">
                        <Icon className="size-4" />
                    </span>
                )}
            </div>
            <p className="text-2xl font-extrabold tracking-tight text-forest tabular-nums md:text-[28px] dark:text-[#a9dda5]">
                {value}
            </p>
            {hint && <p className="mt-auto text-[11px] text-muted-foreground">{hint}</p>}
        </Card>
    );
}

export function StatGrid({ children }: { children: ReactNode }) {
    return <div className="grid grid-cols-2 gap-3 md:gap-4 xl:grid-cols-4">{children}</div>;
}
