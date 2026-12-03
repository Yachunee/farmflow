import { cloneElement, isValidElement, type ComponentProps, type ReactElement, type ReactNode } from 'react';

import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';

export function InputError({ message, className, id }: { message?: string; className?: string; id?: string }) {
    return message ? (
        <p id={id} role="alert" className={cn('text-[12px] font-medium text-destructive', className)}>
            {message}
        </p>
    ) : null;
}

/** Label, control and validation message stacked (capstone .form-group). */
export function Field({
    label,
    htmlFor,
    error,
    hint,
    className,
    children,
}: {
    label: string;
    htmlFor: string;
    error?: string;
    hint?: string;
    className?: string;
    children: ReactNode;
}) {
    const errorId = `${htmlFor}-error`;
    const hintId = `${htmlFor}-hint`;
    const describedBy = error ? errorId : hint ? hintId : undefined;

    // Link the control to its message so screen readers announce it with the field.
    const control = isValidElement(children)
        ? cloneElement(children as ReactElement<Record<string, unknown>>, {
              'aria-invalid': error ? true : undefined,
              'aria-describedby': describedBy,
          })
        : children;

    return (
        <div className={cn('grid gap-1.5', className)}>
            <Label htmlFor={htmlFor} className="text-[12px] font-semibold">
                {label}
            </Label>
            {control}
            {hint && !error && (
                <p id={hintId} className="text-[11px] text-muted-foreground">
                    {hint}
                </p>
            )}
            <InputError id={errorId} message={error} />
        </div>
    );
}

/** Native select styled like Input; native keeps the phone's own picker. */
export function NativeSelect({ className, ...props }: ComponentProps<'select'>) {
    return (
        <select
            className={cn(
                'flex h-11 w-full rounded-[9px] border border-input bg-card px-3 text-base focus-visible:border-[#76ae70] focus-visible:shadow-[0_0_0_3px_rgb(100_164_91/0.13)] focus-visible:outline-hidden md:text-sm',
                className,
            )}
            {...props}
        />
    );
}
