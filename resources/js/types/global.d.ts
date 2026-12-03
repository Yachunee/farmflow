import type { Auth } from '@/types/auth';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            farm: { id: number; name: string; address: string | null } | null;
            /** null when the farm has no device that ever checked in. */
            deviceOnline: boolean | null;
            flash: { success: string | null; error: string | null; deviceToken: string | null };
            errors: Record<string, string>;
            [key: string]: unknown;
        };
    }
}
