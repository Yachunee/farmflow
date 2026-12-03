import { usePage } from '@inertiajs/react';
import { useEffect, useState, type ReactNode } from 'react';
import { toast } from 'sonner';

import { AppHeader } from '@/components/app-header';
import { AppSidebar } from '@/components/app-sidebar';
import { MobileBottomNav } from '@/components/mobile-bottom-nav';
import { SidebarInset, SidebarProvider } from '@/components/ui/sidebar';
import { Toaster } from '@/components/ui/sonner';
import type { BreadcrumbItem } from '@/types';

/**
 * App shell: capstone sidebar on desktop, bottom tab bar on phones.
 */
export default function AppLayout({
    children,
    breadcrumbs = [],
}: {
    children: ReactNode;
    breadcrumbs?: BreadcrumbItem[];
}) {
    const { flash } = usePage().props;
    const [open, setOpen] = useState(
        () => typeof window === 'undefined' || localStorage.getItem('sidebar') !== 'false',
    );

    useEffect(() => {
        if (flash.success) {
            toast.success(flash.success);
        }
    }, [flash.success]);

    useEffect(() => {
        if (flash.error) {
            toast.error(flash.error);
        }
    }, [flash.error]);

    const handleOpenChange = (next: boolean) => {
        setOpen(next);
        localStorage.setItem('sidebar', String(next));
    };

    return (
        <SidebarProvider open={open} onOpenChange={handleOpenChange}>
            <AppSidebar />
            <SidebarInset className="min-w-0 pb-[calc(4.5rem+env(safe-area-inset-bottom))] md:pb-0">
                <AppHeader breadcrumbs={breadcrumbs} />
                {children}
            </SidebarInset>
            <MobileBottomNav />
            <Toaster position="top-center" richColors />
        </SidebarProvider>
    );
}
