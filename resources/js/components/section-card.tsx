import type { ReactNode } from 'react';

import { Card } from '@/components/ui/card';
import { cn } from '@/lib/utils';

/** Capstone panel: title, subtitle and an optional action on the right. */
export function SectionCard({
    title,
    description,
    action,
    className,
    contentClassName,
    children,
}: {
    title: string;
    description?: string;
    action?: ReactNode;
    className?: string;
    contentClassName?: string;
    children: ReactNode;
}) {
    return (
        <Card className={cn('gap-0 overflow-hidden', className)}>
            <div className="flex items-start justify-between gap-3 px-5 pt-5 pb-3">
                <div className="min-w-0">
                    <h2 className="text-base font-bold text-forest dark:text-[#e3f1e2]">{title}</h2>
                    {description && (
                        <p className="mt-0.5 text-[12px] leading-relaxed text-muted-foreground">
                            {description}
                        </p>
                    )}
                </div>
                {action}
            </div>
            <div className={cn('px-5 pb-5', contentClassName)}>{children}</div>
        </Card>
    );
}

/** Label/value row for detail panels. */
export function InfoRow({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="flex justify-between gap-3 border-b py-2.5 text-[13px] last:border-b-0">
            <span className="text-muted-foreground">{label}</span>
            <span className="text-right font-semibold">{children}</span>
        </div>
    );
}
